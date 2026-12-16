
<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

$message = "";

if (isset($_POST['change_password'])) {

    $user_id = $_SESSION['user_id'];
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $message = "New passwords do not match.";

    } elseif (strlen($new_password) < 8) {
        $message = "Password must have at least 8 characters.";

    } else {

        $stmt = $conn->prepare(
            "SELECT password FROM users WHERE id = ?"
        );

        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($old_password, $user['password'])) {

            $hashed_password = password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );

            $update = $conn->prepare(
                "UPDATE users SET password = ? WHERE id = ?"
            );

            $update->bind_param(
                "si",
                $hashed_password,
                $user_id
            );

            if ($update->execute()) {
                $message = "Password changed successfully!";
            } else {
                $message = "Password update failed.";
            }

            $update->close();

        } else {
            $message = "Incorrect current password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Change Password</title>
</head>
<body>

<h2>Change Your Password</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <input type="password"
           name="old_password"
           placeholder="Current Password"
           required>
    <br><br>

    <input type="password"
           name="new_password"
           placeholder="New Password"
           required>
    <br><br>

    <input type="password"
           name="confirm_password"
           placeholder="Confirm New Password"
           required>
    <br><br>

    <button type="submit" name="change_password">
        Change Password
    </button>

</form>

<p>
    <a href="forgot_password.php">Forgot Password?</a>
</p>

</body>
</html>
