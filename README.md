# Contact Manager

A contact manager app — save, search, edit and delete contacts, with groups and favourites, all stored in a MySQL database. Project #15 in Mirza Zubair's GitHub portfolio.

## What it does

- **Add a contact** — name, phone, email (optional), group (Family / Friends / Work / Other), favourite star and notes, in a popup form
- **Edit a contact** — the same form opens filled in with the contact's current details
- **Delete a contact** — with a "are you sure?" confirmation first
- **Favourite star** — tap the star on any contact card to mark or unmark it as a favourite; your search and filters stay exactly as they were
- **Search & filter** — search by name, phone or email, plus group filter, favourites-only checkbox and sorting (Name A–Z / Newest first / Favourites first); search can be bookmarked (it lives in the address bar, e.g. `index.php?q=fatima&group=Friends`)
- **Overview stats** — total contacts, favourites, groups used and the latest contact
- **Validation** — every field is checked on the server (name required, Pakistani phone `03XX-XXXXXXX`, valid email if given, valid group, notes max 500 characters, no duplicate phone or email). A failed save re-opens the form with the errors highlighted and the typed values still in place.

## Tech used

- **HTML + CSS + Bootstrap 5** (frontend, no JavaScript framework)
- **PHP** (plain PHP, no framework) — server-rendered pages + form handling
- **MySQL** (database) — one `contacts` table
- **PDO with prepared statements** — every SQL query uses `?` placeholders (SQL-injection safe)

## Project layout

```
15-php-contact-manager/
├── index.php            — the whole app page (stats, search, contact cards, modals)
├── add.php              — saves a new contact (POST only)
├── edit.php             — saves changes to a contact (POST only)
├── delete.php           — deletes one contact (POST only)
├── toggle-favourite.php — flips a contact's star on / off (POST only)
├── includes/
│   └── config.php       — DB connection, validation, CSRF token, flash messages
├── assets/
│   ├── css/style.css    — deep teal + emerald theme on top of Bootstrap
│   └── js/app.js        — modal handling + phone auto-format (0301-2345678)
├── database/
│   └── schema.sql       — creates the database, table + 8 sample contacts
├── demo/
│   └── index.html       — static demo for GitHub Pages (same design, same
│                          8 sample contacts; records saved in the browser
│                          instead of MySQL, so it works without a server)
└── README.md
```

## How to run (XAMPP on Windows)

1. **Database** — open phpMyAdmin (http://localhost/phpmyadmin), click **Import**, choose `database/schema.sql`, click **Go**. This creates the `contact_manager` database with 8 sample contacts.
2. **Files** — copy this whole folder to `C:\xampp\htdocs\contact-manager` so the app lives at `http://localhost/contact-manager`.
3. **Open it** — start Apache + MySQL in the XAMPP Control Panel, then open http://localhost/contact-manager in your browser.

> **Note:** the code uses `mb_strlen`, so the PHP **mbstring** extension must be enabled. It is enabled by default in XAMPP. On Linux, install it with `sudo apt install php-mbstring`.

## How it works (the CRUD flow)

- **Create** — the Add Contact form posts to `add.php`, which validates the data, inserts the row with a prepared statement, and redirects back to `index.php` with a "Contact added successfully" message.
- **Read** — `index.php` reads the filters from the address bar, builds one `SELECT` with placeholders, and prints the matching contacts as cards.
- **Update** — the Edit button fills the same form with the contact's data; it posts to `edit.php`, which validates and runs an `UPDATE ... WHERE id = ?`.
- **Delete** — the Delete button asks for confirmation, then posts to `delete.php`, which runs a `DELETE ... WHERE id = ?`.
- **Favourite** — the star button posts to `toggle-favourite.php`, which runs `UPDATE contacts SET favourite = 1 - favourite WHERE id = ?` and sends you back to the same filtered page.

Every save is a normal form post (no JavaScript fetch) — the page reloads and shows a message at the top. A failed validation never loses what was typed: the errors and values are kept in the session, and the form re-opens with them.

## Sample data

8 contacts across all 4 groups, with Pakistani phone numbers (`03XX-XXXXXXX`):

| Name | Phone | Group | Favourite |
|---|---|---|---|
| Ahmed Raza | 0301-2345678 | Family | ★ |
| Fatima Noor | 0321-7654321 | Friends | ★ |
| Bilal Ahmed | 0333-1122334 | Work | |
| Ayesha Khan | 0345-5566778 | Friends | |
| Usman Ali | 0300-9988776 | Family | |
| Zainab Tariq | 0312-4455667 | Work | ★ |
| Hassan Malik | 0322-3344556 | Friends | |
| Maryam Siddiqui | 0331-7788990 | Other | |

## Security

What is protected:

- **Prepared statements everywhere** — every SQL query uses `?` placeholders with PDO, so user input can never break the SQL (no SQL injection). The search box also escapes LIKE wildcards (`%` and `_`), so they are searched as plain characters.
- **Input validation on every save** — the PHP code checks every field (name required, 3–100 characters, Pakistani phone `03XX-XXXXXXX`, valid email if given, group must be one of Family / Friends / Work / Other, notes max 500 characters) and rejects bad input with field-specific errors. The browser checks the same rules first for instant feedback, but the server never trusts the browser alone.
- **No duplicate contacts** — phone and email are `UNIQUE` in the database, and the code checks for duplicates before saving, with a friendly message ("A contact with this phone number already exists.").
- **CSRF tokens** — every form carries a random token from the session; add/edit/delete/favourite reject requests without it, so a form posted from another site cannot change records.
- **Output safety** — every value printed into the page goes through `htmlspecialchars()` (`e()` in `config.php`), so a contact's name can never inject HTML or JavaScript.
- **No leaked internals** — database errors are written to the server log only; the user sees a generic "Something went wrong" message, never raw errors.
- **Safe redirect** — after toggling a favourite, the app only redirects back to `index.php` (with the same filters); it never follows a redirect target sent by the browser.
- **Credentials** — database credentials live only in `includes/config.php` (XAMPP defaults for local use). No real production credentials anywhere in the project.

Intentionally simple (demo / student project, local use only):

- No login system — anyone who can open the page can change contacts. Fine for local use on XAMPP, not for a public server.
- No pagination — fine for a personal address book; a big list would need pages.
- The GitHub Pages demo (`demo/index.html`) is a static copy — it saves contacts in the browser's localStorage instead of MySQL, so it works without a server.

## Design

Clean address-book look: deep teal `#0B3B36` top bar, emerald `#059669` accents, slate `#F1F5F9` page background, white contact cards with soft shadows and a hover lift, Inter font, avatar circles with initials, colour-coded group badges (Family pink, Friends blue, Work amber, Other grey) and a gold `#F59E0B` favourite star.
