<?php
session_start();
require_once 'db.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? '';

    // Validate inputs
    if (
        $fullname === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $password === '' ||
        !in_array($role, ['jobseeker', 'employer'], true)
    ) {
        $message = "Please complete all fields correctly.";
        $messageType = "error";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? LIMIT 1"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "This email is already registered.";
            $messageType = "error";

        } else {

            // Securely hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert new user
            $stmt = $conn->prepare(
                "INSERT INTO users (fullname, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $fullname,
                $email,
                $hashed_password,
                $role
            );

           
if ($stmt->execute()) {

    $user_id = $conn->insert_id;

    // Start user session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['fullname'] = $fullname;
    $_SESSION['role'] = $role;

    // Redirect according to account type
    if ($role === 'jobseeker') {

        header("Location: jobseeker_dashboard.php");
        exit();

    } elseif ($role === 'employer') {

        header("Location: employer_dashboard.php");
        exit();
    }

} else {

    $message = "Registration failed: " . $stmt->error;
    $messageType = "error";
}


            $stmt->close();
        }

        $check->close();
    }
}

// Get selected role from registration link
$selectedRole = $_GET['role'] ?? '';//

if (!in_array($selectedRole, ['jobseeker', 'employer'], true)) {
    $selectedRole = '';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Create Account | CareerConnect</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #eef4ff;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
}

.register-container {
    background: white;
    width: 100%;
    max-width: 480px;
    padding: 35px;
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.08);
}

h1 {
    text-align: center;
    color: #2459a6;
    margin-bottom: 10px;
}

.description {
    text-align: center;
    color: #64748b;
    margin-bottom: 25px;
    line-height: 1.5;
}

label {
    display: block;
    margin-top: 17px;
    margin-bottom: 8px;
    font-weight: bold;
    color: #263750;
}

input, select {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccd6e4;
    border-radius: 8px;
    font-size: 15px;
}

input:focus, select:focus {
    outline: none;
    border-color: #286bd4;
}

button {
    width: 100%;
    padding: 14px;
    margin-top: 25px;
    background: #286bd4;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #1e57b4;
}

.message {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
    text-align: center;
    background: #ffe8e8;
    color: #b42318;
}

.login-link {
    text-align: center;
    margin-top: 22px;
    color: #64748b;
}

.login-link a {
    color: #286bd4;
    text-decoration: none;
    font-weight: bold;
}

</style>

</head>

<body>

<div class="register-container">

    <h1>Create Account</h1>

    <p class="description">
        Join CareerConnect and take the next step
        towards your career goals.
    </p>

    <?php if ($message !== ''): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php">

        <label for="fullname">Full Name</label>

        <input
            type="text"
            id="fullname"
            name="fullname"
            placeholder="Enter your full name"
            maxlength="100"
            required
        >

        <label for="email">Email Address</label>

        <input
            type="email"
            id="email"
            name="email"
            placeholder="Enter your email"
            maxlength="100"
            required
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="Create a password"
            minlength="8"
            required
        >

        <label for="confirm_password">
            Confirm Password
        </label>

        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            placeholder="Confirm your password"
            minlength="8"
            required
        >

        <label for="role">Account Type</label>

        <select id="role" name="role" required>

            <option value="">Select account type</option>

            <option value="jobseeker"
                <?= $selectedRole === 'jobseeker' ? 'selected' : '' ?>>
                Job Seeker
            </option>

            <option value="employer"
                <?= $selectedRole === 'employer' ? 'selected' : '' ?>>
                Employer
            </option>

        </select>

        <button type="submit">
            Create Account
        </button>

    </form>

    <div class="login-link">
        Already have an account?
        <a href="index.html">Log in</a>
    </div>

</div>

</body>
</html>