
<?php
// Start output buffering before anything is sent to the browser
ob_start();

// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database configuration
require_once __DIR__ . "/db.php";

// Confirm database connection exists
if (!isset($conn) || !($conn instanceof mysqli)) {
    error_log("Database connection missing. Check db.php configuration.");
    header("Location: index.html?login_error=unavailable");
    exit();
}

// Redirect function
function redirect_to_login($error)
{
    header("Location: index.html?login_error=" . urlencode($error));
    exit();
}

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.html");
    exit();
}

// Collect login details
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// Validate inputs
if (
    !is_string($email) ||
    !is_string($password) ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    $password === ""
) {
    redirect_to_login("credentials");
}

// Find registered user
$sql = "SELECT id, fullname, role, password, account_status
        FROM users
        WHERE email = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("Login query preparation failed: " . mysqli_error($conn));
    redirect_to_login("unavailable");
}

mysqli_stmt_bind_param($stmt, "s", $email);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Login query execution failed: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    redirect_to_login("unavailable");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    mysqli_stmt_close($stmt);
    redirect_to_login("unavailable");
}

$user = mysqli_fetch_assoc($result);

mysqli_free_result($result);
mysqli_stmt_close($stmt);

// Check email and password
if (!$user || !password_verify($password, $user["password"])) {
    redirect_to_login("credentials");
}

// Check permitted account roles
$allowed_roles = ["admin", "jobseeker", "employer"];

if (!in_array($user["role"], $allowed_roles, true)) {
    redirect_to_login("account");
}

// Check account status
if ($user["account_status"] !== "active") {
    redirect_to_login("deactivated");
}

// Regenerate session ID
session_regenerate_id(true);

// Save user information in session
$_SESSION["user_id"] = $user["id"];
$_SESSION["fullname"] = $user["fullname"];
$_SESSION["role"] = $user["role"];

// Redirect users according to their roles
switch ($user["role"]) {

    case "admin":
        header("Location: admin_dashboard.php");
        exit();

    case "jobseeker":
        header("Location: jobseeker_dashboard.php");
        exit();

    case "employer":
        header("Location: employer_dashboard.php");
        exit();

    default:
        redirect_to_login("account");
}
