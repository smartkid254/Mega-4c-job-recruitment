
<?php
session_start();
require_once 'db.php';

/* =========================================================
   1. DATABASE AND LOGIN CHECKS
========================================================= */

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    exit('Database connection is not available. Check db.php.');
}

if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'] ?? '', ['admin', 'employer', 'jobseeker'], true)
) {
    header('Location: index.html');
    exit();
}

$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];
$message = '';

$uploadDir = __DIR__ . '/private_uploads/';

if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true)) {
    http_response_code(500);
    exit('Could not create the private_uploads folder.');
}

/* =========================================================
   2. CSRF SECURITY TOKEN
========================================================= */

if (empty($_SESSION['document_csrf'])) {
    $_SESSION['document_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['document_csrf'];

/* =========================================================
   3. CHECK DOCUMENT ACCESS PERMISSIONS
========================================================= */

function canAccessDocument(
    mysqli $conn,
    int $documentId,
    int $userId,
    string $role
): bool {

    if ($role === 'admin') {
        return true;
    }

    if ($role === 'jobseeker') {
        $sql = "SELECT id
                FROM documents
                WHERE id = ? AND user_id = ?
                LIMIT 1";

    } elseif ($role === 'employer') {

        $sql = "SELECT d.id
                FROM documents d
                INNER JOIN applications a
                    ON a.jobseeker_id = d.user_id
                INNER JOIN jobs j
                    ON j.id = a.job_id
                WHERE d.id = ?
                AND j.employer_id = ?
                LIMIT 1";

    } else {
        return false;
    }

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        error_log(mysqli_error($conn));
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'ii', $documentId, $userId);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return false;
    }

    $result = mysqli_stmt_get_result($stmt);

    $allowed = $result && mysqli_num_rows($result) > 0;

    if ($result) {
        mysqli_free_result($result);
    }

    mysqli_stmt_close($stmt);

    return $allowed;
}

/* =========================================================
   4. OPEN DOCUMENT
   Only administrators and employers can open documents.
========================================================= */

if (isset($_GET['open'])) {

    if (!in_array($role, ['admin', 'employer'], true)) {
        http_response_code(403);
        exit('Access denied.');
    }

    $documentId = (int) $_GET['open'];

    if (
        $documentId <= 0 ||
        !canAccessDocument($conn, $documentId, $userId, $role)
    ) {
        http_response_code(403);
        exit('You are not allowed to view this document.');
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT stored_name, original_name, mime_type
         FROM documents
         WHERE id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        http_response_code(500);
        exit('Database query preparation failed.');
    }

    mysqli_stmt_bind_param($stmt, 'i', $documentId);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        http_response_code(500);
        exit('Could not retrieve the document.');
    }

    $result = mysqli_stmt_get_result($stmt);
    $document = $result ? mysqli_fetch_assoc($result) : null;

    if ($result) {
        mysqli_free_result($result);
    }

    mysqli_stmt_close($stmt);

    if (!$document) {
        http_response_code(404);
        exit('Document not found.');
    }

    $storedName = $document['stored_name'];

    if (!preg_match('/^[a-f0-9]{40}\.(pdf|docx|jpg|jpeg|png)$/i', $storedName)) {
        http_response_code(400);
        exit('Invalid document filename.');
    }

    $filePath = $uploadDir . $storedName;

    if (!is_file($filePath)) {
        http_response_code(404);
        exit('Uploaded file not found on the server.');
    }

    $allowedInlineMimes = [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];

    if (!in_array($document['mime_type'], $allowedInlineMimes, true)) {
        http_response_code(415);
        exit('This file cannot be displayed directly. PDF, JPG and PNG files can be opened here.');
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $document['mime_type']);
    header('Content-Disposition: inline; filename="document"');
    header('Content-Length: ' . filesize($filePath));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');

    readfile($filePath);
    exit();
}

