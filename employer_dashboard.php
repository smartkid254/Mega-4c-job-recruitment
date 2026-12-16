
<?php
session_start();
require_once "db.php";

// Protect dashboard
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Check account role
if ($_SESSION["role"] !== "employer") {
    header("Location: login.php");
    exit();
}

$fullname = htmlspecialchars($_SESSION["fullname"]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Employer Dashboard | MEGA 4C</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
}

.sidebar {
    width: 240px;
    height: 100vh;
    background: #142b4a;
    color: white;
    position: fixed;
    padding: 25px 20px;
}

.sidebar h2 {
    color: #60a5fa;
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 8px;
    border-radius: 6px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.header {
    background: white;
    padding: 22px;
    border-radius: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.header h1 {
    color: #142b4a;
}

.welcome {
    color: #64748b;
    margin-top: 8px;
}

.logout {
    background: #dc2626;
    color: white;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 6px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.card h3 {
    color: #64748b;
    font-size: 15px;
    margin-bottom: 12px;
}

.card p {
    color: #2563eb;
    font-size: 24px;
    font-weight: bold;
}

.section {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.section h2 {
    color: #142b4a;
    margin-bottom: 15px;
}

.action {
    display: inline-block;
    background: #2563eb;
    color: white;
    text-decoration: none;
    padding: 12px 18px;
    border-radius: 6px;
    margin-top: 15px;
}

.action:hover {
    background: #1d4ed8;
}

@media(max-width: 700px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }
}
</style>
</head>

<body>

<div class="sidebar">

    <h2>MEGA 4C</h2>

    <a href="#home" class="active">Dashboard</a>
    <a href="#post">Post Jobs</a>
    <a href="#manage">Manage Jobs</a>
    <a href="#applicants">Applicants</a>
    <a href="#profile">Company Profile</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main" id="home">

    <div class="header">
        <div>
            <h1>Employer Dashboard</h1>
            <p class="welcome">
                Welcome back, <?php echo $fullname; ?>!
            </p>
        </div>

        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="cards">

        <div class="card">
            <h3>Post New Jobs</h3>
            <p>Create</p>
        </div>

        <div class="card">
            <h3>Manage Jobs</h3>
            <p>Manage</p>
        </div>

        <div class="card">
            <h3>Job Applicants</h3>
            <p>Review</p>
        </div>

    </div>

    <div class="section" id="post">
        <h2>Post a New Job</h2>
        <p>Create job opportunities and attract qualified candidates.</p>
        <a href="post_job.php" class="action">Post Job Now</a>
    </div>

    <div class="section">
    <h2>Jobseeker Documents</h2>
    <p>Review documents submitted by applicants for your jobs.</p>
    <a href="document_portal.php" class="action">
        View Applicant Documents
    </a>
</div>

    <div class="section" id="manage">
        <h2>Manage Jobs</h2>
        <p>View and manage the job opportunities you have posted.</p>
        <a href="manage_jobs.php" class="action">Manage Jobs</a>
    </div>

   
<div class="section" id="applicants">

    <h2>View Applicants</h2>

    <p>Review applications submitted by jobseekers.</p>

    <a href="manage_applications.php" class="action">
        Manage Applications
    </a>

</div>


    <div class="section" id="profile">
        <h2>Company Profile</h2>
        <p>Manage your company information and details.</p>
        <a href="#profile" class="action">Update Profile</a>
    </div>

</div>

</body>
</html>
