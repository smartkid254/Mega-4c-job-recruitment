
<?php
session_start();
require_once "db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Allow employers only
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "employer") {
    header("Location: login.php");
    exit();
}

$employer_id = $_SESSION["user_id"];

// Get applicants for jobs belonging to this employer

$sql = "SELECT
            applications.id,
            applications.cover_letter,
            applications.status,
            applications.applied_at,
            users.fullname,
            users.email,
            jobs.job_title
        FROM applications
        INNER JOIN users
            ON applications.jobseeker_id = users.id
        INNER JOIN jobs
            ON applications.job_id = jobs.id
        WHERE jobs.employer_id = ?
        ORDER BY applications.applied_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Query preparation failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $employer_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Applicants | MEGA 4C</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        h2 {
            color: #173b65;
        }

        .applicant {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 18px;
            margin: 15px 0;
        }

        .applicant h3 {
            color: #173b65;
        }

        .status {
            background: #e8f0fe;
            padding: 6px 12px;
            border-radius: 5px;
        }

        .back {
            display: inline-block;
            background: #173b65;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 5px;
        }

        .empty {
            background: #fff3cd;
            padding: 15px;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="container">

    <a href="employer_dashboard.php" class="back">
        Back to Dashboard
    </a>

    <h2>View Applicants</h2>

    <p>Review applications submitted by job seekers.</p>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <?php while ($applicant = mysqli_fetch_assoc($result)): ?>

            <div class="applicant">

                <h3>
                    <?php echo htmlspecialchars($applicant["fullname"]); ?>
                </h3>

                <p>
                    <strong>Email:</strong>
                    <?php echo htmlspecialchars($applicant["email"]); ?>
                </p>

                <p>
                    <strong>Job Title:</strong>
                    <?php echo htmlspecialchars($applicant["job_title"]); ?>
                </p>

                <p>
                    <strong>Application Date:</strong>
                    <?php echo htmlspecialchars($applicant["applied_at"]); ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <span class="status">
                        <?php echo htmlspecialchars($applicant["status"]); ?>
                    </span>
                </p>

                <p><strong>Cover Letter:</strong></p>

                <p>
                    <?php
                    echo nl2br(htmlspecialchars(
                        $applicant["cover_letter"] ?? "No cover letter provided."
                    ));
                    ?>
                </p>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            No applicants have applied for your jobs yet.
        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
