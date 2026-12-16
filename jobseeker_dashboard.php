
<?php
session_start();
require_once "db.php";

// Protect dashboard
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Check account role
if ($_SESSION["role"] !== "jobseeker") {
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

<title>Job Seeker Dashboard | MEGA 4C</title>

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
    margin-bottom: 35px;
    color: #60a5fa;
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
    font-size: 25px;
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
    margin: 5px;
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
   <a href="explore_jobs.php">Find Jobs</a>
    <a href="view_applications.php">My Applications</a>
    <a href="#profile">My Profile</a>
    <a href="logout.php">Logout</a>

</div>

<div class="main" id="home">

    <div class="header">
        <div>
            <h1>Job Seeker Dashboard</h1>
            <p class="welcome">
                Welcome back, <?php echo $fullname; ?>!
            </p>
        </div>

        <a href="logout.php" class="logout">Logout</a>
    </div>

    <div class="cards">

        <div class="card">
            <h3>Available Jobs</h3>
            <p>Explore</p>
        </div>

        <div class="card">
            <h3>My Applications</h3>
            <p>Track</p>
        </div>

        <div class="card">
            <h3>My Profile</h3>
            <p>Update</p>
        </div>

    </div>

   
<div class="section" id="jobs">
    <h2>Find Opportunities</h2>

    <p>
        Discover job opportunities that match your
        skills and interests.
    </p>

 <a href="explore_jobs.php" class="action">
    Explore Jobs
</a>
</div>


    

<div class="section" id="applications">

    <h2>My Applications</h2>

    <a href="view_applications.php" class="action">
        View My Applications
    </a>

</div>


<div class="section" id="documents">

    <h2>My Documents</h2>

    <a href="document_portal.php" class="action">
        Upload / View Documents
    </a>

</div>


    <div class="section" id="profile">
        <h2>Build Your Profile</h2>
        <p>Update your personal information, qualifications and skills.</p>
        <a href="#profile" class="action">Update Profile</a>
    </div>

</div>

</body>
</html>
