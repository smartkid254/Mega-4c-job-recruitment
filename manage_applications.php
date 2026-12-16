
<?php
session_start();
require_once 'db.php';

// Check employer login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'employer'
) {
    header("Location: index.html");
    exit();
}

$employer_id = $_SESSION['user_id'];
$message = "";
$error = "";

// Handle employer response
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['update_status'])) {

    $application_id = (int)($_POST['application_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';
    $employer_message = trim($_POST['employer_message'] ?? '');
    $reporting_date = $_POST['reporting_date'] ?? '';
    $reporting_time = $_POST['reporting_time'] ?? '';
    $reporting_location = trim($_POST['reporting_location'] ?? '');

    $allowed_statuses = [
        'pending',
        'shortlisted',
        'accepted',
        'rejected'
    ];

    if (!in_array($new_status, $allowed_statuses, true)) {
        $error = "Invalid application status.";

    } elseif ($application_id <= 0) {
        $error = "Invalid application.";

    } elseif (
        $new_status === 'accepted' &&
        (
            empty($reporting_date) ||
            empty($reporting_time) ||
            empty($reporting_location)
        )
    ) {
        $error = "Please enter the reporting date, time and location for an accepted applicant.";

    } else {

        // Convert empty reporting fields to NULL
        $reporting_date = $reporting_date !== ''
            ? $reporting_date : null;

        $reporting_time = $reporting_time !== ''
            ? $reporting_time : null;

        $reporting_location = $reporting_location !== ''
            ? $reporting_location : null;

        // Update only applications belonging to this employer
        $update_sql = "
            UPDATE applications
            INNER JOIN jobs
                ON applications.job_id = jobs.id
            SET
                applications.status = ?,
                applications.employer_message = ?,
                applications.reporting_date = ?,
                applications.reporting_time = ?,
                applications.reporting_location = ?
            WHERE applications.id = ?
            AND jobs.employer_id = ?
        ";

        $stmt = $conn->prepare($update_sql);

        if ($stmt) {

            $stmt->bind_param(
                "sssssii",
                $new_status,
                $employer_message,
                $reporting_date,
                $reporting_time,
                $reporting_location,
                $application_id,
                $employer_id
            );

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {
                    $message = "Employer response and reporting details saved successfully.";
                } else {
                    // A matching record may be unchanged.
                    $check = $conn->prepare("
                        SELECT applications.id
                        FROM applications
                        INNER JOIN jobs
                            ON applications.job_id = jobs.id
                        WHERE applications.id = ?
                        AND jobs.employer_id = ?
                    ");

                    $check->bind_param(
                        "ii",
                        $application_id,
                        $employer_id
                    );

                    $check->execute();
                    $check_result = $check->get_result();

                    if ($check_result->num_rows > 0) {
                        $message = "Application details saved. No changes were needed.";
                    } else {
                        $error = "Application not found for your account.";
                    }

                    $check->close();
                }

            } else {
                $error = "Could not save the employer response.";
            }

            $stmt->close();

        } else {
            $error = "Could not prepare the database update.";
        }
    }
}

// Retrieve applicants for this employer's jobs
$sql = "
    SELECT
        applications.id AS application_id,
        applications.applied_at,
        applications.cover_letter,
        applications.status,
        applications.employer_message,
        applications.reporting_date,
        applications.reporting_time,
        applications.reporting_location,
        users.fullname,
        users.email,
        jobs.job_title,
        jobs.company_name,
        jobs.location

    FROM applications

    INNER JOIN users
        ON applications.jobseeker_id = users.id

    INNER JOIN jobs
        ON applications.job_id = jobs.id

    WHERE jobs.employer_id = ?

    ORDER BY applications.applied_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $employer_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Applications - MEGA 4C</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h1 {
    color: #173b70;
    text-align: center;
}

.application-card {
    background: white;
    padding: 22px;
    margin: 20px 0;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.application-card h2 {
    color: #173b70;
}

input, select, textarea {
    width: 100%;
    padding: 10px;
    margin: 8px 0 15px;
    box-sizing: border-box;
    border: 1px solid #ccc;
    border-radius: 5px;
}

textarea {
    min-height: 85px;
}

button {
    padding: 11px 18px;
    border: none;
    border-radius: 5px;
    color: white;
    cursor: pointer;
    margin-top: 10px;
}

.update {
    background: #087f5b;
}

.back {
    display: inline-block;
    background: #173b70;
    color: white;
    padding: 10px 18px;
    text-decoration: none;
    border-radius: 5px;
}

.message {
    background: #d1fae5;
    padding: 12px;
    border-radius: 5px;
    color: #065f46;
}

.error {
    background: #fee2e2;
    padding: 12px;
    border-radius: 5px;
    color: #991b1b;
}

.empty {
    background: white;
    padding: 25px;
    text-align: center;
    border-radius: 10px;
}

label {
    font-weight: bold;
}
</style>

</head>

<body>

<div class="container">

<h1>Manage Job Applications</h1>

<p>Review applicants and send employment responses and reporting instructions.</p>

<?php if ($message !== ''): ?>
    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="error">
        <?php echo htmlspecialchars($error); ?>
    </p>
<?php endif; ?>

<?php if ($result->num_rows > 0): ?>

    <?php while ($applicant = $result->fetch_assoc()): ?>

        <div class="application-card">

            <h2>
                <?php echo htmlspecialchars($applicant['fullname']); ?>
            </h2>

            <p>
                <strong>Email:</strong>
                <?php echo htmlspecialchars($applicant['email']); ?>
            </p>

            <p>
                <strong>Job Applied For:</strong>
                <?php echo htmlspecialchars($applicant['job_title']); ?>
            </p>

            <p>
                <strong>Company:</strong>
                <?php echo htmlspecialchars($applicant['company_name']); ?>
            </p>

            <p>
                <strong>Job Location:</strong>
                <?php echo htmlspecialchars($applicant['location']); ?>
            </p>

            <p>
                <strong>Application Date:</strong>
                <?php echo htmlspecialchars($applicant['applied_at']); ?>
            </p>

            <p>
                <strong>Cover Letter:</strong><br>
                <?php
                echo nl2br(
                    htmlspecialchars($applicant['cover_letter'] ?? '')
                );
                ?>
            </p>

            <hr>

            <form method="POST" action="manage_applications.php">

                <input type="hidden"
                       name="application_id"
                       value="<?php echo (int)$applicant['application_id']; ?>">

                <label>Application Status:</label>

                <select name="status" required>

                    <?php
                    $statuses = [
                        'pending' => 'Pending',
                        'shortlisted' => 'Shortlisted',
                        'accepted' => 'Accepted',
                        'rejected' => 'Rejected'
                    ];
                    ?>

                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?php echo $value; ?>"
                            <?php
                            if ($applicant['status'] === $value) {
                                echo 'selected';
                            }
                            ?>>
                            <?php echo $label; ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <label>Message to Jobseeker:</label>

                <textarea name="employer_message"
                    placeholder="Write your response to the applicant..."><?php
                    echo htmlspecialchars(
                        $applicant['employer_message'] ?? ''
                    );
                ?></textarea>

                <h3>Reporting Instructions</h3>

                <label>Reporting Date:</label>

                <input type="date"
                       name="reporting_date"
                       value="<?php echo htmlspecialchars($applicant['reporting_date'] ?? ''); ?>">

                <label>Reporting Time:</label>

                <input type="time"
                       name="reporting_time"
                       value="<?php echo htmlspecialchars($applicant['reporting_time'] ?? ''); ?>">

                <label>Reporting Location:</label>

                <input type="text"
                       name="reporting_location"
                       placeholder="Enter reporting location"
                       value="<?php echo htmlspecialchars($applicant['reporting_location'] ?? ''); ?>">

                <button type="submit"
                        name="update_status"
                        class="update">
                    Send Employer Response
                </button>

            </form>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <div class="empty">
        <h2>No Applicants Yet</h2>
        <p>No jobseekers have applied for your jobs.</p>
    </div>

<?php endif; ?>

<br>

<a href="employer_dashboard.php" class="back">
    Back to Dashboard
</a>

</div>

</body>
</html>

<?php
$stmt->close();
?>
