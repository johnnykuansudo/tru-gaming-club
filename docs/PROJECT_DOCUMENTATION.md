# TRU Gaming Club Management Portal — Project Documentation

COMP 3540 Advanced Web Design and Programming · Final Project

Student: ____________________ · Student number: ____________ · Date: ____________

Source code: <https://github.com/johnnykuansudo/tru-gaming-club> (private repository)

---

## Contents

1. [Overview](#1-overview)
2. [Requirements checklist](#2-requirements-checklist)
3. [Roles and permissions](#3-roles-and-permissions)
4. [Database design](#4-database-design)
5. [Setup (as actually run)](#5-setup-as-actually-run)
6. [Features with screenshots](#6-features-with-screenshots)
7. [Security](#7-security)
8. [Testing and verification](#8-testing-and-verification)
9. [Five-minute demo script](#9-five-minute-demo-script)
10. [Known limitations](#10-known-limitations)
11. [Submission contents](#11-submission-contents)

---

## 1. Overview

The TRU Gaming Club Management Portal replaces the club's manual records with one web application for
**login accounts, member profiles, gaming events, and event registrations**.

| Layer | Technology |
|-------|------------|
| Front end | HTML, Bootstrap 5.3 (CDN), vanilla JavaScript (`fetch()`) |
| Back end | Plain PHP 8 (no framework), PDO with prepared statements, PHP sessions |
| Database | MySQL (InnoDB, utf8mb4), four tables |
| Local environment | XAMPP Apache 2.4.71 + PHP 8.5.13, Homebrew MySQL 26.10.0, XAMPP phpMyAdmin 5.2.3 |

Code layout (details in the [README](../README.md#project-layout)):

```
public/     Pages the browser can open (the only folder Apache serves)
includes/   Shared PHP: database connection, login/role checks, queries, forms
database/   schema.sql (tables) and seed.php (demo accounts)
docs/       This document and its screenshots
```

---

## 2. Requirements checklist

Each item from the handout, the feature that meets it, and how it was verified.
"Automated" means scripted HTTP checks with `curl` against the running app; "browser" means checked by hand in Chrome.
Results are in [section 8](#8-testing-and-verification).

### Required features

| Handout requirement | Implementation | Where in the code | Verified by |
|---|---|---|---|
| Authentication with sessions | Login/logout; `session_regenerate_id(true)` after login; every protected page calls `require_login()` | `public/login.php`, `public/logout.php`, `includes/auth.php` | Automated + browser (screenshots 1, 2) |
| Password hashing and verification | `password_hash()` when creating or resetting a password, `password_verify()` at login; only hashes are stored | `includes/members.php`, `database/seed.php`, `public/login.php` | Automated: hashes start with `$2y$`, wrong password rejected |
| Member CRUD | List, view, create, edit, delete members (each with its login account) | `public/member_*.php`, `public/members.php`, `includes/members.php` | Automated (119 checks) + browser (screenshots 4–9) |
| Event CRUD | List, view, create, edit, delete events | `public/event_*.php`, `public/events.php`, `includes/events.php` | Automated (122 checks) + browser (screenshots 10–14) |
| Event registration | Admins and Members register themselves for upcoming events; full, past, and duplicate registrations are rejected | `public/event_register.php`, `includes/registrations.php` | Automated (69 checks, including simultaneous requests for the last seat) + browser (screenshots 16, 17) |
| Search functionality | Search events by name or game title | `public/events.php`, `public/event_search.php`, `includes/events.php` (`search_events()`) | Automated (40 checks) + browser (screenshot 11) |
| Bootstrap responsive UI | Bootstrap grid, cards, tables, forms; navbar and dashboards stack on phones | `includes/header.php`, all pages | Browser at full width and 390 px (screenshot 20) |
| Prepared statements | Every query that uses user input is a PDO prepared statement; real (not emulated) prepares | `includes/db.php` (`ATTR_EMULATE_PREPARES => false`) and all query code | Code review; search tests with `' OR 1=1 --`, `%`, `_` |
| At least one AJAX/fetch feature | Live event search: `fetch()` to a JSON endpoint, results redrawn without reloading | `public/js/event-search.js`, `public/event_search.php` | Automated + browser (screenshot 11) |

### Database design

| Handout | Implementation |
|---|---|
| `users(user_id PK, username, password_hash, role, created_at)` | Same columns. `UNIQUE(username)`, `role` is `ENUM('admin','member')` |
| `members(member_id PK, user_id FK, real_name, gamertag, email, program, favorite_game, gaming_platform, join_date)` | Same columns. FK to `users` with `ON DELETE CASCADE` |
| `events(event_id PK, event_name, game_title, event_date, location, max_players)` | Same columns |
| `registrations(registration_id PK, member_id FK, event_id FK)` | Same columns. FKs to `members` and `events` with `ON DELETE CASCADE`, `UNIQUE(member_id, event_id)` |

### Timeline

| Week | Handout | Delivered |
|---|---|---|
| 1 | Database Design, Login, Sessions | Schema, seed script, login/logout, role checks |
| 2 | Member CRUD and Event CRUD | Both, with server-side validation and delete confirmations |
| 3 | Event Registration | Registration with row locking for capacity |
| 4 | Testing, Dashboard, Final Demonstration | AJAX search, role-based dashboards, test runs, this document, demo script |

### Submission requirements

| Handout | Status |
|---|---|
| Source code | In the repository (`public/`, `includes/`, `database/seed.php`) |
| SQL database script | `database/schema.sql` |
| Project documentation with screenshots | This file and `docs/screenshots/` (22 screenshots) |
| Demonstration of the working application | To be given live — see the [demo script](#9-five-minute-demo-script) |

---

## 3. Roles and permissions

### Handout matrix and how each cell is enforced

| Feature | Admin | Member | How it is enforced |
|---|---|---|---|
| Login/Logout | Yes | Yes | `login.php`, `logout.php` (POST + CSRF token) |
| Manage Users | Yes | No | Member pages call `require_role('admin')` (see below) |
| Manage Members | Yes | No | `members.php`, `member_view/create/edit/delete.php`: `require_role('admin')` |
| Manage Events | Yes | No | `event_create/edit/delete.php`: `require_role('admin')`. Browsing (`events.php`, `event_view.php`) is open to both roles |
| Register for Events | Yes | Yes | `event_register.php`: `require_login()`; the member ID comes from the session |
| View Own Profile | Yes | Yes | Dashboard "My member profile" card, loaded by the logged-in `user_id` |

Role checks run **on the server before the page does anything**. Hiding a button is only a convenience:
a Member who types an Admin URL, or submits an Admin form directly, gets **HTTP 403** (screenshot 19).
The role is re-read from the database on every request, so a role change or account deletion takes effect on the user's next click.

### Manage Users: where each account task is done

In this design every login account belongs to one member profile, so login accounts are managed from the member pages.
The `users` table is what these pages change:

| Account task | Page | What happens |
|---|---|---|
| List accounts | **Admin area** `admin.php` (screenshot 5) — every row in `users` with ID, username, role, created date. Also **Members** `members.php` (screenshot 4) — username and role per member | Read-only list |
| Create a login | **Members → Add member** `member_create.php` (screenshot 7) | Inserts the `users` row (username, `password_hash()`, role) and the `members` row in **one transaction** |
| Change a role | **Members → Edit** `member_edit.php` (screenshot 8), **Role** box | Updates `users.role`. An Admin can't change their own role (prevents locking yourself out) |
| Reset a password | **Members → Edit**, **New password** + **Confirm password** | Stores a new `password_hash()`; leaving it blank keeps the old password |
| Delete a login | **Members → Delete** `member_delete.php` (screenshot 9) | Deletes the `users` row; `ON DELETE CASCADE` removes the profile and its registrations. An Admin can't delete their own account |

**Handout gap check:** the handout lists "Manage Users" only as an Admin permission, with no further detail. No explicit
requirement is unmet. One design choice to be aware of: because accounts and profiles are created together, there is no
screen for a login account *without* a member profile. Such accounts can only exist if created directly in the database;
they appear on `admin.php` but can't be edited there.

---

## 4. Database design

Script: [`database/schema.sql`](../database/schema.sql) (drops and recreates the four tables).
All tables use InnoDB (needed for foreign keys and transactions) and `utf8mb4`.

### Tables

**users** — login accounts

| Column | Type | Notes |
|---|---|---|
| `user_id` | INT UNSIGNED, PK, auto-increment | |
| `username` | VARCHAR(50), **UNIQUE** | 3–50 letters, digits, `.`, `-`, `_` (validated in PHP) |
| `password_hash` | VARCHAR(255) | bcrypt from `password_hash()`; plain passwords are never stored |
| `role` | ENUM('admin','member') | default `member` |
| `created_at` | TIMESTAMP | default `CURRENT_TIMESTAMP` |

**members** — club member profiles

| Column | Type | Notes |
|---|---|---|
| `member_id` | INT UNSIGNED, PK | |
| `user_id` | INT UNSIGNED, **FK → users.user_id**, ON DELETE CASCADE | the profile's login account |
| `real_name`, `gamertag`, `email`, `program` | VARCHAR | required |
| `favorite_game`, `gaming_platform` | VARCHAR, NULL | optional |
| `join_date` | DATE | can't be in the future |

**events** — club events

| Column | Type | Notes |
|---|---|---|
| `event_id` | INT UNSIGNED, PK | |
| `event_name`, `game_title`, `location` | VARCHAR(100) | required |
| `event_date` | DATETIME | new events must be in the future |
| `max_players` | INT UNSIGNED | whole number 1–1000, never below current registrations |

**registrations** — which member is signed up for which event

| Column | Type | Notes |
|---|---|---|
| `registration_id` | INT UNSIGNED, PK | |
| `member_id` | **FK → members.member_id**, ON DELETE CASCADE | |
| `event_id` | **FK → events.event_id**, ON DELETE CASCADE | |
| | **UNIQUE(member_id, event_id)** | a member can register for an event only once |

### Relationships

```
users 1 ──── 1 members 1 ──── * registrations * ──── 1 events
  │ user_id        │ member_id                event_id │
  └─ ON DELETE CASCADE ─┘ └─ ON DELETE CASCADE ─┘ └─ ON DELETE CASCADE ─┘
```

- **users → members (one-to-one in practice):** each profile has one login account. Deleting the account deletes the profile.
- **members ↔ events (many-to-many through registrations):** a member can register for many events, and an event has many members.
- **Deleting a member** (done by deleting its `users` row): the profile and all its registrations go; the events stay.
- **Deleting an event:** its registrations go; members and accounts stay.
- Both delete pages explain this before anything is deleted (screenshots 9 and 14).

The same structure in phpMyAdmin, connected to the app's database (screenshot 22):

![phpMyAdmin showing the four tables of tru_gaming_club_dev](screenshots/22-phpmyadmin-tables.jpg)
*Screenshot 22 — phpMyAdmin's Structure tab for `tru_gaming_club_dev`: the four InnoDB tables (row counts are from the screenshot demo data).*

---

## 5. Setup (as actually run)

This is the environment the project was built and demonstrated on. Step-by-step commands, troubleshooting,
and how to recreate it on another Mac are in the [README](../README.md).

| Part | What runs it |
|---|---|
| Web server | **XAMPP Apache 2.4.71** with **XAMPP PHP 8.5.13** |
| Database | **Homebrew MySQL 26.10.0** on `127.0.0.1:3306`, database `tru_gaming_club_dev` (XAMPP's own MySQL is not used and not started) |
| Database admin tool | **XAMPP phpMyAdmin 5.2.3**, configured to connect to the Homebrew MySQL over TCP |
| App URL | <http://localhost/tru-gaming-club/> |

1. **Database connection.** Copy `.env.example` to `.env` (git-ignored) and set the host, port, database name, user, and password.
2. **Database.** Create the database, then import the schema:
   ```bash
   mysql -u root -p -e "CREATE DATABASE tru_gaming_club_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u root -p tru_gaming_club_dev < database/schema.sql
   ```
3. **Demo accounts.** `php database/seed.php` creates `admin` (Admin) and `member` (Member), each with a linked profile.
   Their demo passwords are listed in the README. Running it again skips existing accounts.
4. **Apache.** XAMPP's Apache runs as the `daemon` user, which can't enter macOS home folders. So the Git repository stays in
   `~/Projects`, and a copy of only `public/`, `includes/`, and `.env` is synced to `/Users/Shared/tru-gaming-club`.
   A small config file adds `Alias /tru-gaming-club "/Users/Shared/tru-gaming-club/public"` with `Require local`, so **only `public/`
   is served, and only to this computer**. `.env` and `includes/` are outside the web root.
   After code changes: `rsync -a --delete public includes /Users/Shared/tru-gaming-club/` from the repository folder.
5. **phpMyAdmin.** `/Applications/XAMPP/xamppfiles/phpmyadmin/config.inc.php` (XAMPP's original is backed up) points its server entry at
   `127.0.0.1`, port `3306`, `tcp`, with **cookie** login (no credentials stored in the file) and the optional `controluser`/`pmadb`
   storage turned off. Log in at <http://localhost/phpmyadmin/> with the same MySQL user as `.env` (screenshot 21).

The Apache and phpMyAdmin configuration files are machine-specific and are **not** part of the submission; their contents are documented in the README.

![phpMyAdmin home page connected to Homebrew MySQL](screenshots/21-phpmyadmin-server.jpg)
*Screenshot 21 — phpMyAdmin connected to the app's database server: "127.0.0.1 via TCP/IP", "26.10.0 - Homebrew", with `tru_gaming_club_dev` in the list.*

---

## 6. Features with screenshots

All screenshots were taken from the running XAMPP app on 2026-12-01 using demo data (fictional members and events, removed afterwards).

### 6.1 Login and sessions

![Login page](screenshots/01-login.jpg)
*Screenshot 1 — Login page. Usernames and passwords are checked with a PDO prepared statement and `password_verify()`.*

![Invalid credentials](screenshots/02-login-invalid.jpg)
*Screenshot 2 — Wrong password: one generic message, so it doesn't reveal whether the username exists. The password field is cleared.*

### 6.2 Admin dashboard and Manage Users

![Admin dashboard](screenshots/03-admin-dashboard.jpg)
*Screenshot 3 — Admin dashboard: live counts of members, upcoming events, and registrations for upcoming events (the past event isn't counted), with links to the management pages, plus the Admin's own profile.*

![Admin area account list](screenshots/05-admin-accounts.jpg)
*Screenshot 5 — Admin area: every login account with its role and creation time.*

### 6.3 Member CRUD

![Members list](screenshots/04-members-list.jpg)
*Screenshot 4 — Members list (Admin only) with View / Edit / Delete for each member.*

![Member detail](screenshots/06-member-detail.jpg)
*Screenshot 6 — Member detail (Read): profile, login username, role, and number of event registrations.*

![Member validation errors](screenshots/07-member-validation.jpg)
*Screenshot 7 — Add member (Create) with invalid input. Every rule is checked in PHP; errors appear under each field and the other entries are kept.*

![Edit member](screenshots/08-member-edit.jpg)
*Screenshot 8 — Edit member (Update): username, role, optional password reset, and profile fields, saved in one transaction.*

![Delete member confirmation](screenshots/09-member-delete-confirm.jpg)
*Screenshot 9 — Delete member: the confirmation explains that the login account and the member's 3 registrations are removed too, and why (`ON DELETE CASCADE`). Deleting needs a POST with a CSRF token.*

### 6.4 Event CRUD

![Events list for Admin](screenshots/10-events-list-admin.jpg)
*Screenshot 10 — Events list for an Admin: date, location, players registered / maximum, a "Past" badge, and Edit / Delete buttons.*

![Event validation errors](screenshots/12-event-validation.jpg)
*Screenshot 12 — Add event with invalid input: a past date, a missing location, and 0 max players are all rejected on the server.*

![Event detail for Admin](screenshots/13-event-detail-admin.jpg)
*Screenshot 13 — Event detail for an Admin: spots left, the Admin's own registration status, and the names of registered members (only Admins see names).*

![Delete event confirmation](screenshots/14-event-delete-confirm.jpg)
*Screenshot 14 — Delete event: lists the 3 registrations that will be removed and confirms that the members themselves are not deleted.*

### 6.5 AJAX search

![Live event search](screenshots/11-events-ajax-search.jpg)
*Screenshot 11 — Live search: typing "rocket" filters the table to 2 events (one by name, both by game title) without reloading the page.*

How it works:

1. `public/js/event-search.js` waits for a 250 ms pause in typing, then calls `fetch('event_search.php?q=…')`.
2. `public/event_search.php` checks the session and runs `search_events()`:
   `WHERE event_name LIKE ? OR game_title LIKE ?` as a prepared statement. `%` and `_` typed by the user are escaped,
   so they match literally.
3. It returns JSON (`events`, a status message, and whether the user may manage events). The script rebuilds the table rows with
   `textContent`, so event names are always shown as text, never run as HTML.
4. Fast typing never shows old results: each new search cancels the previous request (`AbortController`), and any older response
   that still arrives is ignored. A cleared box shows all events; no matches hides the table with a message; a server or network
   error shows a red message; an expired session shows "Your session has ended" with a Log in link (JSON 401, not a redirect).
5. The query is kept in the address bar (`?q=rocket`), and the same form works without JavaScript.

### 6.6 Event registration

![Event page with Register button](screenshots/16-event-register.jpg)
*Screenshot 16 — Event page as a Member: "1 registered of 10 spots (9 left)", "You are not registered yet", and a Register button. No other members' names are shown.*

![After registering](screenshots/17-event-registered.jpg)
*Screenshot 17 — After clicking Register: confirmation message, status "Registered", and the spots-left count updated.*

How it works:

- The Register button sends a **POST with a CSRF token** to `event_register.php`. The `member_id` is looked up from the logged-in account, never taken from the form.
- `register_for_event()` runs in a **transaction**: it locks the event row (`SELECT … FOR UPDATE`), then checks that the event hasn't started, that the member isn't already registered, and that there is a free spot, then inserts.
  `UNIQUE(member_id, event_id)` is the database backstop against duplicates.
- Editing an event's `max_players` takes the **same lock** and re-counts registrations, so a registration and a capacity change can't overlap and overbook an event.

### 6.7 Member view and permissions

![Member dashboard](screenshots/15-member-dashboard.jpg)
*Screenshot 15 — Member dashboard: the member's own upcoming registrations, the next upcoming events with Registered / spots-left badges, and their profile ("View Own Profile"). No Members or Admin links.*

![Events list for Member](screenshots/18-events-list-member.jpg)
*Screenshot 18 — Events list for a Member: browse and View only — no Add, Edit, or Delete.*

![Member gets 403](screenshots/19-member-403.jpg)
*Screenshot 19 — A Member typing `admin.php` directly: HTTP 403 "You do not have permission to view this page."*

### 6.8 Responsive layout

![Member dashboard at phone width](screenshots/20-member-dashboard-mobile.png)

*Screenshot 20 — Member dashboard at phone width (390 px): one column, the navbar wraps, badges stay inside their rows, no sideways scrolling.*

---

## 7. Security

| Risk | Protection |
|---|---|
| SQL injection | PDO prepared statements everywhere user input reaches SQL; emulated prepares turned off; LIKE wildcards escaped in search |
| Stored passwords | `password_hash()` (bcrypt) and `password_verify()`; passwords limited to 8–72 bytes (bcrypt's limit) |
| Session fixation | `session_regenerate_id(true)` after login; session cookie is `HttpOnly` and `SameSite=Lax` |
| Unauthorized access | `require_login()` / `require_role('admin')` at the top of every protected page and form handler; role re-read from the database on every request |
| Cross-site request forgery | A per-session CSRF token in every form (login, logout, create, edit, delete, register); logout and deletes require POST |
| Cross-site scripting | All output escaped with `htmlspecialchars()` (`e()`); AJAX results inserted with `textContent` |
| Leaked credentials and code | Database settings in `.env` (git-ignored); Apache serves only `public/`; `.env`, `includes/`, `database/`, `.git` all return 404 |
| Overbooking / duplicates | Row lock on the event + `UNIQUE(member_id, event_id)` |
| Lockout | Admins can't delete their own account or change their own role |
| Username enumeration | Same "Invalid username or password." message for an unknown user and a wrong password |

---

## 8. Testing and verification

Testing was done with **scripted HTTP checks** (`curl` against the running app, reading the database to confirm results)
plus **manual checks in Chrome**. All test data was disposable (`zz_*` accounts, `ZZ …` events) and deleted afterwards;
the development database was compared before and after each run and was unchanged. The test scripts were kept outside the
repository and are not part of the submission.

### 8.1 Results on XAMPP Apache (the setup used for the demo)

Run against <http://localhost/tru-gaming-club/> (XAMPP Apache 2.4.71, PHP 8.5.13, Homebrew MySQL), 2026-11-30 to 2026-12-01:

| Area | Result | What was covered |
|---|---|---|
| Week 1: login, logout, roles, private files | All passed | Redirects when logged out, Admin/Member login, wrong password, CSRF, 403 for Member on `admin.php`, logout, `.env` / `includes/` / `database/` / `.git` not downloadable (incl. `../` and `%2e%2e` tricks) |
| Member CRUD | 119 / 119 | Role restrictions (GET and POST), 15 invalid-input cases, create/view/edit/delete, transaction rollback, role change taking effect immediately, self-delete / self-demote blocked, cascade on delete |
| Event CRUD | 122 / 122 | Member can browse but gets 403 on every change, invalid dates and `max_players` values, past-event editing, cascade on delete, private-file 404s |
| Event registration | 69 / 69 | Both roles, duplicates (including 6 simultaneous requests), past, full, no-profile accounts, 5 members racing for the last seat (exactly 1 succeeded), lock waits for both registration and capacity edits |
| AJAX search | 40 / 40 | 401 when logged out, partial / case- / accent-insensitive matching, wildcards and SQL text treated literally, length limit, page without JavaScript |
| Dashboards | 31 / 31 | Exact counts and lists for both roles, no other members' data in the Member view, empty states, no-profile accounts |
| Browser (Chrome) | Passed | Search typing, no-match, cleared query, reload, slow/stale responses, HTTP 500 and network errors, expired session; both dashboards at full width and 390 px; all screenshots in section 6 |

The Apache alias setup itself (copy in `/Users/Shared`, config file, `Include` line) was set up and verified once on 2026-11-30 and has
served the app since. **It was not recreated from scratch** for the fresh-checkout test below.

### 8.2 Fresh-checkout test (PHP built-in server)

On 2026-12-01 the repository was cloned from GitHub at commit `0c61c82` into an empty folder and set up exactly as the README describes,
with a **new, separate database** (`tru_gaming_club_fresh`): copy `.env.example` to `.env`, create the database, import `schema.sql`,
run `seed.php` twice (the second run correctly skipped both accounts), and start the app with XAMPP's PHP:
`php -S 127.0.0.1:8099 -t public`. The same test scripts were then run against it.

| Area | Result |
|---|---|
| Schema import and seed | Passed: four tables, two demo accounts with profiles |
| Week 1 checks | Passed: login redirect, Admin login, wrong-password message, Member 403 |
| Member CRUD | 119 / 119 |
| Event CRUD | **116 / 122** |
| Event registration | 69 / 69 |
| AJAX search | **39 / 40** |

**The seven failures are differences between PHP's built-in server and Apache, not app bugs:**

- **Six Event CRUD checks** request private paths (`/.env`, `/../.env`, `/includes/events.php`, `/../includes/events.php`,
  `/%2e%2e/includes/event_form.php`, `/database/schema.sql`) and expect Apache's **404**. PHP's built-in server sends any unknown path to
  `index.php` instead, which answers **302 → login.php**. Each response was checked: none contained any file contents, `DB_` settings, or PHP source.
- **One Search check** expects the JavaScript file's `Content-Type` to be `application/x-javascript` (what XAMPP's Apache sends).
  The built-in server sends the modern name `application/javascript`. Browsers run both.

The fresh database was dropped afterwards; the development database was unchanged.

---

## 9. Five-minute demo script

Before starting: Homebrew MySQL and XAMPP Apache running; logged out; one browser tab on <http://localhost/tru-gaming-club/>.
Optionally have two events already created (e.g. "Rocket League 2v2 Cup", max 8, and "Valorant Scrim Night", max 2) so search has something to filter.

| Time | Do | Say / point out |
|---|---|---|
| 0:00–0:30 | Show the login page. Log in as `member` with a wrong password, then correctly. | Sessions, `password_verify()`, generic error message, new session ID after login. |
| 0:30–1:00 | On the Member dashboard, point at "My upcoming registrations", "Upcoming events", and the profile card. Type `/tru-gaming-club/admin.php` in the address bar. | Member sees only their own data; the 403 comes from a server-side role check, not a hidden link. |
| 1:00–1:45 | Open **Events**, type `rock` in the search box, clear it. Open an event and click **Register**. | AJAX: `fetch()` to a JSON endpoint, no page reload. Registration is a POST with a CSRF token; the event row is locked so it can't be overbooked; spots left updates. |
| 1:45–2:00 | Log out. Log in as `admin`. | Role-based dashboard: live counts. |
| 2:00–3:00 | Click the **Members** tile → **Add member**. Submit the empty form, then create `demo_student` (password twice, role Member). Open it → **Edit**, change the role to Admin and back, show the "New password" field. | Member CRUD + Manage Users: one transaction creates the login and profile; server-side validation; role change and password reset. |
| 3:00–3:45 | **Add event** with a past date and 0 players to show validation, then a future date and **Max players** `2`. Open it and show "Registered members". **Edit** and try to set max players to `0`. | Event CRUD with server-side validation ("at least 1"); only Admins see registrant names. Max players also can't be set below the number already registered. |
| 3:45–4:30 | **Delete** the new event (read the confirmation), then **Delete** `demo_student`. Show **Admin area** account list. | Foreign keys with `ON DELETE CASCADE`; delete needs POST + CSRF; Admin can't delete their own account. |
| 4:30–5:00 | Open <http://localhost/phpmyadmin/> (already logged in) → `tru_gaming_club_dev`. Optionally open `database/schema.sql`. | Four tables, keys, `UNIQUE` constraints; phpMyAdmin is connected to the same Homebrew MySQL the app uses. |

---

## 10. Known limitations

- **No "unregister" button**: a registration can only be removed by deleting the event or the member.
- **No login-only accounts**: every account is created with a member profile (see section 3).
- **Local development settings**: the local MySQL `root` account has no password, and phpMyAdmin allows that (`AllowNoPassword`).
  Both are only reachable from this computer (MySQL listens on `127.0.0.1`; Apache uses `Require local`). Before any shared or public
  deployment, set a database password, change the demo account passwords, and serve over HTTPS.
- **Demo passwords** for `admin` and `member` are in `database/seed.php` and the README, on purpose, for local demos only.

---

## 11. Submission contents

Included (tracked in Git):

| Path | What it is |
|---|---|
| `public/` | All pages, the AJAX endpoint, and `js/event-search.js` |
| `includes/` | Database connection, auth/CSRF helpers, queries, shared forms and layout |
| `database/schema.sql` | SQL script that creates the four tables, keys, and constraints |
| `database/seed.php` | Creates the two demo accounts |
| `.env.example` | Template for the database settings (no real values) |
| `README.md` | Setup, XAMPP and phpMyAdmin configuration, manual browser tests |
| `docs/PROJECT_DOCUMENTATION.md` | This document |
| `docs/screenshots/` | The 22 screenshots used above |

Not included, on purpose: `.env` (real database settings), the course handout, `requirements.md` (personal working notes),
the XAMPP Apache config (`httpd.conf`, `httpd-tru-gaming-club.conf`), the phpMyAdmin `config.inc.php` (contains a cookie secret),
and any database dump.
