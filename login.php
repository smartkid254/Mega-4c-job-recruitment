
<?php
session_start();
require_once "db.php";

function redirect_to_login($error)
{
    header("Location: index.html?login_error=" . urlencode($error));
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.html");
    exit();
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if (
    !is_string($email) ||
    !is_string($password) ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    $password === ""
) {
    redirect_to_login("credentials");
}

// Find user account, including account status
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, fullname, role, password, account_status
     FROM users
     WHERE email = ?
     LIMIT 1"
);

if (!$stmt) {
    redirect_to_login("unavailable");
}

mysqli_stmt_bind_param($stmt, "s", $email);

if (!mysqli_stmt_execute($stmt)) {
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

// Verify password first
if (
    !$user ||
    !password_verify($password, $user["password"])
) {
    redirect_to_login("credentials");
}

// Allow all three account types
$allowed_roles = ["admin", "jobseeker", "employer"];

if (!in_array($user["role"], $allowed_roles, true)) {
    redirect_to_login("account");
}

// =======================================
// CHECK WHETHER THE ACCOUNT IS DEACTIVATED
// =======================================

if ($user["account_status"] !== "active") {

    if ($user["role"] === "employer" ||
        $user["role"] === "jobseeker") {

        redirect_to_login("deactivated");
    }

    // Admin accounts must also be active
    redirect_to_login("deactivated");
}

// =======================================
// CREATE LOGIN SESSION
// =======================================

session_regenerate_id(true);

$_SESSION["user_id"] = $user["id"];
$_SESSION["fullname"] = $user["fullname"];
$_SESSION["role"] = $user["role"];

// Redirect according to account role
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
?>
