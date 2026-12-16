
<?php
session_start();
require_once 'db.php';

// Retrieve active jobs from the database
$sql = "SELECT * FROM jobs
        WHERE status = 'active'
        ORDER BY created_at DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Explore Jobs - MEGA 4C</title>
    <style>
        body {
            font-family: Arial;
            background: #f4f6f9;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        .job-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #ccc;
        }

        h1, h2 {
            color: #173b70;
        }

        .apply {
            background: green;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="container">

<h1>Explore Available Jobs</h1>

<?php if (mysqli_num_rows($result) > 0): ?>

    <?php while ($job = mysqli_fetch_assoc($result)): ?>

        <div class="job-card">

            <h2>
                <?php echo htmlspecialchars($job['job_title']); ?>
            </h2>

            <p><strong>Company:</strong>
                <?php echo htmlspecialchars($job['company_name']); ?>
            </p>

            <p><strong>Location:</strong>
                <?php echo htmlspecialchars($job['location']); ?>
            </p>

            <p><strong>Job Type:</strong>
                <?php echo htmlspecialchars($job['employment_type']); ?>
            </p>

            <p><strong>Salary:</strong>
                <?php echo htmlspecialchars($job['salary'] ?? 'Not specified'); ?>
            </p>

            <p><strong>Description:</strong><br>
                <?php echo nl2br(htmlspecialchars($job['job_description'])); ?>
            </p>

            <p><strong>Deadline:</strong>
                <?php echo htmlspecialchars($job['application_deadline'] ?? 'Not specified'); ?>
            </p>

            <a class="apply"
               href="apply_job.php?job_id=<?php echo (int)$job['id']; ?>">
               Apply Now
            </a>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <h2>No jobs available currently.</h2>

    <p>Please check again later.</p>

<?php endif; ?>

</div>

</body>
</html>
