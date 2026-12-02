<?php
// ============================================================
// index.php — Contact Manager: list, search, filter + stats
//
// This page reads the contacts from MySQL and prints them as
// cards. Adding, editing and deleting happen through the
// forms in the modals below (add.php, edit.php, delete.php);
// the star button posts to toggle-favourite.php.
//
// Filters come from the address bar (?q=..., ?group=Family,
// ?fav=1, ?sort=name) so a search can be bookmarked or shared.
// ============================================================
require __DIR__ . '/includes/config.php';

// ---------- Read the filters (GET) ----------
$search     = trim($_GET['q'] ?? '');
$group      = trim($_GET['group'] ?? '');
$favOnly    = !empty($_GET['fav']);
$sort       = trim($_GET['sort'] ?? 'name');

// Ignore a group / sort that is not a real value.
if ($group !== '' && !in_array($group, validGroups(), true)) {
    $group = '';
}
if (!in_array($sort, ['name', 'newest', 'favourites'], true)) {
    $sort = 'name';
}

// ---------- Stats (always about ALL contacts) ----------
try {
    $db = getDb();
    $totalContacts = (int) $db->query('SELECT COUNT(*) FROM contacts')->fetchColumn();
    $favCount      = (int) $db->query('SELECT COUNT(*) FROM contacts WHERE favourite = 1')->fetchColumn();
    $groupCount    = (int) $db->query('SELECT COUNT(DISTINCT `group`) FROM contacts')->fetchColumn();
    $latestContact = $db->query(
        'SELECT full_name, created_at FROM contacts ORDER BY created_at DESC, id DESC LIMIT 1'
    )->fetch();
} catch (PDOException $e) {
    error_log('Contact Manager stats DB error: ' . $e->getMessage());
    // The page still loads — the list below shows the same
    // friendly message instead of crashing.
    $totalContacts = 0;
    $favCount      = 0;
    $groupCount    = 0;
    $latestContact = false;
    $dbError       = true;
}

// ---------- Contact list (with filters) ----------
// LIKE wildcards in the search box are escaped, so typing
// "%" searches for a real "%" instead of matching everything.
$contacts = [];
if (empty($dbError)) {
    $sql    = 'SELECT id, full_name, phone, email, `group`, favourite, notes, created_at
               FROM contacts WHERE 1 = 1';
    $params = [];

    if ($search !== '') {
        $safe = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $sql .= ' AND (full_name LIKE ? OR phone LIKE ? OR email LIKE ?)';
        $params[] = '%' . $safe . '%';
        $params[] = '%' . $safe . '%';
        $params[] = '%' . $safe . '%';
    }
    if ($group !== '') {
        $sql .= ' AND `group` = ?';
        $params[] = $group;
    }
    if ($favOnly) {
        $sql .= ' AND favourite = 1';
    }

    // Sort: name A–Z (favourites first inside it), newest first,
    // or favourites first, then name A–Z.
    if ($sort === 'newest') {
        $sql .= ' ORDER BY created_at DESC, id DESC';
    } elseif ($sort === 'favourites') {
        $sql .= ' ORDER BY favourite DESC, full_name ASC';
    } else {
        $sql .= ' ORDER BY full_name ASC';
    }

    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $contacts = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Contact Manager list DB error: ' . $e->getMessage());
        $dbError = true;
    }
}

// ---------- Flash message + failed-form state ----------
$flash = getFlash();
$form  = getFormState(); // ['mode' => 'add'|'edit', 'errors' => [...], 'old' => [...], 'id' => ...]
$hasFilters = ($search !== '' || $group !== '' || $favOnly || $sort !== 'name');

// The address to go back to after a star toggle, so the
// search and filters are kept exactly as they were.
$currentQuery = $_SERVER['QUERY_STRING'] ?? '';
$returnTo = 'index.php' . ($currentQuery !== '' ? '?' . $currentQuery : '');