/* =========================================================
   5. HANDLE ALL FORM SUBMISSIONS
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* Check CSRF token for every submitted form. */

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        $message = 'Security verification failed. Refresh the page and try again.';

    } else {

        /* -------------------------------------------------
           A. UPLOAD DOCUMENT
        ------------------------------------------------- */

        if (isset($_POST['upload_document']) && $role === 'jobseeker') {

            $documentType = trim($_POST['document_type'] ?? '');

            $allowedDocumentTypes = [
                'CV / Resume',
                'Academic Certificate',
                'National ID',
                'Professional Certificate',
                'Other'
            ];

            if (!in_array($documentType, $allowedDocumentTypes, true)) {

                $message = 'Please select a valid document type.';

            } elseif (
                !isset($_FILES['document']) ||
                !is_array($_FILES['document'])
            ) {

                $message = 'Please select a document to upload.';

            } else {

                $file = $_FILES['document'];

                if ($file['error'] !== UPLOAD_ERR_OK) {

                    $uploadErrors = [
                        UPLOAD_ERR_INI_SIZE => 'The file exceeds the server upload limit.',
                        UPLOAD_ERR_FORM_SIZE => 'The file exceeds the form upload limit.',
                        UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded.',
                        UPLOAD_ERR_NO_FILE => 'Please select a file.',
                        UPLOAD_ERR_NO_TMP_DIR => 'The server temporary folder is missing.',
                        UPLOAD_ERR_CANT_WRITE => 'The server could not save the file.',
                        UPLOAD_ERR_EXTENSION => 'A server extension stopped the upload.'
                    ];

                    $message = $uploadErrors[$file['error']]
                        ?? 'An unknown upload error occurred.';

                } elseif ($file['size'] <= 0 || $file['size'] > 5 * 1024 * 1024) {

                    $message = 'The document must be larger than 0 bytes and not exceed 5MB.';

                } else {

                    $originalName = basename($file['name']);
                    $extension = strtolower(
                        pathinfo($originalName, PATHINFO_EXTENSION)
                    );

                    $allowedExtensions = [
                        'pdf',
                        'docx',
                        'jpg',
                        'jpeg',
                        'png'
                    ];

                    $mimeTypes = [
                        'pdf' => ['application/pdf'],
                        'docx' => [
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                        ],
                        'jpg' => ['image/jpeg'],
                        'jpeg' => ['image/jpeg'],
                        'png' => ['image/png']
                    ];

                    if (
                        !in_array($extension, $allowedExtensions, true) ||
                        !is_uploaded_file($file['tmp_name'])
                    ) {

                        $message = 'Invalid document file. Upload PDF, DOCX, JPG or PNG.';

                    } else {

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mimeType = $finfo->file($file['tmp_name']);

                        if (!in_array($mimeType, $mimeTypes[$extension], true)) {

                            $message = 'The selected file does not match its file extension.';

                        } else {

                            $storedName = bin2hex(random_bytes(20))
                                . '.' . $extension;

                            $destination = $uploadDir . $storedName;

                            if (!move_uploaded_file($file['tmp_name'], $destination)) {

                                $message = 'Could not save the uploaded document. Check folder permissions.';

                            } else {

                                $approvalStatus = 'Pending';

                                $sql = "INSERT INTO documents
                                        (
                                            user_id,
                                            document_type,
                                            original_name,
                                            stored_name,
                                            mime_type,
                                            file_size,
                                            approval_status
                                        )
                                        VALUES (?, ?, ?, ?, ?, ?, ?)";

                                $stmt = mysqli_prepare($conn, $sql);

                                if (!$stmt) {

                                    @unlink($destination);

                                    $message = 'Database error: ' . mysqli_error($conn);

                                } else {

                                    mysqli_stmt_bind_param(
                                        $stmt,
                                        'issssis',
                                        $userId,
                                        $documentType,
                                        $originalName,
                                        $storedName,
                                        $mimeType,
                                        $file['size'],
                                        $approvalStatus
                                    );

                                    if (mysqli_stmt_execute($stmt)) {

                                        $message = 'Your document was uploaded successfully and is awaiting administrator approval.';

                                    } else {

                                        @unlink($destination);

                                        $message = 'Could not save document details: '
                                            . mysqli_stmt_error($stmt);
                                    }

                                    mysqli_stmt_close($stmt);
                                }
                            }
                        }
                    }
                }
            }
        }

        /* -------------------------------------------------
           B. DELETE DOCUMENT
           Jobseekers can delete only their own documents.
        ------------------------------------------------- */

        elseif (isset($_POST['delete_document']) && $role === 'jobseeker') {

            $documentId = (int) ($_POST['document_id'] ?? 0);

            if ($documentId <= 0) {

                $message = 'Invalid document selected.';

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT stored_name
                     FROM documents
                     WHERE id = ? AND user_id = ?
                     LIMIT 1"
                );

                if (!$stmt) {

                    $message = 'Database error: ' . mysqli_error($conn);

                } else {

                    mysqli_stmt_bind_param($stmt, 'ii', $documentId, $userId);
                    mysqli_stmt_execute($stmt);

                    $result = mysqli_stmt_get_result($stmt);
                    $document = $result ? mysqli_fetch_assoc($result) : null;

                    if ($result) {
                        mysqli_free_result($result);
                    }

                    mysqli_stmt_close($stmt);

                    if (!$document) {

                        $message = 'Document not found or you are not allowed to delete it.';

                    } else {

                        $storedName = $document['stored_name'];

                        if (!preg_match('/^[a-f0-9]{40}\.(pdf|docx|jpg|jpeg|png)$/i', $storedName)) {

                            $message = 'Invalid stored document filename.';

                        } else {

                            $filePath = $uploadDir . $storedName;

                            mysqli_begin_transaction($conn);

                            try {

                                $stmt1 = mysqli_prepare(
                                    $conn,
                                    "DELETE FROM document_messages
                                     WHERE document_id = ?"
                                );

                                if (!$stmt1) {
                                    throw new Exception(mysqli_error($conn));
                                }

                                mysqli_stmt_bind_param($stmt1, 'i', $documentId);

                                if (!mysqli_stmt_execute($stmt1)) {
                                    throw new Exception(mysqli_stmt_error($stmt1));
                                }

                                mysqli_stmt_close($stmt1);

                                $stmt2 = mysqli_prepare(
                                    $conn,
                                    "DELETE FROM documents
                                     WHERE id = ? AND user_id = ?"
                                );

                                if (!$stmt2) {
                                    throw new Exception(mysqli_error($conn));
                                }

                                mysqli_stmt_bind_param($stmt2, 'ii', $documentId, $userId);

                                if (
                                    !mysqli_stmt_execute($stmt2) ||
                                    mysqli_stmt_affected_rows($stmt2) !== 1
                                ) {
                                    throw new Exception('The document could not be deleted.');
                                }

                                mysqli_stmt_close($stmt2);

                                mysqli_commit($conn);

                                if (is_file($filePath) && !unlink($filePath)) {
                                    $message = 'Document record deleted, but the uploaded file could not be removed.';
                                } else {
                                    $message = 'Document deleted successfully.';
                                }

                            } catch (Throwable $e) {

                                mysqli_rollback($conn);

                                $message = 'Document deletion failed: ' . $e->getMessage();
                            }
                        }
                    }
                }
            }
        }

        /* -------------------------------------------------
           C. SEND DOCUMENT MESSAGE
        ------------------------------------------------- */

        elseif (isset($_POST['send_message'])) {

            $documentId = (int) ($_POST['document_id'] ?? 0);
            $messageText = trim($_POST['message'] ?? '');

            if (
                $documentId <= 0 ||
                $messageText === '' ||
                strlen($messageText) > 5000 ||
                !canAccessDocument($conn, $documentId, $userId, $role)
            ) {

                $message = 'Invalid message or you do not have access to this document.';

            } else {

                $sql = "INSERT INTO document_messages
                        (document_id, sender_id, sender_role, message)
                        VALUES (?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {

                    $message = 'Could not prepare the message: ' . mysqli_error($conn);

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        'iiss',
                        $documentId,
                        $userId,
                        $role,
                        $messageText
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $message = 'Your message has been sent.';
                    } else {
                        $message = 'Could not send message: ' . mysqli_stmt_error($stmt);
                    }

                    mysqli_stmt_close($stmt);
                }
            }
        }

        /* -------------------------------------------------
           D. ADMIN APPROVAL OR REJECTION
        ------------------------------------------------- */

        elseif (isset($_POST['review_document']) && $role === 'admin') {

            $documentId = (int) ($_POST['document_id'] ?? 0);
            $status = $_POST['approval_status'] ?? '';
            $feedback = trim($_POST['admin_feedback'] ?? '');

            if (
                $documentId <= 0 ||
                !in_array($status, ['Approved', 'Rejected'], true)
            ) {

                $message = 'Invalid approval decision.';

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE documents
                     SET approval_status = ?, admin_feedback = ?
                     WHERE id = ?"
                );

                if (!$stmt) {

                    $message = 'Could not prepare approval update: ' . mysqli_error($conn);

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ssi',
                        $status,
                        $feedback,
                        $documentId
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $message = 'Document approval decision saved.';
                    } else {
                        $message = 'Could not save approval decision: '
                            . mysqli_stmt_error($stmt);
                    }

                    mysqli_stmt_close($stmt);
                }
            }
        }

        else {

            $message = 'You are not authorised to perform this action.';
        }
    }
}

