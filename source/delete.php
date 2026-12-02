<?php
// ============================================================
// delete.php — delete ONE contact
//
// Only accepts POST requests from the delete-confirmation
// form (with a CSRF token). Deletes the row and sends the
// user back to index.php with a message.
// ============================================================
require __DIR__ . '/includes/config.php';

// Only the form may call this page — not a direct visit.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// CSRF check: the form must carry this session's token.
if (!checkCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Your session expired. Please try again.');
    redirect('index.php');
}

// The id must be a real number — anything else is rejected.
$id = $_POST['id'] ?? '';
if (!ctype_digit((string) $id)) {
    setFlash('danger', 'Contact not found.');
    redirect('index.php');
}
$id = (int) $id;

try {
    $stmt = getDb()->prepare('DELETE FROM contacts WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        setFlash('danger', 'Contact not found.');
    } else {
        setFlash('success', 'Contact deleted successfully.');
    }
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