// First letters of the first two words, for the avatar circle.
function initials($name) {
    $words = preg_split('/\s+/', trim($name));
    $first = mb_substr($words[0], 0, 1, 'UTF-8');
    $second = isset($words[1]) ? mb_substr($words[1], 0, 1, 'UTF-8') : '';
    return mb_strtoupper($first . $second, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Manager — Save, search &amp; organise your contacts</title>
<meta name="description" content="Contact Manager app: save, search, edit and delete contacts, with groups and favourites. Built with HTML, CSS, Bootstrap, PHP and MySQL.">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- ================= Top bar ================= -->
<nav class="navbar navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="index.php">
      <span class="brand-mark">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      </span>
      Contact Manager
    </a>
    <span class="navbar-text d-none d-sm-block">PHP &middot; MySQL &middot; Project #15</span>
  </div>
</nav>

<!-- ================= Hero ================= -->
<header class="hero">
  <div class="container d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
      <h1 class="hero-title">My Contacts</h1>
      <p class="hero-sub">Save, search and organise your contacts — all stored in a MySQL database.</p>
    </div>
    <button type="button" class="btn btn-light btn-add" data-bs-toggle="modal" data-bs-target="#contactModal" data-mode="add">
      <span class="plus">+</span> Add Contact
    </button>
  </div>
</header>

<main class="container pb-5">

  <!-- Flash message (after an add / edit / delete) -->
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show mt-4" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <!-- ================= Stats ================= -->
  <section class="row g-3 stats-row" aria-label="Overview">
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Total Contacts</div>
        <div class="stat-value"><?= $totalContacts ?></div>
        <div class="stat-note">in the address book</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Favourites</div>
        <div class="stat-value"><?= $favCount ?></div>
        <div class="stat-note">starred contacts</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Groups Used</div>
        <div class="stat-value"><?= $groupCount ?></div>
        <div class="stat-note">Family &middot; Friends &middot; Work &middot; Other</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Latest Contact</div>
        <div class="stat-value stat-value-sm"><?= $latestContact ? e($latestContact['full_name']) : '&mdash;' ?></div>
        <div class="stat-note"><?= $latestContact ? 'added ' . date('d M Y', strtotime($latestContact['created_at'])) : 'no contacts yet' ?></div>
      </div>
    </div>
  </section>

  <!-- ================= Contacts card ================= -->
  <section class="card records-card">
    <div class="card-body">

      <!-- Search + filters -->
      <form method="get" action="index.php" class="row g-2 align-items-end toolbar">
        <div class="col-12 col-md-4">
          <label for="q" class="form-label">Search</label>
          <input type="search" class="form-control" id="q" name="q" placeholder="Search by name, phone or email&hellip;"
                 value="<?= e($search) ?>">
        </div>
        <div class="col-6 col-md-2">
          <label for="group" class="form-label">Group</label>
          <select class="form-select" id="group" name="group">
            <option value="">All groups</option>
            <?php foreach (validGroups() as $g): ?>
              <option value="<?= $g ?>" <?= $group === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label for="sort" class="form-label">Sort by</label>
          <select class="form-select" id="sort" name="sort">
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A–Z</option>
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
            <option value="favourites" <?= $sort === 'favourites' ? 'selected' : '' ?>>Favourites first</option>
          </select>
        </div>
        <div class="col-12 col-md-3 d-flex align-items-end gap-2">
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="fav" name="fav" value="1" <?= $favOnly ? 'checked' : '' ?>>
            <label class="form-check-label" for="fav">&#9733; Favourites only</label>
          </div>
          <button type="submit" class="btn btn-primary flex-fill">Search</button>
          <?php if ($hasFilters): ?>
            <a href="index.php" class="btn btn-outline-secondary">Clear</a>
          <?php endif; ?>
        </div>
      </form>

      <!-- Contact cards -->
      <?php if (!empty($dbError)): ?>
        <div class="empty-state">
          <p class="empty-title">Could not connect to the database</p>
          <p class="empty-text">Check that MySQL is running and that <code>database/schema.sql</code> has been imported, then refresh the page.</p>
        </div>
      <?php elseif (count($contacts) === 0): ?>
        <div class="empty-state">
          <p class="empty-title">No contacts found</p>
          <?php if ($hasFilters): ?>
            <p class="empty-text">Nothing matches your search. <a href="index.php">Clear the filters</a> to see all contacts.</p>
          <?php else: ?>
            <p class="empty-text">Your address book is empty. Click <strong>Add Contact</strong> to save the first one.</p>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($contacts as $contact): ?>
            <div class="col-12 col-md-6 col-lg-4">
              <article class="contact-card h-100">
                <div class="d-flex align-items-start gap-2">
                  <span class="avatar"><?= e(initials($contact['full_name'])) ?></span>
                  <div class="flex-grow-1 min-w-0">
                    <h2 class="contact-name"><?= e($contact['full_name']) ?></h2>
                    <span class="badge <?= groupBadgeClass($contact['group']) ?>"><?= e($contact['group']) ?></span>
                  </div>
                  <form method="post" action="toggle-favourite.php" class="star-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $contact['id'] ?>">
                    <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                    <button type="submit" class="btn-star <?= $contact['favourite'] ? 'is-fav' : '' ?>"
                            title="<?= $contact['favourite'] ? 'Remove from favourites' : 'Mark as favourite' ?>"
                            aria-label="<?= $contact['favourite'] ? 'Remove from favourites' : 'Mark as favourite' ?>">&#9733;</button>
                  </form>
                </div>

                <ul class="contact-details">
                  <li>
                    <span class="detail-icon">&#9742;</span>
                    <a href="tel:<?= e(str_replace('-', '', $contact['phone'])) ?>"><?= e($contact['phone']) ?></a>
                  </li>
                  <li>
                    <span class="detail-icon">&#9993;</span>
                    <?php if ($contact['email']): ?>
                      <a href="mailto:<?= e($contact['email']) ?>"><?= e($contact['email']) ?></a>
                    <?php else: ?>
                      <span class="text-muted">No email saved</span>
                    <?php endif; ?>
                  </li>
                  <?php if ($contact['notes']): ?>
                    <li class="contact-notes">
                      <span class="detail-icon">&#9998;</span>
                      <span><?= e($contact['notes']) ?></span>
                    </li>
                  <?php endif; ?>
                </ul>

                <div class="contact-actions">
                  <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
                          data-bs-toggle="modal" data-bs-target="#contactModal" data-mode="edit"
                          data-id="<?= (int) $contact['id'] ?>"
                          data-full-name="<?= e($contact['full_name']) ?>"
                          data-phone="<?= e($contact['phone']) ?>"
                          data-email="<?= e($contact['email'] ?? '') ?>"
                          data-group="<?= e($contact['group']) ?>"
                          data-favourite="<?= (int) $contact['favourite'] ?>"
                          data-notes="<?= e($contact['notes'] ?? '') ?>">Edit</button>
                  <button type="button" class="btn btn-sm btn-outline-danger btn-delete"
                          data-bs-toggle="modal" data-bs-target="#deleteModal"
                          data-id="<?= (int) $contact['id'] ?>"
                          data-full-name="<?= e($contact['full_name']) ?>">Delete</button>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <p class="records-count">
        Showing <?= count($contacts) ?> of <?= $totalContacts ?> contact<?= $totalContacts === 1 ? '' : 's' ?>
        <?php if ($hasFilters): ?>matching your search<?php endif; ?>
      </p>

    </div>
  </section>

  <footer class="page-footer">
    Built with HTML &middot; CSS &middot; Bootstrap &middot; PHP &middot; MySQL &mdash; Project #15 in the GitHub portfolio.
    Contacts are stored in the <code>contact_manager</code> database.
  </footer>
</main>

<!-- ================= Add / Edit modal ================= -->
<?php
// If a save failed validation, the modal re-opens with the
// errors highlighted and the typed values still in place.
$formMode   = $form['mode'] ?? 'add';
$formErrors = $form['errors'] ?? [];
$formOld    = $form['old'] ?? [];
$formId     = $form['id'] ?? null;
$isEditForm = ($formMode === 'edit');
?>
<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="contactForm" method="post" action="<?= $isEditForm ? 'edit.php' : 'add.php' ?>" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="contactModalLabel"><?= $isEditForm ? 'Edit Contact' : 'Add Contact' ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?php if (!empty($formErrors['general'])): ?>
            <div class="alert alert-danger"><?= e($formErrors['general']) ?></div>
          <?php endif; ?>

          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="id" id="fieldId" value="<?= $formId !== null ? (int) $formId : '' ?>">

          <div class="mb-3">
            <label for="fieldFullName" class="form-label">Full Name *</label>
            <input type="text" class="form-control <?= isset($formErrors['full_name']) ? 'is-invalid' : '' ?>"
                   id="fieldFullName" name="full_name" placeholder="e.g. Ahmed Raza" maxlength="100"
                   value="<?= e($formOld['full_name'] ?? '') ?>" required>
            <?php if (isset($formErrors['full_name'])): ?><div class="invalid-feedback"><?= e($formErrors['full_name']) ?></div><?php endif; ?>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="fieldPhone" class="form-label">Phone *</label>
              <input type="tel" class="form-control <?= isset($formErrors['phone']) ? 'is-invalid' : '' ?>"
                     id="fieldPhone" name="phone" placeholder="e.g. 0301-2345678" maxlength="20"
                     value="<?= e($formOld['phone'] ?? '') ?>" required>
              <?php if (isset($formErrors['phone'])): ?><div class="invalid-feedback"><?= e($formErrors['phone']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6 mb-3">
              <label for="fieldGroup" class="form-label">Group *</label>
              <select class="form-select <?= isset($formErrors['group']) ? 'is-invalid' : '' ?>"
                      id="fieldGroup" name="group" required>
                <option value="">Select group</option>
                <?php foreach (validGroups() as $g): ?>
                  <option value="<?= $g ?>" <?= ($formOld['group'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($formErrors['group'])): ?><div class="invalid-feedback"><?= e($formErrors['group']) ?></div><?php endif; ?>
            </div>
          </div>

          <div class="mb-3">
            <label for="fieldEmail" class="form-label">Email <span class="text-muted">(optional)</span></label>
            <input type="email" class="form-control <?= isset($formErrors['email']) ? 'is-invalid' : '' ?>"
                   id="fieldEmail" name="email" placeholder="e.g. ahmed.raza@gmail.com" maxlength="150"
                   value="<?= e($formOld['email'] ?? '') ?>">
            <?php if (isset($formErrors['email'])): ?><div class="invalid-feedback"><?= e($formErrors['email']) ?></div><?php endif; ?>
          </div>

          <div class="mb-3">
            <label for="fieldNotes" class="form-label">Notes <span class="text-muted">(optional)</span></label>
            <textarea class="form-control <?= isset($formErrors['notes']) ? 'is-invalid' : '' ?>"
                      id="fieldNotes" name="notes" rows="2" maxlength="500"
                      placeholder="e.g. University friend — call on weekends."><?= e($formOld['notes'] ?? '') ?></textarea>
            <?php if (isset($formErrors['notes'])): ?><div class="invalid-feedback"><?= e($formErrors['notes']) ?></div><?php endif; ?>
          </div>

          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="fieldFavourite" name="favourite" value="1"
                   <?= !empty($formOld['favourite']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="fieldFavourite">Mark as favourite &#9733;</label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="contactSubmitBtn"><?= $isEditForm ? 'Save Changes' : 'Add Contact' ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= Delete confirm modal ================= -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <form method="post" action="delete.php">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteModalLabel">Delete contact?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="id" id="deleteId" value="">
          <p class="mb-0">This will permanently delete <strong id="deleteName"></strong> from your contacts. This cannot be undone.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if ($form): ?>
  <!-- A save failed validation: re-open the same modal on load. -->
  <script>window.FORM_STATE = <?= json_encode(['mode' => $formMode, 'id' => $formId]) ?>;</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