/* =========================================================
   6. RETRIEVE DOCUMENTS ACCORDING TO ACCOUNT ROLE
========================================================= */

if ($role === 'admin') {

    $sql = "SELECT d.*, u.fullname, u.email
            FROM documents d
            INNER JOIN users u ON d.user_id = u.id
            ORDER BY d.uploaded_at DESC";

    $stmt = mysqli_prepare($conn, $sql);

} elseif ($role === 'jobseeker') {

    $sql = "SELECT d.*, u.fullname, u.email
            FROM documents d
            INNER JOIN users u ON d.user_id = u.id
            WHERE d.user_id = ?
            ORDER BY d.uploaded_at DESC";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
    }

} else {

    $sql = "SELECT DISTINCT d.*, u.fullname, u.email
            FROM documents d
            INNER JOIN users u ON d.user_id = u.id
            INNER JOIN applications a ON a.jobseeker_id = d.user_id
            INNER JOIN jobs j ON j.id = a.job_id
            WHERE j.employer_id = ?
            ORDER BY d.uploaded_at DESC";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
    }
}

if (!$stmt) {
    http_response_code(500);
    exit('Could not prepare document list query: ' . htmlspecialchars(mysqli_error($conn)));
}

if (!mysqli_stmt_execute($stmt)) {
    http_response_code(500);
    exit('Could not retrieve documents: ' . htmlspecialchars(mysqli_stmt_error($stmt)));
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    http_response_code(500);
    exit('Could not read document list.');
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Document Management - MEGA 4C</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    padding: 20px;
    margin: 0;
}

