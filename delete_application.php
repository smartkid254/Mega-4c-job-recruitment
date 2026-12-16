
<?php
session_start();
require_once 'db.php';

// Check database connection
if (!isset($conn) || !($conn instanceof mysqli)) {
    exit('Database connection failed.');
}

// Only jobseekers can delete their own applications
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'jobseeker'
) {
    header('Location: index.html');
    exit();
}

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: view_applications.php');
    exit();
}

$userId = (int) $_SESSION['user_id'];
$applicationId = (int) ($_POST['application_id'] ?? 0);

// Validate application ID
if ($applicationId <= 0) {
    $_SESSION['delete_message'] = 'Invalid application selected.';
    header('Location: view_applications.php');
    exit();
}

// Delete only an application belonging to this jobseeker
$sql = "DELETE FROM applications
        WHERE id = ? AND jobseeker_id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    $_SESSION['delete_message'] = 'Database error: ' . mysqli_error($conn);
    header('Location: view_applications.php');
    exit();
}

mysqli_stmt_bind_param(
    $stmt,
    'ii',
    $applicationId,
    $userId
);

if (mysqli_stmt_execute($stmt)) {

    if (mysqli_stmt_affected_rows($stmt) === 1) {
        $_SESSION['delete_message'] = 'Application deleted successfully.';
    } else {
        $_SESSION['delete_message'] = 'Application not found or you are not authorised to delete it.';
    }

} else {
    $_SESSION['delete_message'] = 'Could not delete application: '
        . mysqli_stmt_error($stmt);
}

mysqli_stmt_close($stmt);

header('Location: view_applications.php');
exit();
?>
