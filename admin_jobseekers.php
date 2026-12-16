
<?php
session_start();
require_once 'db.php';

// Admin access only
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: index.html");
    exit();
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Get registered jobseekers and their application/document totals
$sql = "
SELECT
    u.id,
    u.fullname,
    u.email,
    u.created_at,

    (SELECT COUNT(*)
     FROM applications a
     WHERE a.jobseeker_id = u.id) AS total_applications,

    (SELECT COUNT(*)
     FROM documents d
     WHERE d.user_id = u.id) AS total_documents,

    (SELECT COUNT(*)
     FROM documents d
     WHERE d.user_id = u.id
     AND d.approval_status = 'Pending') AS pending_documents

FROM users u
WHERE u.role = 'jobseeker'
ORDER BY u.id DESC
";

$jobseekers = mysqli_query($conn, $sql);

if (!$jobseekers) {
    die("Database error: " . e(mysqli_error($conn)));
}

// Get all applications submitted by jobseekers
$appSql = "
SELECT
    a.id AS application_id,
    a.applied_at,
    a.status,
    a.jobseeker_id,
    u.fullname,
    u.email,
    j.job_title,
    j.company_name,
    j.employer_id

FROM applications a

INNER JOIN users u
    ON a.jobseeker_id = u.id

INNER JOIN jobs j
    ON a.job_id = j.id

WHERE u.role = 'jobseeker'

ORDER BY a.applied_at DESC
";

$applications = mysqli_query($conn, $appSql);

if (!$applications) {
    die("Application query error: " . e(mysqli_error($conn)));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin - Jobseeker Management</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f4f9;
    color: #222;
}

.container {
    width: 100%;
    padding: 25px;
}

h1, h2 {
    color: #172554;
}

.back {
    display: inline-block;
    padding: 11px 18px;
    background: #172554;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    margin-bottom: 20px;
}

.summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 18px;
    margin-bottom: 30px;
}

.summary-card {
    background: white;
    padding: 22px;
    border-radius: 9px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.07);
}

.summary-card h3 {
    color: #64748b;
    font-size: 15px;
}

.summary-card p {
    color: #172554;
    font-size: 28px;
    font-weight: bold;
}

.table-box {
    background: white;
    padding: 18px;
    border-radius: 9px;
    margin-bottom: 30px;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #ddd;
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

@media(max-width: 600px) {
    .container {
        padding: 12px;
    }
}

</style>
</head>

<body>

<div class="container">

<h1>Admin Dashboard - Jobseeker Management</h1>

<p>Monitor registered jobseekers, applications and uploaded documents.</p>

<a href="admin_dashboard.php" class="back">
    Back to Admin Dashboard
</a>

<!-- SUMMARY -->

<div class="summary">

<div class="summary-card">
    <h3>Registered Jobseekers</h3>
    <p><?= mysqli_num_rows($jobseekers) ?></p>
</div>

<div class="summary-card">
    <h3>Total Applications</h3>
    <p><?= mysqli_num_rows($applications) ?></p>
</div>

<div class="summary-card">
    <h3>Jobseeker Documents</h3>
    <?php
    $docResult = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM documents"
    );
    $docData = mysqli_fetch_assoc($docResult);
    ?>
    <p><?= (int)$docData['total'] ?></p>
</div>

</div>

<!-- JOBSEEKERS TABLE -->

<div class="table-box">

<h2>Registered Jobseekers</h2>

<table>

<thead>
<tr>
    <th>ID</th>
    <th>Full Name</th>
    <th>Email</th>
    <th>Applications</th>
    <th>Documents</th>
    <th>Pending Documents</th>
    <th>Registered</th>
</tr>
</thead>

<tbody>

<?php while ($user = mysqli_fetch_assoc($jobseekers)): ?>

<tr>

<td><?= e($user['id']) ?></td>

<td><?= e($user['fullname']) ?></td>

<td><?= e($user['email']) ?></td>

<td><?= (int)$user['total_applications'] ?></td>

<td><?= (int)$user['total_documents'] ?></td>

<td><?= (int)$user['pending_documents'] ?></td>

<td><?= e($user['created_at']) ?></td>

</tr>

<?php endwhile; ?>

</tbody>
</table>

</div>


<!-- APPLICATIONS TABLE -->

<div class="table-box">

<h2>All Jobseeker Applications</h2>

<table>

<thead>
<tr>
    <th>Application ID</th>
    <th>Jobseeker</th>
    <th>Email</th>
    <th>Job Title</th>
    <th>Company</th>
    <th>Employer ID</th>
    <th>Application Date</th>
    <th>Status</th>
</tr>
</thead>

<tbody>

<?php if (mysqli_num_rows($applications) > 0): ?>

<?php while ($app = mysqli_fetch_assoc($applications)): ?>

<tr>

<td><?= e($app['application_id']) ?></td>

<td><?= e($app['fullname']) ?></td>

<td><?= e($app['email']) ?></td>

<td><?= e($app['job_title']) ?></td>

<td><?= e($app['company_name']) ?></td>

<td><?= e($app['employer_id']) ?></td>

<td><?= e($app['applied_at']) ?></td>

<td class="status">
    <?= e($app['status']) ?>
</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="8">No applications have been submitted yet.</td>
</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</body>
</html>
