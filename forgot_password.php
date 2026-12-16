
<?php
session_start();
require_once 'db.php';

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = "Please enter your registered email.";
    } else {

        $stmt = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {

            // Generate a secure reset token
            $token = bin2hex(random_bytes(32));
            $expiry = date(
                'Y-m-d H:i:s',
                strtotime('+30 minutes')
            );

            $update = $conn->prepare(
                "UPDATE users
                 SET reset_token = ?, reset_expiry = ?
                 WHERE email = ?"
            );

            $update->bind_param(
                "sss",
                $token,
                $expiry,
                $email
            );

            if ($update->execute()) {

                $resetLink =
                    "http://localhost/MEGA%204C/reset_password.php?token="
                    . urlencode($token);

                $msg = "Your reset link is ready: " . $resetLink;

            } else {
                $error = "Could not create a reset request.";
            }

            $update->close();

        } else {
            $error = "No account was found with that email.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password - MEGA 4C</title>
</head>
<body>

<h2>Forgot Password</h2>

<?php if ($msg): ?>
    <p style="color:green;">
        <?php echo htmlspecialchars($msg); ?>
    </p>
<?php endif; ?>

<?php if ($error): ?>
    <p style="color:red;">
        <?php echo htmlspecialchars($error); ?>
    </p>
<?php endif; ?>

<form method="POST">
    <label>Enter your registered email:</label>

    <input type="email"
           name="email"
           required
           placeholder="Enter your email">

    <button type="submit">Send Reset Link</button>
</form>

<p>
    <a href="index.html">Back to Login</a>
</p>

</body>
</html>