.container {
    max-width: 1100px;
    width: 100%;
    margin: auto;
}

h1, h2, h3 {
    color: #173b70;
}

.card {
    background: white;
    padding: 25px;
    margin: 20px 0;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,.08);
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    margin: 8px 0 15px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

textarea {
    min-height: 80px;
    resize: vertical;
}

button, .action-link, .back {
    display: inline-block;
    padding: 12px 18px;
    background: #173b70;
    color: white;
    border: none;
    border-radius: 5px;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

button:hover, .action-link:hover, .back:hover {
    opacity: .85;
}

.action-link {
    background: #15803d;
    margin: 8px 0;
}

.delete-button {
    background: #dc2626;
}

.message {
    background: #e0f2fe;
    color: #075985;
    padding: 15px;
    border-radius: 5px;
    margin: 15px 0;
}

.chat {
    background: #f1f5f9;
    padding: 12px;
    margin: 10px 0;
    border-radius: 6px;
}

.small {
    color: #64748b;
    font-size: 13px;
}

.status {
    font-weight: bold;
}

hr {
    border: 0;
    border-top: 1px solid #e5e7eb;
    margin: 20px 0;
}

@media (max-width: 600px) {

    body {
        padding: 10px;
    }

    .card {
        padding: 16px;
    }

    button, .action-link, .back {
        width: 100%;
        text-align: center;
    }
}

</style>

</head>

<body>

<div class="container">

<h1>MEGA 4C Document Management</h1>

<p>
    Signed in as:
    <strong>
        <?php echo htmlspecialchars($role, ENT_QUOTES, 'UTF-8'); ?>
    </strong>
</p>

<?php if ($message !== ''): ?>

    <div class="message">
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </div>

<?php endif; ?>


<!-- =====================================================
     JOBSEEKER DOCUMENT UPLOAD FORM
===================================================== -->

<?php if ($role === 'jobseeker'): ?>

<div class="card">

    <h2>Upload Your Documents</h2>

    <p>
        Upload your CV, academic certificates and other
        documents for administrator approval.
    </p>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Document Type</label>

        <select name="document_type" required>

            <option value="">Select document type</option>

            <option value="CV / Resume">CV / Resume</option>

            <option value="Academic Certificate">Academic Certificate</option>

            <option value="National ID">National ID</option>

            <option value="Professional Certificate">Professional Certificate</option>

            <option value="Other">Other</option>

        </select>

        <label>Choose Document</label>

        <input
            type="file"
            name="document"
            accept=".pdf,.docx,.jpg,.jpeg,.png"
            required
        >

        <p class="small">
            Accepted formats: PDF, DOCX, JPG and PNG.
            Maximum file size: 5MB.
        </p>

        <button type="submit" name="upload_document">
            Upload Document
        </button>

    </form>

</div>

<?php endif; ?>


<!-- =====================================================
     DOCUMENT LIST HEADING
===================================================== -->

<h2>

<?php

if ($role === 'admin') {

    echo 'All Jobseeker Documents';

} elseif ($role === 'employer') {

    echo 'Documents from Your Applicants';

} else {

    echo 'My Uploaded Documents';

}

?>

</h2>


<!-- =====================================================
     DISPLAY DOCUMENTS
===================================================== -->

<?php if (mysqli_num_rows($result) > 0): ?>

    <?php while ($doc = mysqli_fetch_assoc($result)): ?>

        <div class="card">

            <h3>
                <?php
                echo htmlspecialchars(
                    $doc['document_type'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </h3>

            <p>
                <strong>Jobseeker:</strong>

                <?php
                echo htmlspecialchars(
                    $doc['fullname'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <p>
                <strong>Email:</strong>

                <?php
                echo htmlspecialchars(
                    $doc['email'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <p>
                <strong>File:</strong>

                <?php
                echo htmlspecialchars(
                    $doc['original_name'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <p>
                <strong>Uploaded:</strong>

                <?php
                echo htmlspecialchars(
                    $doc['uploaded_at'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <p>
                <strong>Status:</strong>

                <span class="status">

                    <?php
                    echo htmlspecialchars(
                        $doc['approval_status'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                </span>

            </p>


            <!-- ADMIN FEEDBACK -->

            <?php if (!empty($doc['admin_feedback'])): ?>

                <p>

                    <strong>Administrator Feedback:</strong>

                    <?php
                    echo nl2br(
                        htmlspecialchars(
                            $doc['admin_feedback'],
                            ENT_QUOTES,
                            'UTF-8'
                        )
                    );
                    ?>

                </p>

            <?php endif; ?>


            <!-- OPEN DOCUMENT BUTTON -->

            <?php if ($role === 'admin' || $role === 'employer'): ?>

                <a
                    class="action-link"
                    href="document_portal.php?open=<?php echo (int) $doc['id']; ?>"
                    target="_blank"
                    rel="noopener"
                >
                    Open Document
                </a>

            <?php endif; ?>


            <!-- JOBSEEKER DELETE DOCUMENT BUTTON -->

            <?php if ($role === 'jobseeker'): ?>

                <hr>

                <form
                    method="POST"
                    onsubmit="return confirm('Are you sure you want to permanently delete this document?');"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <input
                        type="hidden"
                        name="document_id"
                        value="<?php echo (int) $doc['id']; ?>"
                    >

                    <button
                        type="submit"
                        name="delete_document"
                        class="delete-button"
                    >
                        Delete Document
                    </button>

                </form>

            <?php endif; ?>


            <!-- ADMIN APPROVAL FORM -->

            <?php if ($role === 'admin'): ?>

                <hr>

                <h3>Review Jobseeker Document</h3>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <input
                        type="hidden"
                        name="document_id"
                        value="<?php echo (int) $doc['id']; ?>"
                    >

                    <label>Approval Decision</label>

                    <select name="approval_status" required>

                        <option value="Approved">
                            Approve Document
                        </option>

                        <option value="Rejected">
                            Reject Document
                        </option>

                    </select>

                    <label>Administrator Feedback</label>

                    <textarea
                        name="admin_feedback"
                        placeholder="Explain your decision..."
                    ></textarea>

                    <button
                        type="submit"
                        name="review_document"
                    >
                        Save Approval Decision
                    </button>

                </form>

            <?php endif; ?>


            <!-- =================================================
                 DOCUMENT COMMUNICATION
            ================================================== -->

            <hr>

            <h3>Document Communication</h3>

            <?php

            $docId = (int) $doc['id'];

            $msgStmt = mysqli_prepare(
                $conn,
                "SELECT m.*, u.fullname
                 FROM document_messages m
                 INNER JOIN users u ON m.sender_id = u.id
                 WHERE m.document_id = ?
                 ORDER BY m.created_at ASC"
            );

            $messages = false;

            if ($msgStmt) {

                mysqli_stmt_bind_param(
                    $msgStmt,
                    'i',
                    $docId
                );

                if (mysqli_stmt_execute($msgStmt)) {

                    $messages = mysqli_stmt_get_result($msgStmt);

                }
            }

            ?>


            <!-- DISPLAY EXISTING MESSAGES -->

            <?php if (!$msgStmt): ?>

                <p>Could not load document messages.</p>

            <?php elseif (!$messages): ?>

                <p>Could not retrieve document messages.</p>

            <?php elseif (mysqli_num_rows($messages) > 0): ?>

                <?php while ($chat = mysqli_fetch_assoc($messages)): ?>

                    <div class="chat">

                        <strong>

                            <?php
                            echo htmlspecialchars(
                                $chat['fullname'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>

                            (

                            <?php
                            echo htmlspecialchars(
                                $chat['sender_role'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>

                            )

                        </strong>

                        <p>

                            <?php
                            echo nl2br(
                                htmlspecialchars(
                                    $chat['message'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                )
                            );
                            ?>

                        </p>

                        <span class="small">

                            <?php
                            echo htmlspecialchars(
                                $chat['created_at'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>

                        </span>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p>No messages yet.</p>

            <?php endif; ?>


            <?php

            if ($messages instanceof mysqli_result) {
                mysqli_free_result($messages);
            }

            if ($msgStmt) {
                mysqli_stmt_close($msgStmt);
            }

            ?>


            <!-- SEND MESSAGE FORM -->

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
                >

                <input
                    type="hidden"
                    name="document_id"
                    value="<?php echo (int) $doc['id']; ?>"
                >

                <label>Send a Message</label>

                <textarea
                    name="message"
                    maxlength="5000"
                    placeholder="Write a message about this document..."
                    required
                ></textarea>

                <button type="submit" name="send_message">
                    Send Message
                </button>

            </form>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <div class="card">

        <h3>No Documents Found</h3>

        <p>
            Uploaded documents will appear here when available.
        </p>

    </div>

<?php endif; ?>


<!-- =====================================================
     BACK TO DASHBOARD
===================================================== -->

<a
    class="back"
    href="<?php
        echo $role === 'admin'
            ? 'admin_dashboard.php'
            : (
                $role === 'employer'
                    ? 'employer_dashboard.php'
                    : 'jobseeker_dashboard.php'
            );
    ?>"
>
    Back to Dashboard
</a>

</div>

</body>
</html>

<?php

/* =========================================================
   7. CLOSE DATABASE RESULTS
========================================================= */

mysqli_free_result($result);
mysqli_stmt_close($stmt);

?>
