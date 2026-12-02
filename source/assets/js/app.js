// ============================================================
// app.js — Contact Manager (plain JavaScript, no libraries)
//
// 1. One modal serves both Add and Edit. The button that opens
//    it carries data-mode="add" or "edit"; for edit, the
//    contact's values travel on data-* attributes.
// 2. The delete modal is filled with the contact's id + name.
// 3. If a save failed server-side validation, PHP sets
//    window.FORM_STATE and this script re-opens the same modal
//    (the errors are already printed into it by index.php).
// 4. Phone input is auto-formatted as 0301-2345678 while typing.
// ============================================================

(function () {
  'use strict';

  var contactModal = document.getElementById('contactModal');
  var contactForm = document.getElementById('contactForm');
  var modalTitle = document.getElementById('contactModalLabel');
  var submitBtn = document.getElementById('contactSubmitBtn');
  var deleteModal = document.getElementById('deleteModal');
  var phoneInput = document.getElementById('fieldPhone');

  // Field ids, in the same order as the data-* attributes.
  var FIELDS = [
    ['fieldId', 'id'],
    ['fieldFullName', 'fullName'],
    ['fieldPhone', 'phone'],
    ['fieldEmail', 'email'],
    ['fieldGroup', 'group'],
    ['fieldNotes', 'notes']
  ];

  // --- Open the modal for ADD: empty form, posts to add.php ---
  // Note: reset() alone is not enough — after a failed save the
  // HTML default values are the typed values, so clear each
  // field by hand to get a truly empty form.
  function setupAddMode() {
    contactForm.action = 'add.php';
    modalTitle.textContent = 'Add Contact';
    submitBtn.textContent = 'Add Contact';
    contactForm.reset();
    FIELDS.forEach(function (pair) {
      var input = document.getElementById(pair[0]);
      if (input) {
        input.value = '';
      }
    });
    document.getElementById('fieldFavourite').checked = false;
    clearValidation();
  }

  // --- Open the modal for EDIT: fill from the button, posts to edit.php ---
  function setupEditMode(button) {
    contactForm.action = 'edit.php';
    modalTitle.textContent = 'Edit Contact';
    submitBtn.textContent = 'Save Changes';
    clearValidation();
    FIELDS.forEach(function (pair) {
      var input = document.getElementById(pair[0]);
      var value = button.getAttribute('data-' + pair[1].replace(/[A-Z]/g, function (c) {
        return '-' + c.toLowerCase();
      }));
      if (input && value !== null) {
        input.value = value;
      }
    });
    document.getElementById('fieldFavourite').checked =
      button.getAttribute('data-favourite') === '1';
  }

  // Remove red borders / error text (the server prints fresh
  // ones when a save fails, so this only clears stale state).
  function clearValidation() {
    contactForm.querySelectorAll('.is-invalid').forEach(function (el) {
      el.classList.remove('is-invalid');
    });
    contactForm.querySelectorAll('.invalid-feedback').forEach(function (el) {
      el.remove();
    });
  }

  // --- Add / Edit modal: configure it from the clicked button ---
  if (contactModal) {
    contactModal.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      if (!button) {
        return; // opened by script (failed validation) — keep server values
      }
      if (button.getAttribute('data-mode') === 'edit') {
        setupEditMode(button);
      } else {
        setupAddMode();
      }
    });

    // After a failed save, the next open must be a clean Add form.
    contactModal.addEventListener('hidden.bs.modal', function () {
      if (window.FORM_STATE) {
        window.FORM_STATE = null;
        setupAddMode();
      }
    });
  }

  // --- Delete modal: fill in which contact is being deleted ---
  if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      if (!button) {
        return;
      }
      document.getElementById('deleteId').value = button.getAttribute('data-id') || '';
      document.getElementById('deleteName').textContent = button.getAttribute('data-full-name') || '';
    });
  }

  // --- Phone auto-format: 03012345678 -> 0301-2345678 ---
  if (phoneInput) {
    phoneInput.addEventListener('input', function () {
      var digits = phoneInput.value.replace(/\D/g, '').slice(0, 11);
      if (digits.length > 4) {
        phoneInput.value = digits.slice(0, 4) + '-' + digits.slice(4);
      } else {
        phoneInput.value = digits;
      }
    });
  }

  // --- Re-open the modal when a save failed validation ---
  if (window.FORM_STATE && window.bootstrap && contactModal) {
    var modal = new window.bootstrap.Modal(contactModal);
    modal.show();
  }
})();
