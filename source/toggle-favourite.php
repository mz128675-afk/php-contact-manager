<?php
// ============================================================
// toggle-favourite.php — flip a contact's star on / off
//
// Only accepts POST requests (with a CSRF token). The star
// button on each contact card posts here, this script flips
// the favourite flag (1 -> 0, or 0 -> 1) and sends the user
// back to index.php — keeping the same search / filters, so
// the page looks exactly as it did before the click.
// ============================================================
require __DIR__ . '/includes/config.php';

// Only the star button may call this page — not a direct visit.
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

// Keep the user's search / filters after the redirect.
$return = trim($_POST['return_to'] ?? 'index.php');
if ($return === '' || $return[0] !== 'i' || strpos($return, 'index.php') !== 0) {
    $return = 'index.php'; // never redirect anywhere else
}

try {
    $stmt = getDb()->prepare(
        'UPDATE contacts SET favourite = 1 - favourite WHERE id = ?'
    );
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        setFlash('danger', 'Contact not found.');
    }
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect($return);
