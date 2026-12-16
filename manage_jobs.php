
<?php
session_start();
require_once "db.php";

// Only employers can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "employer") {
    header("Location: login.php");
    exit();
}

$employer_id = (int) $_SESSION["user_id"];
$fullname = htmlspecialchars($_SESSION["fullname"] ?? "Employer");

$message = "";
$error = "";

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle job management actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $action = $_POST["action"] ?? "";
        $job_id = (int) ($_POST["job_id"] ?? 0);

        if ($job_id <= 0) {
            $error = "Invalid job selected.";
        } else {

            // Close or reopen a job
            if ($action === "close" || $action === "reopen") {

                $status = ($action === "close") ? "closed" : "active";

                $sql = "UPDATE jobs SET status = ?
                        WHERE id = ? AND employer_id = ?";

                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param(
                    $stmt, "sii", $status, $job_id, $employer_id
                );

                if (mysqli_stmt_execute($stmt) &&
                    mysqli_stmt_affected_rows($stmt) > 0) {
                    $message = "Job status updated successfully!";
                } else {
                    $error = "Job not found or no changes were made.";
                }

                mysqli_stmt_close($stmt);
            }

            // Delete a job
            elseif ($action === "delete") {

                $sql = "DELETE FROM jobs
                        WHERE id = ? AND employer_id = ?";

                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param(
                    $stmt, "ii", $job_id, $employer_id
                );

                if (mysqli_stmt_execute($stmt) &&
                    mysqli_stmt_affected_rows($stmt) > 0) {
                    $message = "Job deleted successfully!";
                } else {
                    $error = "Unable to delete this job.";
                }

                mysqli_stmt_close($stmt);
            }

            // Update job details
            elseif ($action === "update") {

                $title = trim($_POST["job_title"] ?? "");
                $company = trim($_POST["company_name"] ?? "");
                $description = trim($_POST["job_description"] ?? "");
                $location = trim($_POST["location"] ?? "");
                $type = trim($_POST["employment_type"] ?? "");
                $salary = trim($_POST["salary"] ?? "");
                $deadline = !empty($_POST["application_deadline"])
                    ? $_POST["application_deadline"] : null;

                $allowed_types = [
                    "Full-time", "Part-time", "Contract",
                    "Internship", "Remote"
                ];

                $valid_deadline = true;

                if ($deadline !== null) {
                    $date = DateTime::createFromFormat("!Y-m-d", $deadline);
                    $valid_deadline = $date &&
                        $date->format("Y-m-d") === $deadline &&
                        $deadline >= date("Y-m-d");
                }

                if (
                    $title === "" ||
                    $company === "" ||
                    $description === "" ||
                    $location === "" ||
                    !in_array($type, $allowed_types, true) ||
                    !$valid_deadline
                ) {
                    $error = "Please enter valid job details.";
                } else {

                    $sql = "UPDATE jobs SET
                            job_title = ?,
                            company_name = ?,
                            job_description = ?,
                            location = ?,
                            employment_type = ?,
                            salary = ?,
                            application_deadline = ?
                            WHERE id = ? AND employer_id = ?";

                    $stmt = mysqli_prepare($conn, $sql);

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssssssii",
                        $title,
                        $company,
                        $description,
                        $location,
                        $type,
                        $salary,
                        $deadline,
                        $job_id,
                        $employer_id
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $message = "Job details updated successfully!";
                    } else {
                        $error = "Unable to update job details.";
                    }

                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}

// Fetch jobs belonging to the logged-in employer
$sql = "SELECT * FROM jobs
        WHERE employer_id = ?
        ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $employer_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// Fetch job selected for editing
$edit_job = null;
$edit_id = (int) ($_GET["edit"] ?? 0);

if ($edit_id > 0) {

    $sql_edit = "SELECT * FROM jobs
                 WHERE id = ? AND employer_id = ?";

    $edit_stmt = mysqli_prepare($conn, $sql_edit);
    mysqli_stmt_bind_param(
        $edit_stmt, "ii", $edit_id, $employer_id
    );

    mysqli_stmt_execute($edit_stmt);

    $edit_result = mysqli_stmt_get_result($edit_stmt);
    $edit_job = mysqli_fetch_assoc($edit_result);

    mysqli_stmt_close($edit_stmt);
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

<title>Manage Jobs | MEGA 4C</title>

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
    padding: 20px 35px;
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
    max-width: 1150px;
    margin: 35px auto;
    padding: 20px;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    color: #142b4a;
    margin-bottom: 10px;
}

.message {
    background: #dcfce7;
    color: #166534;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 6px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 6px;
}

.job-card, .edit-box {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.job-card h2 {
    color: #142b4a;
    margin-bottom: 12px;
}

.job-card p {
    margin: 9px 0;
    line-height: 1.5;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    background: #dcfce7;
    color: #166534;
}

.closed {
    background: #fee2e2;
    color: #991b1b;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 18px;
}

button, .btn {
    border: none;
    padding: 10px 15px;
    border-radius: 5px;
    cursor: pointer;
    color: white;
    text-decoration: none;
    font-size: 14px;
}

.edit {
    background: #2563eb;
}

.close {
    background: #d97706;
}

.reopen {
    background: #15803d;
}

.delete {
    background: #dc2626;
}

.back {
    background: #475569;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    margin: 8px 0 17px;
    font-size: 15px;
}

textarea {
    min-height: 120px;
}

label {
    font-weight: bold;
}

.empty {
    background: white;
    padding: 35px;
    border-radius: 10px;
    text-align: center;
}

@media(max-width: 600px) {
    .navbar {
        padding: 18px;
    }

    .container {
        padding: 12px;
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

    <div class="header">
        <h1>Manage Your Jobs</h1>
        <p>Welcome, <?php echo $fullname; ?>!</p>
        <p>View, edit, close or delete your job advertisements.</p>
    </div>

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


    <!-- EDIT JOB FORM -->

    <?php if ($edit_job): ?>

        <div class="edit-box">

            <h2>Edit Job Details</h2>

            <form method="POST" action="manage_jobs.php">

                <input type="hidden" name="csrf_token"
                value="<?php echo clean($_SESSION["csrf_token"]); ?>">

                <input type="hidden" name="action" value="update">

                <input type="hidden" name="job_id"
                value="<?php echo (int)$edit_job["id"]; ?>">

                <label>Job Title</label>
                <input type="text" name="job_title"
                value="<?php echo clean($edit_job["job_title"]); ?>"
                required>

                <label>Company Name</label>
                <input type="text" name="company_name"
                value="<?php echo clean($edit_job["company_name"]); ?>"
                required>

                <label>Job Description</label>
                <textarea name="job_description"
                required><?php echo clean($edit_job["job_description"]); ?></textarea>

                <label>Location</label>
                <input type="text" name="location"
                value="<?php echo clean($edit_job["location"]); ?>"
                required>

                <label>Employment Type</label>
                <select name="employment_type" required>
                    <?php
                    $types = [
                        "Full-time", "Part-time", "Contract",
                        "Internship", "Remote"
                    ];

                    foreach ($types as $type):
                    ?>
                        <option value="<?php echo clean($type); ?>"
                        <?php echo $edit_job["employment_type"] === $type ? "selected" : ""; ?>>
                            <?php echo clean($type); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Salary</label>
                <input type="text" name="salary"
                value="<?php echo clean($edit_job["salary"]); ?>">

                <label>Application Deadline</label>
                <input type="date" name="application_deadline"
                min="<?php echo date('Y-m-d'); ?>"
                value="<?php echo clean($edit_job["application_deadline"]); ?>">

                <button type="submit" class="edit">
                    Save Changes
                </button>

                <a href="manage_jobs.php" class="btn back">
                    Cancel
                </a>

            </form>

        </div>

    <?php endif; ?>


    <!-- DISPLAY JOBS -->

    <?php if (mysqli_num_rows($result) > 0): ?>

        <?php while ($job = mysqli_fetch_assoc($result)): ?>

            <div class="job-card">

                <h2>
                    <?php echo clean($job["job_title"]); ?>
                </h2>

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
                    <?php echo clean($job["salary"] ?: "Not specified"); ?>
                </p>

                <p>
                    <strong>Deadline:</strong>
                    <?php echo clean($job["application_deadline"] ?: "Not specified"); ?>
                </p>

                <p>
                    <strong>Description:</strong>
                    <?php echo nl2br(clean($job["job_description"])); ?>
                </p>

                <p>
                    <strong>Status:</strong>

                    <?php if ($job["status"] === "active"): ?>
                        <span class="status">Active</span>
                    <?php else: ?>
                        <span class="status closed">Closed</span>
                    <?php endif; ?>

                </p>

                <div class="actions">

                    <a class="btn edit"
                    href="manage_jobs.php?edit=<?php echo (int)$job["id"]; ?>">
                        Edit Job
                    </a>

                    <form method="POST" action="manage_jobs.php"
                    onsubmit="return confirm('Are you sure you want to change this job status?');">

                        <input type="hidden" name="csrf_token"
                        value="<?php echo clean($_SESSION["csrf_token"]); ?>">

                        <input type="hidden" name="job_id"
                        value="<?php echo (int)$job["id"]; ?>">

                        <?php if ($job["status"] === "active"): ?>
                            <button type="submit" name="action"
                            value="close" class="close">
                                Close Job
                            </button>
                        <?php else: ?>
                            <button type="submit" name="action"
                            value="reopen" class="reopen">
                                Reopen Job
                            </button>
                        <?php endif; ?>

                    </form>

                    <form method="POST" action="manage_jobs.php"
                    onsubmit="return confirm('Are you sure you want to permanently delete this job?');">

                        <input type="hidden" name="csrf_token"
                        value="<?php echo clean($_SESSION["csrf_token"]); ?>">

                        <input type="hidden" name="job_id"
                        value="<?php echo (int)$job["id"]; ?>">

                        <button type="submit" name="action"
                        value="delete" class="delete">
                            Delete Job
                        </button>

                    </form>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h2>No Jobs Found</h2>
            <p>You have not posted any jobs yet.</p>
            <br>
            <a href="post_job.php" class="btn edit">
                Post Your First Job
            </a>
        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
