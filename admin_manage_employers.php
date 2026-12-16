
<?php
session_start();
require_once 'db.php';

// Protect administrator page
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: index.html");
    exit();
}

$message = "";
$error = "";

// Generate security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Activate or deactivate an employer
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Invalid security token.";
    } else {

        $employer_id = filter_input(
            INPUT_POST,
            'employer_id',
            FILTER_VALIDATE_INT
        );

        $action = $_POST['action'] ?? '';

        if (
            !$employer_id ||
            !in_array($action, ['deactivate', 'activate'], true)
        ) {
            $error = "Invalid request.";
        } else {

            $status = ($action === 'deactivate')
                ? 'inactive'
                : 'active';

            $stmt = $conn->prepare("
                UPDATE users
                SET account_status = ?
                WHERE id = ?
                AND role = 'employer'
            ");

            if ($stmt) {
                $stmt->bind_param("si", $status, $employer_id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $message = "Employer account updated successfully.";
                } else {
                    $error = "No employer account was changed.";
                }

                $stmt->close();
            } else {
                $error = "Database error: " . $conn->error;
            }
        }
    }
}

// Get employer statistics
$employers = $conn->query("
    SELECT
        u.id,
        u.fullname,
        u.email,
        u.created_at,
        u.account_status,

        (SELECT COUNT(*)
         FROM jobs j
         WHERE j.employer_id = u.id) AS total_jobs,

        (SELECT COUNT(*)
         FROM jobs j
         WHERE j.employer_id = u.id
         AND j.status = 'active') AS active_jobs,

        (SELECT COUNT(*)
         FROM applications a
         INNER JOIN jobs j ON a.job_id = j.id
         WHERE j.employer_id = u.id) AS total_applications

    FROM users u
    WHERE u.role = 'employer'
    ORDER BY u.id DESC
");

if (!$employers) {
    die("Employer query failed: " . htmlspecialchars($conn->error));
}

// Get all jobs posted by employers
$jobs = $conn->query("
    SELECT
        j.id,
        j.employer_id,
        j.job_title,
        j.company_name,
        j.location,
        j.employment_type,
        j.salary,
        j.application_deadline,
        j.status,
        j.created_at,
        u.fullname AS employer_name,

        (SELECT COUNT(*)
         FROM applications a
         WHERE a.job_id = j.id) AS applicant_count

    FROM jobs j
    INNER JOIN users u ON j.employer_id = u.id
    WHERE u.role = 'employer'
    ORDER BY j.id DESC
");

if (!$jobs) {
    die("Jobs query failed: " . htmlspecialchars($conn->error));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin - Employer Management</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f4f9;
    color: #333;
}

header {
    background: #142b4a;
    color: white;
    padding: 25px;
    text-align: center;
}

.container {
    width: 95%;
    max-width: 1400px;
    margin: 25px auto;
}

.back {
    display: inline-block;
    background: #142b4a;
    color: white;
    padding: 11px 17px;
    text-decoration: none;
    border-radius: 5px;
    margin-bottom: 20px;
}

h2 {
    color: #142b4a;
    margin-top: 30px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
    margin: 20px 0;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 9px;
    box-shadow: 0 3px 10px rgba(0,0,0,.06);
}

.card h3 {
    font-size: 15px;
    color: #666;
}

.number {
    font-size: 30px;
    font-weight: bold;
    color: #142b4a;
}

.table-box {
    background: white;
    padding: 15px;
    border-radius: 8px;
    overflow-x: auto;
    margin-bottom: 30px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #142b4a;
    color: white;
}

tr:hover {
    background: #f5f7fa;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: bold;
}

.active {
    background: #d4edda;
    color: #155724;
}

.inactive {
    background: #f8d7da;
    color: #721c24;
}

button {
    border: none;
    padding: 9px 12px;
    color: white;
    border-radius: 5px;
    cursor: pointer;
}

.remove {
    background: #dc3545;
}

.restore {
    background: #198754;
}

.message {
    padding: 13px;
    background: #d4edda;
    color: #155724;
    margin-bottom: 15px;
}

.error {
    padding: 13px;
    background: #f8d7da;
    color: #721c24;
    margin-bottom: 15px;
}

@media(max-width:600px) {
    header {
        padding: 15px;
    }
}
</style>
</head>

<body>

<header>
    <h1>CareerConnect Admin Panel</h1>
    <p>Employer Management and Activity Monitoring</p>
</header>

<div class="container">

<a href="admin_dashboard.php" class="back">
    Back to Admin Dashboard
</a>

<?php if ($message): ?>
<div class="message">
    <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="error">
    <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<?php
$total_employers = $employers->num_rows;
$total_jobs = 0;
$total_applications = 0;
$active_employers = 0;
?>

<?php
// Calculate dashboard statistics
$employers->data_seek(0);

while ($e = $employers->fetch_assoc()) {
    $total_jobs += (int)$e['total_jobs'];
    $total_applications += (int)$e['total_applications'];

    if ($e['account_status'] === 'active') {
        $active_employers++;
    }
}

$employers->data_seek(0);
?>

<div class="cards">

    <div class="card">
        <h3>Total Employers</h3>
        <div class="number"><?= $total_employers ?></div>
    </div>

    <div class="card">
        <h3>Active Employers</h3>
        <div class="number"><?= $active_employers ?></div>
    </div>

    <div class="card">
        <h3>Total Jobs Posted</h3>
        <div class="number"><?= $total_jobs ?></div>
    </div>

    <div class="card">
        <h3>Total Applications</h3>
        <div class="number"><?= $total_applications ?></div>
    </div>

</div>

<h2>1. Registered Employers</h2>

<div class="table-box">

<table>
<thead>
<tr>
    <th>ID</th>
    <th>Employer Name</th>
    <th>Email</th>
    <th>Registration Date</th>
    <th>Jobs Posted</th>
    <th>Active Jobs</th>
    <th>Applications</th>
    <th>Account Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php if ($total_employers > 0): ?>

<?php while ($employer = $employers->fetch_assoc()): ?>

<tr>
    <td><?= (int)$employer['id'] ?></td>

    <td>
        <?= htmlspecialchars($employer['fullname']) ?>
    </td>

    <td>
        <?= htmlspecialchars($employer['email']) ?>
    </td>

    <td>
        <?= htmlspecialchars($employer['created_at'] ?? '') ?>
    </td>

    <td><?= (int)$employer['total_jobs'] ?></td>

    <td><?= (int)$employer['active_jobs'] ?></td>

    <td><?= (int)$employer['total_applications'] ?></td>

    <td>
        <span class="status <?= htmlspecialchars($employer['account_status']) ?>">
            <?= strtoupper(htmlspecialchars($employer['account_status'])) ?>
        </span>
    </td>

    <td>
        <form method="POST"
              onsubmit="return confirm('Change this employer account status?');">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden"
                   name="employer_id"
                   value="<?= (int)$employer['id'] ?>">

            <?php if ($employer['account_status'] === 'active'): ?>

                <button type="submit"
                        name="action"
                        value="deactivate"
                        class="remove">
                    Deactivate
                </button>

            <?php else: ?>

                <button type="submit"
                        name="action"
                        value="activate"
                        class="restore">
                    Restore
                </button>

            <?php endif; ?>

        </form>
    </td>
</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="9">No employers registered.</td>
</tr>

<?php endif; ?>

</tbody>
</table>
</div>

<h2>2. All Jobs Posted by Employers</h2>

<div class="table-box">

<table>
<thead>
<tr>
    <th>Job ID</th>
    <th>Employer</th>
    <th>Company</th>
    <th>Job Title</th>
    <th>Location</th>
    <th>Employment Type</th>
    <th>Salary</th>
    <th>Applicants</th>
    <th>Deadline</th>
    <th>Status</th>
</tr>
</thead>

<tbody>

<?php if ($jobs->num_rows > 0): ?>

<?php while ($job = $jobs->fetch_assoc()): ?>

<tr>
    <td><?= (int)$job['id'] ?></td>

    <td><?= htmlspecialchars($job['employer_name']) ?></td>

    <td><?= htmlspecialchars($job['company_name']) ?></td>

    <td><?= htmlspecialchars($job['job_title']) ?></td>

    <td><?= htmlspecialchars($job['location']) ?></td>

    <td><?= htmlspecialchars($job['employment_type']) ?></td>

    <td><?= htmlspecialchars($job['salary'] ?? '') ?></td>

    <td><?= (int)$job['applicant_count'] ?></td>

    <td><?= htmlspecialchars($job['application_deadline'] ?? '') ?></td>

    <td>
        <span class="status <?= $job['status'] === 'active' ? 'active' : 'inactive' ?>">
            <?= strtoupper(htmlspecialchars($job['status'])) ?>
        </span>
    </td>
</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="10">No jobs have been posted yet.</td>
</tr>

<?php endif; ?>

</tbody>
</table>

</div>

</div>

</body>
</html>
