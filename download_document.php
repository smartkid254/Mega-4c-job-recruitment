
<?php
session_start();
require_once 'db.php';

// Administrator access only
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    http_response_code(403);
    exit("Access denied.");
}

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    exit("Invalid document ID.");
}

$sql = "SELECT original_name, stored_name, mime_type
        FROM documents
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$document = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$document) {
    http_response_code(404);
    exit("Document not found.");
}

$storedName = $document['stored_name'];

if (!preg_match('/^[a-f0-9]{40}\.(pdf|docx|jpg|jpeg|png)$/', $storedName)) {
    http_response_code(400);
    exit("Invalid stored filename.");
}

$filePath = __DIR__ . "/private_uploads/" . $storedName;

if (!is_file($filePath)) {
    http_response_code(404);
    exit("Uploaded file does not exist.");
}

$allowedMimes = [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];

if (!in_array($document['mime_type'], $allowedMimes, true)) {
    http_response_code(400);
    exit("Unsupported document type.");
}

header("X-Content-Type-Options: nosniff");
header("Content-Type: application/octet-stream");
header(
    'Content-Disposition: attachment; filename="' .
    str_replace('"', '', basename($document['original_name'])) . '"'
);
header("Content-Length: " . filesize($filePath));

readfile($filePath);
exit();
?>
