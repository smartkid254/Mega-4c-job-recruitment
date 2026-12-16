
<?php
session_start();
require_once 'db.php';

// Only administrators can access this page
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: index.html");
    exit();
}

$message = "";

// Handle document approval or rejection
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['update_document'])) {

    $documentId = (int)($_POST['document_id'] ?? 0);
    $status = $_POST['approval_status'] ?? '';
    $feedback = trim($_POST['admin_feedback'] ?? '');

    $allowedStatuses = ['Approved', 'Rejected'];

    if ($documentId > 0 &&
        in_array($status, $allowedStatuses, true)) {

        $sql = "UPDATE documents
                SET approval_status = ?,
                    admin_feedback = ?
                WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $status,
                $feedback,
                $documentId
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Document review saved successfully.";
            } else {
                $message = "Failed to update document.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $message = "Database query could not be prepared.";
        }

    } else {
        $message = "Invalid document review details.";
    }
}

// Retrieve uploaded documents
$sql = "SELECT
            documents.*,
            users.fullname,
            users.email
        FROM documents
        INNER JOIN users
        ON documents.user_id = users.id
        ORDER BY documents.uploaded_at DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database error: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Document Approval - MEGA 4C</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h1 {
    color: #173b70;
    text-align: center;
}

.document-card {
    background: white;
    padding: 25px;
    margin: 20px 0;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.document-card h2 {
    color: #173b70;
}

.status {
    padding: 7px 12px;
    border-radius: 5px;
    background: #e0f2fe;
    font-weight: bold;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    margin: 8px 0 15px;
    box-sizing: border-box;
}

textarea {
    height: 90px;
}

button {
    background: #173b70;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #2563a6;
}

.download {
    display: inline-block;
    background: #15803d;
    color: white;
    padding: 10px 15px;
    text-decoration: none;
    border-radius: 5px;
    margin-bottom: 15px;
}

.message {
    background: #dcfce7;
    padding: 15px;
    border-radius: 5px;
}

.empty {
    background: white;
    padding: 30px;
    text-align: center;
}

.back {
    display: inline-block;
    margin-top: 20px;
    color: #173b70;
}

</style>

</head>

<body>

<div class="container">

<h1>Jobseeker Document Approval</h1>

<p>Review documents uploaded by registered jobseekers.</p>

<?php if ($message !== ""): ?>

    <div class="message">
        <?php echo htmlspecialchars($message); ?>
    </div>

<?php endif; ?>

<?php if (mysqli_num_rows($result) > 0): ?>

    <?php while ($document = mysqli_fetch_assoc($result)): ?>

        <div class="document-card">

            <h2>
                <?php echo htmlspecialchars($document['document_type']); ?>
            </h2>

            <p>
                <strong>Jobseeker:</strong>
                <?php echo htmlspecialchars($document['fullname']); ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?php echo htmlspecialchars($document['email']); ?>
            </p>

            <p>
                <strong>File:</strong>
                <?php echo htmlspecialchars($document['original_name']); ?>
            </p>

            <p>
                <strong>Upload Date:</strong>
                <?php echo htmlspecialchars($document['uploaded_at']); ?>
            </p>

            <p>
                <strong>Approval Status:</strong>

                <span class="status">
                    <?php echo htmlspecialchars($document['approval_status']); ?>
                </span>
            </p>

            <a class="download"
               href="download_document.php?id=<?php echo (int)$document['id']; ?>">
                Download Document
            </a>

            <form method="POST">

                <input type="hidden"
                       name="document_id"
                       value="<?php echo (int)$document['id']; ?>">

                <label>Choose Decision</label>

                <select name="approval_status" required>
                    <option value="Approved">Approve</option>
                    <option value="Rejected">Reject</option>
                </select>

                <label>Feedback to Jobseeker</label>

                <textarea name="admin_feedback"
                          placeholder="Enter feedback for the jobseeker"><?php
                    echo htmlspecialchars($document['admin_feedback'] ?? '');
                ?></textarea>

                <button type="submit" name="update_document">
                    Submit Approval
                </button>

            </form>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <div class="empty">
        <h2>No Documents Found</h2>
        <p>Uploaded jobseeker documents will appear here.</p>
    </div>

<?php endif; ?>

<a href="admin_dashboard.php" class="back">
    Back to Admin Dashboard
</a>

</div>

</body>
</html>

<?php
mysqli_free_result($result);
?>
