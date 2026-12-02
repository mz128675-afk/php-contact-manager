<?php
// ============================================================
// edit.php — save CHANGES to an existing contact
//
// Only accepts POST requests from the Edit Contact form.
// Works like add.php, except it also needs the contact's id
// and it runs an UPDATE instead of an INSERT. When editing,
// the contact's own phone / email are not flagged as
// duplicates (see validateContact($data, $excludeId)).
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

// Validate everything (excluding this contact's own row
// from the duplicate phone / email checks).
[$errors, $clean] = validateContact($_POST, $id);

if (count($errors) > 0) {
    setFormState('edit', $errors, $_POST, $id);
    redirect('index.php');
}

try {
    $stmt = getDb()->prepare(
        'UPDATE contacts
            SET full_name = ?, phone = ?, email = ?, `group` = ?, favourite = ?, notes = ?
          WHERE id = ?'
    );
    $stmt->execute([
        $clean['full_name'],
        $clean['phone'],
        $clean['email'],
        $clean['group'],
        $clean['favourite'],
        $clean['notes'],
        $id,
    ]);
    if ($stmt->rowCount() === 0) {
        // No row with that id (e.g. it was deleted meanwhile).
        setFlash('danger', 'Contact not found.');
    } else {
        setFlash('success', 'Contact updated successfully: ' . $clean['full_name'] . '.');
    }
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
