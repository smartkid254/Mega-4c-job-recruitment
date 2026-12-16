
<?php
session_start();
require_once "db.php";

// Only logged-in employers can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "employer") {
    header("Location: login.php");
    exit();
}

$message = "";
$error = "";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        $job_title = trim($_POST["job_title"] ?? "");
        $company_name = trim($_POST["company_name"] ?? "");
        $job_description = trim($_POST["job_description"] ?? "");
        $location = trim($_POST["location"] ?? "");
        $employment_type = trim($_POST["employment_type"] ?? "");
        $salary = trim($_POST["salary"] ?? "");

        $deadline = !empty($_POST["application_deadline"])
            ? $_POST["application_deadline"] : null;

        // Validate required fields
        if (
            $job_title === "" ||
            $company_name === "" ||
            $job_description === "" ||
            $location === "" ||
            $employment_type === ""
        ) {

            $error = "Please fill in all required fields.";

        } elseif (
            $deadline !== null &&
            (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline) ||
                !checkdate(
                    (int)substr($deadline, 5, 2),
                    (int)substr($deadline, 8, 2),
                    (int)substr($deadline, 0, 4)
                ) ||
                $deadline < date("Y-m-d")
            )
        ) {

            $error = "Please enter a valid future application deadline.";

        } else {

            $employer_id = $_SESSION["user_id"];

            // SQL INSERT statement
            $sql = "INSERT INTO jobs (
                employer_id,
                job_title,
                company_name,
                job_description,
                location,
                employment_type,
                salary,
                application_deadline,
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')";

            // Prepare SQL
            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {

                // Bind parameters
                mysqli_stmt_bind_param(
                    $stmt,
                    "isssssss",
                    $employer_id,
                    $job_title,
                    $company_name,
                    $job_description,
                    $location,
                    $employment_type,
                    $salary,
                    $deadline
                );

                // Execute SQL
                if (mysqli_stmt_execute($stmt)) {

                    $message = "Job posted successfully!";

                    $_POST = array();

                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                } else {

                    $error = "Unable to post job: " . mysqli_stmt_error($stmt);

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

<title>Post a Job | MEGA 4C</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    color: #1e293b;
}

.navbar {
    background: #142b4a;
    color: white;
    padding: 20px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar h2 {
    color: #60a5fa;
}

.navbar a {
    color: white;
    text-decoration: none;
}

.container {
    max-width: 750px;
    margin: 40px auto;
    padding: 30px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

h1 {
    color: #142b4a;
    margin-bottom: 10px;
}

.subtitle {
    color: #64748b;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 15px;
}

textarea {
    min-height: 130px;
    resize: vertical;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #2563eb;
}

button {
    width: 100%;
    background: #2563eb;
    color: white;
    padding: 14px;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.back {
    display: inline-block;
    margin-top: 20px;
    color: #2563eb;
    text-decoration: none;
}

@media(max-width: 600px) {
    .container {
        margin: 20px;
        padding: 20px;
    }

    .navbar {
        padding: 18px;
    }
}

</style>

</head>

<body>

<div class="navbar">

    <h2>MEGA 4C</h2>

    <a href="employer_dashboard.php">
        Back to Dashboard
    </a>

</div>

<div class="container">

    <h1>Post a New Job</h1>

    <p class="subtitle">
        Create a job opportunity and attract qualified candidates.
    </p>

    <?php if ($message): ?>
        <div class="success">
            <?php echo clean($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?php echo clean($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="post_job.php">

        <input type="hidden" name="csrf_token"
        value="<?php echo clean($_SESSION["csrf_token"]); ?>">

        <div class="form-group">
            <label>Job Title *</label>
            <input
                type="text"
                name="job_title"
                placeholder="e.g. Software Developer"
                value="<?php echo clean($_POST["job_title"] ?? ""); ?>"
                required>
        </div>

        <div class="form-group">
            <label>Company Name *</label>
            <input
                type="text"
                name="company_name"
                placeholder="Enter company name"
                value="<?php echo clean($_POST["company_name"] ?? ""); ?>"
                required>
        </div>

        <div class="form-group">
            <label>Job Description *</label>
            <textarea
                name="job_description"
                placeholder="Describe the job responsibilities and requirements..."
                required><?php echo clean($_POST["job_description"] ?? ""); ?></textarea>
        </div>

        <div class="form-group">
            <label>Job Location *</label>
            <input
                type="text"
                name="location"
                placeholder="e.g. Nairobi, Kenya"
                value="<?php echo clean($_POST["location"] ?? ""); ?>"
                required>
        </div>

        <div class="form-group">
            <label>Employment Type *</label>

            <select name="employment_type" required>

                <option value="">Select Employment Type</option>

                <option value="Full-time"
                <?php if (($_POST["employment_type"] ?? "") == "Full-time") echo "selected"; ?>>
                    Full-time
                </option>

                <option value="Part-time"
                <?php if (($_POST["employment_type"] ?? "") == "Part-time") echo "selected"; ?>>
                    Part-time
                </option>

                <option value="Contract"
                <?php if (($_POST["employment_type"] ?? "") == "Contract") echo "selected"; ?>>
                    Contract
                </option>

                <option value="Internship"
                <?php if (($_POST["employment_type"] ?? "") == "Internship") echo "selected"; ?>>
                    Internship
                </option>

                <option value="Remote"
                <?php if (($_POST["employment_type"] ?? "") == "Remote") echo "selected"; ?>>
                    Remote
                </option>

            </select>
        </div>

        <div class="form-group">
            <label>Salary (Optional)</label>
            <input
                type="text"
                name="salary"
                placeholder="e.g. KSh 30,000 - 50,000"
                value="<?php echo clean($_POST["salary"] ?? ""); ?>">
        </div>

        <div class="form-group">
            <label>Application Deadline (Optional)</label>
            <input
                type="date"
                name="application_deadline"
                min="<?php echo date('Y-m-d'); ?>"
                value="<?php echo clean($_POST["application_deadline"] ?? ""); ?>">
        </div>

        <button type="submit">
            Publish Job
        </button>

    </form>

    <a href="employer_dashboard.php" class="back">
        ← Back to Employer Dashboard
    </a>

</div>

</body>
</html>
