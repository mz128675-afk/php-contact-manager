<?php
// ============================================================
// add.php — save a NEW contact
//
// Only accepts POST requests from the Add Contact form.
// Validates every field (see validateContact() in
// includes/config.php). If anything is wrong, the form is
// shown again with the errors highlighted and the typed
// values still in place. If everything is fine, the contact
// is inserted and the user is sent back to index.php.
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

// Validate everything. $clean holds the safe values to save.
[$errors, $clean] = validateContact($_POST);

if (count($errors) > 0) {
    setFormState('add', $errors, $_POST);
    redirect('index.php');
}

try {
    $stmt = getDb()->prepare(
        'INSERT INTO contacts (full_name, phone, email, `group`, favourite, notes)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $clean['full_name'],
        $clean['phone'],
        $clean['email'],
        $clean['group'],
        $clean['favourite'],
        $clean['notes'],
    ]);
    setFlash('success', 'Contact added successfully: ' . $clean['full_name'] . ' (' . $clean['phone'] . ').');
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
