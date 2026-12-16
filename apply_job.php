
<?php
session_start();

require_once "db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: index.html");
    exit();
}

$jobseeker_id = (int) $_SESSION["user_id"];

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

$job_id = isset($_GET["job_id"])
    ? (int) $_GET["job_id"]
    : (int) ($_POST["job_id"] ?? 0);

if ($job_id <= 0) {
    die("Invalid job ID.");
}

// Fetch job details
$sql = "SELECT
            id,
            job_title,
            company_name,
            job_description,
            location,
            employment_type,
            salary,
            application_deadline
        FROM jobs
        WHERE id = ?
        AND status = 'active'
        AND (
            application_deadline IS NULL
            OR application_deadline >= CURDATE()
        )";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$job = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$job) {
    die("This job is unavailable or its application deadline has passed.");
}

// Check whether applicant already applied
$sql = "SELECT id FROM applications
        WHERE job_id = ? AND jobseeker_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $job_id, $jobseeker_id);
mysqli_stmt_execute($stmt);

$existing = mysqli_stmt_get_result($stmt);
$already_applied = mysqli_num_rows($existing) > 0;

mysqli_stmt_close($stmt);

// Process application
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {

        $error = "Invalid request. Please refresh the page.";

    } elseif ($already_applied) {

        $error = "You have already applied for this job.";

    } else {

        $cover_letter = trim($_POST["cover_letter"] ?? "");

        if ($cover_letter === "") {

            $error = "Please enter your cover letter.";

        } else {

            $sql = "INSERT INTO applications
                    (job_id, jobseeker_id, cover_letter, status)
                    VALUES (?, ?, ?, 'pending')";

            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {

                mysqli_stmt_bind_param(
                    $stmt,
                    "iis",
                    $job_id,
                    $jobseeker_id,
                    $cover_letter
                );

                if (mysqli_stmt_execute($stmt)) {

                    $message = "Your application was submitted successfully!";

                    $already_applied = true;

                    $_SESSION["csrf_token"] =
                        bin2hex(random_bytes(32));

                } else {

                    $error = "Application failed: " .
                        mysqli_stmt_error($stmt);

                }

                mysqli_stmt_close($stmt);

            } else {

                $error = "Database error: " . mysqli_error($conn);

            }
        }
    }
}

function clean($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Apply for Job - MEGA 4C</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    margin: 0;
}

header {
    background: #123c69;
    color: white;
    text-align: center;
    padding: 25px;
}

.container {
    max-width: 750px;
    margin: 35px auto;
    padding: 20px;
}

.job-details, .application-form {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
}

h2 {
    color: #123c69;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
}

textarea {
    width: 100%;
    height: 180px;
    padding: 12px;
    margin-top: 8px;
    border: 1px solid #ccc;
    border-radius: 6px;
    resize: vertical;
}

button {
    background: #087f5b;
    color: white;
    border: none;
    padding: 13px 25px;
    margin-top: 20px;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #056344;
}

.message {
    background: #d1fae5;
    color: #065f46;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.back {
    display: inline-block;
    color: white;
    background: #123c69;
    padding: 12px 20px;
    text-decoration: none;
    border-radius: 5px;
}

</style>
</head>

<body>

<header>
    <h1>MEGA 4C JOB RECRUITMENT</h1>
    <p>Submit Your Job Application</p>
</header>

<div class="container">

    <a href="jobseeker_dashboard.php" class="back">
        Back to Available Jobs
    </a>

    <div class="job-details">

        <h2><?php echo clean($job["job_title"]); ?></h2>

        <p>
            <strong>Company:</strong>
            <?php echo clean($job["company_name"]); ?>
        </p>

        <p>
            <strong>Location:</strong>
            <?php echo clean($job["location"]); ?>
        </p>

        <p>
            <strong>Employment Type:</strong>
            <?php echo clean($job["employment_type"]); ?>
        </p>

        <p>
            <strong>Salary:</strong>
            <?php echo clean($job["salary"]) ?: "Not specified"; ?>
        </p>

        <p>
            <strong>Description:</strong><br>
            <?php echo nl2br(clean($job["job_description"])); ?>
        </p>

    </div>

    <div class="application-form">

        <h2>Apply for This Job</h2>

        <?php if ($message): ?>
            <div class="message">
                <?php echo clean($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error">
                <?php echo clean($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($already_applied): ?>

            <p>You have already submitted an application for this job.</p>

        <?php else: ?>

            <form method="POST"
                  action="apply_job.php?job_id=<?php echo $job_id; ?>">

                <input type="hidden"
                       name="job_id"
                       value="<?php echo $job_id; ?>">

                <input type="hidden"
                       name="csrf_token"
                       value="<?php echo clean($_SESSION["csrf_token"]); ?>">

                <label for="cover_letter">
                    Cover Letter
                </label>

                <textarea
                    name="cover_letter"
                    id="cover_letter"
                    placeholder="Explain why you are suitable for this job..."
                    required></textarea>

                <button type="submit">
                    Submit Application
                </button>

            </form>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
