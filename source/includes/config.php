<?php
// ============================================================
// config.php — database connection + shared helpers
// Plain PHP, no framework. Uses PDO with prepared statements,
// so user input can never break the SQL (SQL-injection safe).
//
// SECURITY NOTES:
// - Database credentials live ONLY here (XAMPP defaults for
//   local use). No other file has credentials.
// - Every form carries a CSRF token (one per session). The
//   add / edit / delete / favourite scripts reject requests
//   without it.
// - Errors sent to the browser are generic — the real database
//   error is written to the server log only (error_log).
// - All values printed into the HTML go through e(), which
//   escapes them (no stored XSS from a contact's name).
// ============================================================

// --- Database settings (XAMPP defaults) ---
// On XAMPP: host = localhost, database = contact_manager,
// username = root, password = empty.
define('DB_HOST', 'localhost');
define('DB_NAME', 'contact_manager');
define('DB_USER', 'root');
define('DB_PASS', '');

// --- The 4 valid groups (used for validation + the form) ---
function validGroups() {
    return ['Family', 'Friends', 'Work', 'Other'];
}

// Group badge colours (Bootstrap classes).
function groupBadgeClass($group) {
    switch ($group) {
        case 'Family':  return 'badge-family';
        case 'Friends': return 'badge-friends';
        case 'Work':    return 'badge-work';
        default:        return 'badge-other';
    }
}

// --- Start the session (flash messages + CSRF token) ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Connect to MySQL with PDO ---
function getDb() {
    static $pdo = null; // connect once, reuse the same connection
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors throw exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as arrays
        ]);
    }
    return $pdo;
}

// --- Escape a value before printing it into HTML ---
// Example: e($contact['full_name'])
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// --- Redirect to another page and stop ---
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// --- Flash message: shown once on the next page load ---
// Example: setFlash('success', 'Contact added successfully.');
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Returns the flash message (if any) and clears it, so it
// shows only once even if the page is refreshed.
function getFlash() {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// --- CSRF token: one random token per session ---
// Every form sends it as a hidden field; the action scripts
// check it with checkCsrfToken(). A form posted from another
// site will not have the token, so it is rejected.
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function checkCsrfToken($token) {
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// --- Remember a failed form (errors + what was typed) ---
// The action script saves it, then redirects back to index.php,
// which re-opens the same modal with the errors highlighted
// and the typed values still in the fields.
function setFormState($mode, $errors, $old, $id = null) {
    $_SESSION['form'] = [
        'mode'   => $mode,   // 'add' or 'edit'
        'errors' => $errors, // ['field' => 'message']
        'old'    => $old,    // ['field' => 'typed value']
        'id'     => $id,
    ];
}

// Returns the saved form state (if any) and clears it.
function getFormState() {
    if (empty($_SESSION['form'])) {
        return null;
    }
    $form = $_SESSION['form'];
    unset($_SESSION['form']);
    return $form;
}

// ============================================================
// Validation helpers (used by add.php and edit.php)
// ============================================================

// --- Pakistani mobile check: 11 digits starting with 03 ---
// Accepts "0301-2345678" or "03012345678" (dash ignored).
function isValidPhone($phone) {
    $digits = preg_replace('/\D/', '', (string) $phone);
    return preg_match('/^03\d{9}$/', $digits) === 1;
}

// --- Validate all contact fields. Returns [errors, clean]. ---
// $excludeId: when editing, the contact's own id is excluded
// from the "already exists" checks (so keeping your own phone
// or email is not flagged as a duplicate).
function validateContact($data, $excludeId = null) {
    $errors = [];

    $fullName  = trim($data['full_name'] ?? '');
    $phone     = trim($data['phone'] ?? '');
    $email     = trim($data['email'] ?? '');
    $group     = trim($data['group'] ?? '');
    $favourite = !empty($data['favourite']) ? 1 : 0;
    $notes     = trim($data['notes'] ?? '');

    if ($fullName === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (mb_strlen($fullName) < 3) {
        $errors['full_name'] = 'Full name must be at least 3 characters.';
    } elseif (mb_strlen($fullName) > 100) {
        $errors['full_name'] = 'Full name must be 100 characters or less.';
    }

    if ($phone === '') {
        $errors['phone'] = 'Phone is required.';
    } elseif (!isValidPhone($phone)) {
        $errors['phone'] = 'Phone must be a Pakistani mobile: 03XX-XXXXXXX (11 digits starting with 03).';
    }

    // Email is optional — but if it is typed, it must be valid.
    if ($email !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (mb_strlen($email) > 150) {
            $errors['email'] = 'Email must be 150 characters or less.';
        }
    }

    if ($group === '') {
        $errors['group'] = 'Please select a group.';
    } elseif (!in_array($group, validGroups(), true)) {
        $errors['group'] = 'Invalid group. Choose Family, Friends, Work or Other.';
    }

    if (mb_strlen($notes) > 500) {
        $errors['notes'] = 'Notes must be 500 characters or less.';
    }

    // --- "Already exists" checks (only if the format is valid) ---
    // These run against the database, so they need a connection.
    if (empty($errors['phone']) || empty($errors['email'])) {
        try {
            $db = getDb();
            if (empty($errors['phone'])) {
                $digits = preg_replace('/\D/', '', $phone);
                $storedPhone = substr($digits, 0, 4) . '-' . substr($digits, 4);
                $sql = 'SELECT id FROM contacts WHERE phone = ?';
                $params = [$storedPhone];
                if ($excludeId !== null) {
                    $sql .= ' AND id <> ?';
                    $params[] = $excludeId;
                }
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                if ($stmt->fetch()) {
                    $errors['phone'] = 'A contact with this phone number already exists.';
                }
            }
            if (empty($errors['email']) && $email !== '') {
                $sql = 'SELECT id FROM contacts WHERE email = ?';
                $params = [$email];
                if ($excludeId !== null) {
                    $sql .= ' AND id <> ?';
                    $params[] = $excludeId;
                }
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                if ($stmt->fetch()) {
                    $errors['email'] = 'A contact with this email already exists.';
                }
            }
        } catch (PDOException $e) {
            error_log('Contact Manager validation DB error: ' . $e->getMessage());
            $errors['general'] = 'Something went wrong. Please try again later.';
        }
    }

    // Clean values, ready to save (phone stored with its dash).
    $digits = preg_replace('/\D/', '', $phone);
    $clean = [
        'full_name' => $fullName,
        'phone'     => $digits === '' ? '' : substr($digits, 0, 4) . '-' . substr($digits, 4),
        'email'     => $email === '' ? null : $email,
        'group'     => $group,
        'favourite' => $favourite,
        'notes'     => $notes === '' ? null : $notes,
    ];

    return [$errors, $clean];
}

// --- Log the real error, show the user something generic ---
function dbError(PDOException $e) {
    error_log('Contact Manager database error: ' . $e->getMessage());
    setFlash('danger', 'Something went wrong. Please try again later.');
    redirect('index.php');
}
