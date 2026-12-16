
<?php
session_start();
require_once 'db.php';

// Check administrator login
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.html");
    exit();
}

// Retrieve dashboard statistics
$sql = "SELECT
    (SELECT COUNT(*) FROM users) AS total_users,

    (SELECT COUNT(*) FROM users
     WHERE role = 'jobseeker') AS total_jobseekers,

    (SELECT COUNT(*) FROM users
     WHERE role = 'employer') AS total_employers,

    (SELECT COUNT(*) FROM jobs) AS total_jobs,

    (SELECT COUNT(*) FROM applications) AS total_applications,

    (SELECT COUNT(*) FROM documents
     WHERE approval_status = 'Pending') AS pending_documents";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Dashboard database error: " . mysqli_error($conn));
}

$stats = mysqli_fetch_assoc($result);

// Get recent users
$usersQuery = mysqli_query(
    $conn,
    "SELECT id, fullname, email, role
     FROM users
     ORDER BY id DESC
     LIMIT 5"
);

if (!$usersQuery) {
    die("Users query error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard - MEGA 4C</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
}

/* Sidebar */

.sidebar {
    width: 250px;
    height: 100vh;
    background: #173b70;
    position: fixed;
    left: 0;
    top: 0;
    padding: 20px;
    color: white;
}

.sidebar h2 {
    text-align: center;
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: white;
    padding: 14px;
    margin: 8px 0;
    text-decoration: none;
    border-radius: 5px;
}

.sidebar a:hover {
    background: #2563a6;
}

.logout {
    background: #dc2626;
    margin-top: 30px !important;
}

/* Main content */

.main {
    margin-left: 250px;
    padding: 25px;
}

.topbar {
    background: white;
    padding: 18px 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.topbar h1 {
    color: #173b70;
    margin: 0;
    font-size: 25px;
}

/* Statistics cards */

.dashboard-cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.card h3 {
    color: #555;
    font-size: 16px;
}

.card h2 {
    color: #173b70;
    font-size: 30px;
    margin-bottom: 5px;
}

.card a {
    text-decoration: none;
    color: #2563eb;
}

/* Management sections */

.section {
    background: white;
    padding: 25px;
    margin-top: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.section h2 {
    color: #173b70;
}

.management-links {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.management-links a {
    display: block;
    background: #173b70;
    color: white;
    padding: 18px;
    text-align: center;
    border-radius: 6px;
    text-decoration: none;
}

.management-links a:hover {
    background: #2563a6;
}

/* Users table */

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #173b70;
    color: white;
}

@media (max-width: 850px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
    }

    .dashboard-cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 550px) {
    .dashboard-cards,
    .management-links {
        grid-template-columns: 1fr;
    }

    .topbar {
        display: block;
    }

    table {
        font-size: 12px;
    }
}

</style>

</head>

<body>

<!-- Sidebar -->

<div class="sidebar">

    <h2>MEGA 4C</h2>

    <a href="admin_dashboard.php">Dashboard</a>

    <a href="admin_documents.php">Document Approval</a>

    <a href="#users">Manage Users</a>

    <a href="#management">Manage System</a>

    <a href="index.html" class="logout">Logout</a>

</div>

<!-- Main dashboard -->

<div class="main">

    <div class="topbar">

        <h1>Administrator Dashboard</h1>

        <span>Welcome, Administrator</span>

    </div>

    <!-- Statistics -->

    <div class="dashboard-cards">

        <div class="card">
            <h3>Total Registered Users</h3>
            <h2><?php echo (int)$stats['total_users']; ?></h2>
        </div>

        <div class="card">
            <h3>Total Jobseekers</h3>
            <h2><?php echo (int)$stats['total_jobseekers']; ?></h2>
        </div>

        <div class="card">
            <h3>Total Employers</h3>
            <h2><?php echo (int)$stats['total_employers']; ?></h2>
        </div>

        <div class="card">
            <h3>Total Jobs Posted</h3>
            <h2><?php echo (int)$stats['total_jobs']; ?></h2>
        </div>


        <div class="card">
            <h3>Total Applications</h3>
            <h2><?php echo (int)$stats['total_applications']; ?></h2>
        </div>

        <div class="card">
            <h3>Pending Documents</h3>
            <h2><?php echo (int)$stats['pending_documents']; ?></h2>
            <a href="admin_documents.php">Review Documents</a>
        </div>


        <div class="section">
    <h2>Manage Posted Jobs</h2>
    <a href="admin_jobs.php" class="action">
        View Posted Jobs
   </a>
</div>

    <div class="section">
    <h2>Document Management</h2>
    <a href="document_portal.php" class="action">
        Manage All Documents
    </a>
</div>


<div class="section">
    <h2>Manage Jobseekers</h2>
    <a href="admin_jobseekers.php" class="action">
        Manage Jobseekers
    </a>
</div>

<div class="section">
    <h2>Manage Employers</h2>
    <a href="admin_manage_employers.php" class="action">
        Manage Employers
    </a>
</div>

<div class="section">
    <h2>Manage Website Users</h2>
    <a href="admin_manage_users.php" class="action">
        Manage Users
    </a>
</div>
</div>


    <!-- Management links -->

    <div class="section" id="management">

        <h2>System Management</h2>

        <div class="management-links">

            <a href="admin_documents.php">
                Review Jobseeker Documents
            </a>

            <a href="#users">
                View Registered Users
            </a>

        </div>

    </div>

    <!-- Recent users -->

    <div class="section" id="users">

        <h2>Recently Registered Users</h2>

        <table>

            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Role</th>
            </tr>

            <?php if (mysqli_num_rows($usersQuery) > 0): ?>

                <?php while ($user = mysqli_fetch_assoc($usersQuery)): ?>

                    <tr>

                        <td>
                            <?php echo (int)$user['id']; ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user['fullname']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user['email']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($user['role']); ?>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">No registered users found.</td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>

<?php
mysqli_free_result($usersQuery);
mysqli_free_result($result);
?>
