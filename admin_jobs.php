
<?php
session_start();
require_once 'db.php';

// Allow administrators only
if (!isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin') {

    header("Location: index.html");
    exit();
}

// Get all jobs posted by employers
$sql = "SELECT
            jobs.id,
            jobs.job_title,
            jobs.company_name,
            jobs.job_description,
            jobs.location,
            jobs.employment_type,
            jobs.salary,
            jobs.application_deadline,
            jobs.status,
            jobs.created_at,
            users.fullname AS employer_name,
            users.email AS employer_email
        FROM jobs
        INNER JOIN users
        ON jobs.employer_id = users.id
        ORDER BY jobs.created_at DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database error: " . htmlspecialchars(mysqli_error($conn)));
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin - Posted Jobs</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f1f4f9;
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 1500px;
    margin: auto;
}

h1 {
    color: #172554;
}

.back {
    display: inline-block;
    background: #172554;
    color: white;
    padding: 10px 15px;
    text-decoration: none;
    border-radius: 5px;
    margin-bottom: 20px;
}

.table-container {
    background: white;
    padding: 15px;
    border-radius: 8px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1000px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
    vertical-align: top;
}

th {
    background: #172554;
    color: white;
}

tr:hover {
    background: #f5f7fa;
}

.status {
    font-weight: bold;
}

.active {
    color: green;
}

.inactive {
    color: #b45309;
}

.no-jobs {
    padding: 20px;
    text-align: center;
    color: #666;
}

</style>
</head>

<body>

<div class="container">

<h1>Admin Dashboard - Posted Jobs</h1>

<p>View all jobs posted by employers in the system.</p>

<a href="admin_dashboard.php" class="back">
    Back to Admin Dashboard
</a>

<div class="table-container">

<?php if (mysqli_num_rows($result) > 0): ?>

<table>

<thead>
<tr>
    <th>ID</th>
    <th>Job Title</th>
    <th>Company</th>
    <th>Employer</th>
    <th>Description</th>
    <th>Location</th>
    <th>Employment Type</th>
    <th>Salary</th>
    <th>Deadline</th>
    <th>Status</th>
    <th>Date Posted</th>
</tr>
</thead>

<tbody>

<?php while ($job = mysqli_fetch_assoc($result)): ?>

<tr>

<td><?= e($job['id']) ?></td>

<td><?= e($job['job_title']) ?></td>

<td><?= e($job['company_name']) ?></td>

<td>
    <?= e($job['employer_name']) ?><br>
    <?= e($job['employer_email']) ?>
</td>

<td><?= nl2br(e($job['job_description'])) ?></td>

<td><?= e($job['location']) ?></td>

<td><?= e($job['employment_type']) ?></td>

<td><?= e($job['salary']) ?></td>

<td><?= e($job['application_deadline']) ?></td>

<td class="status">
    <span class="<?= strtolower($job['status']) === 'active' ? 'active' : 'inactive' ?>">
        <?= e($job['status']) ?>
    </span>
</td>

<td><?= e($job['created_at']) ?></td>

</tr>

<?php endwhile; ?>

</tbody>
</table>

<?php else: ?>

<div class="no-jobs">
    <h3>No jobs have been posted yet.</h3>
</div>

<?php endif; ?>

</div>
</div>

</body>
</html>