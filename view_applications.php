
<?php
session_start();
require_once 'db.php';

// Check database connection
if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Database connection failed. Please check db.php.");
}

// Check jobseeker login
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'jobseeker'
) {
    header("Location: index.html");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Retrieve applications and employer responses
$sql = "SELECT
            applications.*,
            jobs.job_title,
            jobs.company_name,
            jobs.location,
            jobs.employment_type
        FROM applications
        INNER JOIN jobs
            ON applications.job_id = jobs.id
        WHERE applications.jobseeker_id = ?
        ORDER BY applications.applied_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error: " . htmlspecialchars(mysqli_error($conn)));
}

mysqli_stmt_bind_param($stmt, "i", $user_id);

if (!mysqli_stmt_execute($stmt)) {
    die("Could not retrieve applications: " .
        htmlspecialchars(mysqli_stmt_error($stmt)));
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Could not read application records.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Applications - MEGA 4C</title>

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
            text-align: center;
            color: #173b70;
        }

        .application-card {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .application-card h2 {
            color: #173b70;
        }

        .status {
            display: inline-block;
            padding: 7px 14px;
            background: #e0f2fe;
            color: #0369a1;
            border-radius: 20px;
            text-transform: capitalize;
        }

        .employer-response {
            background: #eff6ff;
            border-left: 5px solid #2563eb;
            padding: 18px;
            margin-top: 20px;
            border-radius: 6px;
        }

        .reporting-details {
            background: #ecfdf5;
            border-left: 5px solid #16a34a;
            padding: 18px;
            margin-top: 15px;
            border-radius: 6px;
        }

        .empty {
            background: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px;
        }

        .back {
            display: inline-block;
            padding: 10px 20px;
            background: #173b70;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .delete-button {
            background: #dc2626;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 15px;
        }

        .delete-button:hover {
            background: #991b1b;
        }

        .message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 5px;
            background: #d1fae5;
            color: #065f46;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>My Job Applications</h1>

    <p>Track your applications and read responses from employers.</p>

    <?php
    // Display application deletion feedback
    if (isset($_SESSION['delete_message'])):
    ?>
        <div class="message">
            <?php
            echo htmlspecialchars(
                $_SESSION['delete_message'],
                ENT_QUOTES,
                'UTF-8'
            );

            unset($_SESSION['delete_message']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <?php while ($application = mysqli_fetch_assoc($result)): ?>

            <div class="application-card">

                <h2>
                    <?php
                    echo htmlspecialchars(
                        $application['job_title'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </h2>

                <p>
                    <strong>Company:</strong>
                    <?php
                    echo htmlspecialchars(
                        $application['company_name'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </p>

                <p>
                    <strong>Location:</strong>
                    <?php
                    echo htmlspecialchars(
                        $application['location'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </p>

                <p>
                    <strong>Employment Type:</strong>
                    <?php
                    echo htmlspecialchars(
                        $application['employment_type'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </p>

                <p>
                    <strong>Application Date:</strong>
                    <?php
                    echo htmlspecialchars(
                        $application['applied_at'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </p>

                <p>
                    <strong>Application Status:</strong>

                    <span class="status">
                        <?php
                        echo htmlspecialchars(
                            $application['status'] ?? 'pending',
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </span>
                </p>

                <?php if (!empty($application['employer_message'])): ?>

                    <div class="employer-response">

                        <h3>Message from Employer</h3>

                        <p>
                            <?php
                            echo nl2br(htmlspecialchars(
                                $application['employer_message'],
                                ENT_QUOTES,
                                'UTF-8'
                            ));
                            ?>
                        </p>

                    </div>

                <?php endif; ?>

                <?php
                $has_reporting_details =
                    !empty($application['reporting_date']) ||
                    !empty($application['reporting_time']) ||
                    !empty($application['reporting_location']);
                ?>

                <?php
                if (
                    ($application['status'] ?? '') === 'accepted'
                    && $has_reporting_details
                ):
                ?>

                    <div class="reporting-details">

                        <h3>Job Reporting Instructions</h3>

                        <p>
                            <strong>Reporting Date:</strong>
                            <?php
                            echo !empty($application['reporting_date'])
                                ? htmlspecialchars($application['reporting_date'], ENT_QUOTES, 'UTF-8')
                                : 'Not provided';
                            ?>
                        </p>

                        <p>
                            <strong>Reporting Time:</strong>
                            <?php
                            echo !empty($application['reporting_time'])
                                ? htmlspecialchars($application['reporting_time'], ENT_QUOTES, 'UTF-8')
                                : 'Not provided';
                            ?>
                        </p>

                        <p>
                            <strong>Reporting Location:</strong>
                            <?php
                            echo !empty($application['reporting_location'])
                                ? htmlspecialchars($application['reporting_location'], ENT_QUOTES, 'UTF-8')
                                : 'Not provided';
                            ?>
                        </p>

                    </div>

                <?php endif; ?>

                <!-- Delete Application -->
                <form method="POST"
                      action="delete_application.php"
                      onsubmit="return confirm('Are you sure you want to permanently delete this application? This action cannot be undone.');">

                    <input type="hidden"
                           name="application_id"
                           value="<?php echo (int)$application['id']; ?>">

                    <button type="submit"
                            name="delete_application"
                            class="delete-button">
                        Delete Application
                    </button>

                </form>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h2>No Applications Yet</h2>
            <p>You have not applied for any jobs yet.</p>
        </div>

    <?php endif; ?>

    <br><br>

    <a href="jobseeker_dashboard.php" class="back">
        Back to Dashboard
    </a>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
