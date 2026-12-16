
<?php
session_start();
require_once 'db.php';

// Only administrators can access this page
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: index.html");
    exit();
}//

// Create CSRF security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Handle account activation/deactivation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Invalid security token. Please try again.";
    } else {

        $user_id = filter_input(
            INPUT_POST,
            'user_id',
            FILTER_VALIDATE_INT
        );

        $action = $_POST['action'] ?? '';

        if (!$user_id || !in_array(
            $action,
            ['deactivate', 'activate'],
            true
        )) {
            $error = "Invalid request.";
        } elseif ($user_id == $_SESSION['user_id']) {
            $error = "You cannot deactivate your own administrator account.";
        } else {

            $new_status = ($action === 'deactivate')
                ? 'inactive'
                : 'active';

            // Only employers and jobseekers can be managed here
            $stmt = $conn->prepare("
                UPDATE users
                SET account_status = ?
                WHERE id = ?
                AND role IN ('employer', 'jobseeker')
            ");

            if ($stmt) {
                $stmt->bind_param("si", $new_status, $user_id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $message = ($action === 'deactivate')
                        ? "User account successfully deactivated."
                        : "User account successfully reactivated.";
                } else {
                    $error = "No eligible account was changed. Check the user ID and current status.";
                }

                $stmt->close();
            } else {
                $error = "Database error: " . $conn->error;
            }
        }
    }
}

// Fetch employers and jobseekers
$sql = "
    SELECT id, fullname, email, role,
           account_status, created_at
    FROM users
    WHERE role IN ('employer', 'jobseeker')
    ORDER BY id DESC
";

$result = $conn->query($sql);

if (!$result) {
    die("Database error: " . htmlspecialchars($conn->error));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin - Manage Users</title>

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

.header {
    background: #142b4a;
    color: white;
    padding: 22px;
    text-align: center;
}

.container {
    width: 95%;
    max-width: 1200px;
    margin: 30px auto;
}

h2 {
    color: #142b4a;
}

.message {
    background: #d4edda;
    color: #155724;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 5px;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 5px;
}

.table-container {
    background: white;
    padding: 15px;
    border-radius: 8px;
    overflow-x: auto;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #142b4a;
    color: white;
}

tr:hover {
    background: #f5f7fa;
}

.status {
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

.role {
    font-weight: bold;
    text-transform: capitalize;
}

button {
    border: none;
    padding: 9px 13px;
    border-radius: 5px;
    color: white;
    cursor: pointer;
}

.remove {
    background: #dc3545;
}

.restore {
    background: #198754;
}

button:hover {
    opacity: 0.85;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    background: #142b4a;
    color: white;
    padding: 11px 16px;
    text-decoration: none;
    border-radius: 5px;
}
</style>
</head>

<body>

<div class="header">
    <h1>CareerConnect Administration</h1>
    <p>Manage Employers and Jobseekers</p>
</div>

<div class="container">

<a href="admin_dashboard.php" class="back">
    Back to Admin Dashboard
</a>

<h2>Registered Users</h2>

<p>View, deactivate and restore employer and jobseeker accounts.</p>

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

<div class="table-container">

<table>

<thead>
<tr>
    <th>ID</th>
    <th>Full Name</th>
    <th>Email</th>
    <th>Account Type</th>
    <th>Registration Date</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php if ($result->num_rows > 0): ?>

<?php while ($user = $result->fetch_assoc()): ?>

<tr>

<td><?= (int)$user['id'] ?></td>

<td>
<?= htmlspecialchars($user['fullname']) ?>
</td>

<td>
<?= htmlspecialchars($user['email']) ?>
</td>

<td class="role">
<?= htmlspecialchars($user['role']) ?>
</td>

<td>
<?= htmlspecialchars($user['created_at'] ?? '') ?>
</td>

<td>
<span class="status <?= htmlspecialchars($user['account_status']) ?>">
<?= strtoupper(htmlspecialchars($user['account_status'])) ?>
</span>
</td>

<td>

<form method="POST"
      onsubmit="return confirm('Are you sure you want to change this account status?');">

<input type="hidden"
       name="csrf_token"
       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

<input type="hidden"
       name="user_id"
       value="<?= (int)$user['id'] ?>">

<?php if ($user['account_status'] === 'active'): ?>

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
<td colspan="7">No employers or jobseekers registered.</td>
</tr>

<?php endif; ?>

</tbody>
</table>

</div>
</div>


</body>
</html>
