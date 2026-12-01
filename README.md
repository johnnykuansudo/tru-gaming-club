# TRU Gaming Club Management Portal

COMP 3540 final project. Built with plain PHP (PDO), MySQL, Bootstrap 5, HTML, and vanilla JavaScript.

**Project documentation with screenshots, the requirements checklist, and the demo script:**
[docs/PROJECT_DOCUMENTATION.md](docs/PROJECT_DOCUMENTATION.md)

**Week 1:** database schema, demo accounts, login/logout, and server-side role checks.
**Week 2:** Admin-only Member CRUD.
**Event CRUD:** everyone logged in can browse events; only Admins can add, edit, or delete them.
**Week 3:** Admins and Members can register themselves for upcoming events.
**AJAX search:** live event search by name or game title on the Events page.
**Week 4:** role-based dashboards (live club counts for Admins, upcoming events and own registrations for Members).

## Project layout

```
public/           Web root: the only folder the browser can reach
  index.php       Sends you to the dashboard or the login page
  login.php       Login form and login handling
  dashboard.php   Role-based dashboard: Admin counts, or Member upcoming events + own registrations
  admin.php       Admin-only page (role check on the server)
  logout.php      Ends the session (POST only)
  members.php         Admin: list of members
  member_view.php     Admin: one member's details
  member_create.php   Admin: add a member (login account + profile)
  member_edit.php     Admin: edit a member
  member_delete.php   Admin: confirm and delete a member
  events.php          Any logged-in user: list of events
  event_view.php      Any logged-in user: one event's details
  event_create.php    Admin: add an event
  event_edit.php      Admin: edit an event
  event_delete.php    Admin: confirm and delete an event
  event_register.php  Any logged-in user: register yourself for an event (POST only)
  event_search.php    Any logged-in user: JSON search results for the live search
  js/event-search.js  Live search on events.php (vanilla JavaScript + fetch())
includes/         Shared PHP code, not reachable from the browser
  db.php          PDO connection (reads settings from .env), duplicate-key check
  auth.php        Sessions, require_login(), require_role(), CSRF, flash-message, and form-error helpers
  header.php      Shared page header and navbar
  footer.php      Shared page footer
  members.php     Member queries, validation, create/update/delete
  member_form.php Shared form for adding and editing members
  events.php      Event queries, validation, create/update/delete
  dashboard.php   Dashboard queries: Admin counts, upcoming events, my upcoming registrations
  event_form.php  Shared form for adding and editing events
  registrations.php  Registration logic: find the user's member_id, lock the event, check, insert
database/
  schema.sql      Creates the users, members, events, and registrations tables
  seed.php        Creates the demo Admin and Member accounts
.env.example      Template for your local database settings
```

## Requirements

- PHP 8.1 or newer with the `pdo_mysql` extension (check with `php -m | grep pdo_mysql`)
- MySQL 8 (or MariaDB 10.5+)

On macOS with Homebrew: `brew install php mysql`, then `brew services start mysql`.
MAMP or XAMPP also work; use their `php` and `mysql` binaries and their MySQL port.

## Local setup

All commands run from the project root.

### 1. Configure the database connection

```bash
cp .env.example .env
```

Edit `.env` and set your MySQL host, port, database name, username, and password.
`.env` is listed in `.gitignore`, so your credentials are never committed.

### 2. Create the database and import the schema

```bash
mysql -u root -p -e "CREATE DATABASE tru_gaming_club CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p tru_gaming_club < database/schema.sql
```

Use the same database name as `DB_NAME` in `.env`.
Re-importing `schema.sql` drops and recreates all four tables, deleting their data.

### 3. Seed the demo accounts

```bash
php database/seed.php
```

This creates two accounts, each with a linked member profile. Running it again skips accounts that already exist.

| Username | Password         | Role   |
|----------|------------------|--------|
| `admin`  | `AdminDemo123!`  | admin  |
| `member` | `MemberDemo123!` | member |

These passwords are for local demos only.

### 4. Run the app

```bash
php -S localhost:8000 -t public
```

Open <http://localhost:8000> in your browser. Stop the server with Ctrl+C.

## Running with XAMPP Apache (macOS)

The course requires XAMPP. The app runs on XAMPP's Apache and PHP at:

**<http://localhost/tru-gaming-club/>**

### How it is set up

| What | Where |
|------|-------|
| Git repo (edit code here) | `/Users/johnnykuan/Projects/tru-gaming-club` |
| Deployed copy served by Apache | `/Users/Shared/tru-gaming-club` (only `public/`, `includes/`, and `.env`) |
| Apache config for the project | `/Applications/XAMPP/xamppfiles/etc/extra/httpd-tru-gaming-club.conf` |
| Line that loads it | `Include etc/extra/httpd-tru-gaming-club.conf`, at the end of `/Applications/XAMPP/xamppfiles/etc/httpd.conf` |
| Database server | **Homebrew MySQL** at `127.0.0.1:3306`, database `tru_gaming_club_dev` (set in `.env`) |

**Why a copy?** XAMPP's Apache runs as the `daemon` user. macOS home folders are `drwxr-x---`,
so `daemon` can't reach anything under `/Users/<you>`. `/Users/Shared` is reachable, so Apache can
serve the copy there without any permission change on your home folder. The copy is outside XAMPP's
`htdocs`, and Apache serves **only** its `public/` folder. `.env` and `includes/` sit next to `public/`,
so no URL reaches them.

`/Applications/XAMPP/xamppfiles/etc/extra/httpd-tru-gaming-club.conf`:

```apache
# TRU Gaming Club Management Portal (COMP 3540)
# Serves ONLY the deployed copy's public/ folder at http://localhost/tru-gaming-club/
# The Git repo stays in ~/Projects; /Users/Shared/tru-gaming-club is a synced copy
# (see README). .env and includes/ sit outside public/, so Apache never serves them.

Alias /tru-gaming-club "/Users/Shared/tru-gaming-club/public"

<Directory "/Users/Shared/tru-gaming-club/public">
    DirectoryIndex index.php
    Options -Indexes
    AllowOverride None
    # Only this computer can open the site.
    Require local
</Directory>
```

### Database: currently Homebrew MySQL, not XAMPP's MySQL

The app connects to whatever `.env` points to. For now that is **Homebrew MySQL** on
`127.0.0.1:3306`, database `tru_gaming_club_dev`.

You can inspect it with XAMPP's **phpMyAdmin** at <http://localhost/phpmyadmin/>
(only from this computer: `Require local` in `httpd-xampp.conf`). Log in with username **`root`**
and leave the password blank, which is the same MySQL account `.env` uses. Then open `tru_gaming_club_dev`.
Be careful in phpMyAdmin: it edits the live app data.

phpMyAdmin's first (and only) server entry in `/Applications/XAMPP/xamppfiles/phpmyadmin/config.inc.php`
was changed from XAMPP's default to:

| Setting | Value |
|---------|-------|
| `host` / `port` / `connect_type` | `127.0.0.1` / `3306` / `tcp` (no socket, so it never looks for XAMPP's `mysql.sock`) |
| `auth_type` | `cookie`: phpMyAdmin asks for the username and password; none are stored in the file |
| `AllowNoPassword` | `true`, because the local `root` account has no password |
| `controluser`, `pmadb` | empty: the optional phpMyAdmin configuration storage was set up for XAMPP's MySQL, so it is off |
| `blowfish_secret` | a random 32-character secret (needed for cookie login) |

XAMPP's original file is saved at `/Applications/XAMPP/xamppfiles/etc/phpmyadmin-config.inc.php.before-tru-gaming-club`
(outside any web folder). The file is owned by `daemon`, so changing it needs `sudo`, e.g.
`sudo install -o daemon -g daemon -m 664 <new file> /Applications/XAMPP/xamppfiles/phpmyadmin/config.inc.php`.
Before this change, phpMyAdmin showed `mysqli::real_connect(): (HY000/2002): No such file or directory`,
because XAMPP's MySQL (and its socket) isn't running.

You can also use the Homebrew command-line client:

```bash
mysql -h 127.0.0.1 -P 3306 -u root -p tru_gaming_club_dev
```

Moving the data to XAMPP's MySQL is planned for later. Don't start XAMPP's MySQL on port 3306 while
Homebrew MySQL is running, because they would clash.

### Syncing changes to the deployed copy

Always edit code in the Git repo, never in `/Users/Shared/tru-gaming-club`, because syncing overwrites the copy.
After changing anything in `public/` or `includes/`, run:

```bash
rsync -a --delete /Users/johnnykuan/Projects/tru-gaming-club/public /Users/johnnykuan/Projects/tru-gaming-club/includes /Users/Shared/tru-gaming-club/
```

- `--delete` removes files from the copy that you deleted in the repo. It only touches `public/` and `includes/`; `.env` in the copy is left alone.
- PHP changes take effect right away. Restart Apache only after changing the Apache config.
- If you change `.env` in the repo, copy it over too. `cp` onto the existing file keeps its permissions:

  ```bash
  cp /Users/johnnykuan/Projects/tru-gaming-club/.env /Users/Shared/tru-gaming-club/.env
  ```

### Setting it up on another Mac

1. Clone the repo, then do steps 1–3 of **Local setup** (`.env`, database, seed).
   Point `.env` at the MySQL server you use there.
2. From the repo folder, create the deployed copy and protect `.env`.
   It is readable only by you, plus read access for Apache's `daemon` user, so other accounts on the Mac can't read it:

   ```bash
   mkdir -p /Users/Shared/tru-gaming-club
   rsync -a --delete public includes /Users/Shared/tru-gaming-club/
   cp .env /Users/Shared/tru-gaming-club/.env
   chmod 600 /Users/Shared/tru-gaming-club/.env
   chmod +a "user:daemon allow read" /Users/Shared/tru-gaming-club/.env
   ```

3. Create `/Applications/XAMPP/xamppfiles/etc/extra/httpd-tru-gaming-club.conf` with the config shown above.
4. Back up `httpd.conf` and add the `Include` line. The `grep` check stops it from being added twice:

   ```bash
   C=/Applications/XAMPP/xamppfiles/etc/httpd.conf
   cp -p "$C" "$C.before-tru-gaming-club"
   grep -qxF 'Include etc/extra/httpd-tru-gaming-club.conf' "$C" || printf '\n# TRU Gaming Club (COMP 3540)\nInclude etc/extra/httpd-tru-gaming-club.conf\n' >> "$C"
   ```

   If you get "Permission denied", your account isn't in the `admin` group. Run the last two lines with
   `sudo cp -p ...` and `... | sudo tee -a "$C"` instead of `>> "$C"`.
5. Check the config, then restart Apache:

   ```bash
   /Applications/XAMPP/xamppfiles/bin/apachectl configtest
   sudo /Applications/XAMPP/xamppfiles/xampp restartapache
   ```

   `configtest` must print `Syntax OK`. You can also restart Apache from **manager-osx**
   (Manage Servers → Apache Web Server → Restart).
6. Open <http://localhost/tru-gaming-club/>. You should be redirected to the login page.

To remove the setup: delete the `Include` line from `httpd.conf` (or restore the
`.before-tru-gaming-club` backup), delete `httpd-tru-gaming-club.conf` and `/Users/Shared/tru-gaming-club`,
then restart Apache.

### Verified on XAMPP (Apache 2.4.71, PHP 8.5.13), 2026-11-30

Checked with `curl` against <http://localhost/tru-gaming-club/>:

| Check | Result |
|-------|--------|
| Logged out: `/`, `dashboard.php`, `admin.php` | 302 to `login.php` |
| Admin login (`admin`) | 302 to dashboard, new session ID, ClubAdmin profile, Admin link shown |
| Admin opens `admin.php` | 200, account list shown |
| Wrong password, unknown username | "Invalid username or password." |
| Login form sent without CSRF token | 400 |
| Member login (`member`) | Dashboard with WolfPackGamer profile, no Admin link |
| Member opens `admin.php` directly | **403**, "You do not have permission to view this page." |
| Logout (POST) | 302 to `login.php?logged_out=1`; dashboard and old session ID both redirect to login |
| `GET logout.php`, or POST without CSRF token | Doesn't log out (redirect / 400) |
| `.env`, `includes/*.php`, `database/*`, `.git/config`, `README.md`, including `../` and `%2e%2e` tricks | 404, no file contents returned |
| PHP pages | Run by PHP, source never shown |

Not tested: whether `Require local` blocks other devices on your network. That needs a second device.
The browser tests below still need to be done by hand.

**Troubleshooting**

- **403 Forbidden on every page:** Apache can't reach the folder. Check that the `Alias` points to `/Users/Shared/...`, not your home folder.
- **404 Not Found:** the `Include` line is missing, or Apache wasn't restarted.
- **"Could not connect to the database":** check `/Users/Shared/tru-gaming-club/.env` and that MySQL is running. Details are in `/Applications/XAMPP/xamppfiles/logs/php_error_log`.
- **Changes not showing up:** run the `rsync` command above.
- **Apache errors:** `/Applications/XAMPP/xamppfiles/logs/error_log`.

## How login and access control work

- Passwords are stored with `password_hash()` and checked with `password_verify()`. Plain-text passwords are never stored.
- All SQL that uses user input runs as a PDO prepared statement.
- After a successful login, `session_regenerate_id(true)` gives the user a new session ID.
- Every protected page calls `require_login()` or `require_role('admin')` from `includes/auth.php` before it outputs anything. The check runs on the server, so hiding a link is not what protects a page.
  - Not logged in: redirected to `login.php`.
  - Logged in with the wrong role: HTTP 403 "You do not have permission to view this page."
- Wrong credentials show one generic message, "Invalid username or password.", so nobody can tell which usernames exist.
- Login and logout forms include a CSRF token. Logout only accepts POST.
- `require_login()` re-reads the account from the database on every request. If an Admin deletes an
  account or changes its role, that takes effect on the user's next click, not at their next login.

## Member management (Week 2, Admin only)

Admins open **Members** in the navbar (or **Manage members** on the Admin page):
<http://localhost/tru-gaming-club/members.php>.

| Page | What it does |
|------|--------------|
| `members.php` | Lists every member with View / Edit / Delete buttons |
| `member_view.php?id=N` | Shows one member's profile, login username, role, and number of event registrations |
| `member_create.php` | Creates the login account **and** the linked member profile |
| `member_edit.php?id=N` | Edits both. Leave the password blank to keep the current one |
| `member_delete.php?id=N` | Shows a confirmation page (GET), deletes on the button press (POST) |

Every one of these pages starts with `require_role('admin')`, so a Member or logged-out visitor
can't view them or submit to them, even by typing the URL or sending a form directly.
Every form also carries a CSRF token.

**Creating a member.** The `users` row and the `members` row are inserted in one transaction
(`create_member()` in `includes/members.php`). If the profile insert fails, the account insert is rolled
back, so you never get half a member. The password is stored with `password_hash()`.

**Validation (on the server).** The browser's own form checks are turned off (`novalidate`),
so every rule below is enforced by PHP in `validate_member()`:

- Username: 3–50 letters, numbers, `.`, `-`, or `_`, and not already taken.
- Role: `admin` or `member`.
- Password: 8–72 characters (bcrypt ignores anything past 72 bytes), typed twice. Required when creating, optional when editing.
- Real name, gamertag, email, program: required. Email must be a valid address.
- Favorite game, gaming platform: optional (stored as `NULL` when blank).
- All text fields are limited to their column length. Join date must be a real date and not in the future.

On an error, the form is shown again with the problems highlighted and your entries kept, except the password.

**Deleting a member, and what the foreign keys do.**

```
users ──(members.user_id, ON DELETE CASCADE)──▶ members ──(registrations.member_id, ON DELETE CASCADE)──▶ registrations
```

Deleting only the `members` row would leave a login account with no profile that could still sign in.
So `delete_member()` deletes the **login account** (`users` row), and the database then deletes:

1. the linked member profile, because of `members.user_id → users` ON DELETE CASCADE, and
2. that profile's event registrations, because of `registrations.member_id → members` ON DELETE CASCADE.

The events themselves are not touched. The confirmation page lists the username and how many registrations
will be removed. If the deleted person is logged in at that moment, they are logged out on their next click.

**Safety rules.** An Admin can't delete their own account and can't change their own role, so there is
always at least one Admin and you can't lock yourself out.

After changing code, sync it to the XAMPP copy (see **Syncing changes to the deployed copy**).

## Event management

Everyone who is logged in sees **Events** in the navbar (Members also get an upcoming-events list on the dashboard):
<http://localhost/tru-gaming-club/events.php>.

| Page | Who | What it does |
|------|-----|--------------|
| `events.php` | Admin, Member | Lists events by date with players registered / max. Past events get a "Past" badge |
| `event_view.php?id=N` | Admin, Member | Shows one event, spots left, and your registration status. Admins also see who is registered |
| `event_create.php` | Admin | Adds an event |
| `event_edit.php?id=N` | Admin | Edits an event |
| `event_delete.php?id=N` | Admin | Shows a confirmation page (GET), deletes on the button press (POST with CSRF token) |

The browse pages call `require_login()`. The create, edit, and delete pages call `require_role('admin')`
before anything else, so a Member gets **403** for both the page and any form they submit to it.
Members don't see the Add / Edit / Delete buttons either, but hiding them is only for convenience:
the PHP check is what actually protects the pages.

**Validation (on the server, in `validate_event()`):**

- Event name, game title, location: required, 100 characters or fewer.
- Date and time: a real date and time from the date picker (`YYYY-MM-DDTHH:MM`). New events must be in the future.
  When editing a past event you can still fix other fields, as long as you leave the date alone.
- Max players: a whole number from 1 to 1000. `0`, `-3`, `1.5`, `abc`, and `1e3` are rejected.
  It also can't be set lower than the number of members already registered.

**Deleting an event, and what the foreign key does.**

```
events ──(registrations.event_id, ON DELETE CASCADE)──▶ registrations
```

Deleting an event deletes its registrations too, so no registration is left pointing at a missing event.
Nothing else references `events`, so **members and their login accounts are not affected**.
The confirmation page lists how many registrations will be removed and which members are signed up.

## Event registration (Week 3)

Admins and Members can register **themselves** for an upcoming event from its page (`event_view.php?id=N`).
The page shows how many spots are left and the current user's status: **Registered**, **Register** button,
"registration is closed" (past event), "This event is full", or a notice that the account has no member profile.
Only Admins see the names of registered members.

How it works (`includes/registrations.php`, `public/event_register.php`):

- **Who:** the `member_id` is looked up on the server from the logged-in account (`member_id_for_user()`).
  Nothing in the form says who is registering. An account with no linked member profile gets a clear message instead.
- **How:** the **Register** button sends a POST with a CSRF token. Opening `event_register.php` with GET does nothing.
- **Rules checked on the server:** the event must exist, must not have started, must not be full,
  and you must not already be registered. `UNIQUE(member_id, event_id)` is the database backstop against duplicates.
- **No overbooking:** `register_for_event()` runs in a transaction that first locks the event row
  (`SELECT … FROM events WHERE event_id = ? FOR UPDATE`), then counts registrations and inserts.
  Editing an event (`update_event()`) takes the **same lock** before re-counting registrations and saving `max_players`.
  So for any one event, registrations and capacity changes happen one at a time, and two people can't both
  get the last seat, and an Admin can't lower max players below the number registered at the same moment.

There is no "unregister" button yet.

## Live event search (AJAX)

The **Events** page has a search box. Type part of an event name or game title and the table updates
as you type, without reloading the page. Admins and Members can both use it.

How it works:

1. `public/js/event-search.js` listens to the search box. When typing pauses for 250 ms it calls
   `fetch('event_search.php?q=...')`.
2. `public/event_search.php` checks the login (`refresh_current_user()`), then calls `search_events()` in
   `includes/events.php`. That runs `... WHERE event_name LIKE ? OR game_title LIKE ?` as a **PDO prepared statement**.
   `%`, `_` and `!` typed by the user are escaped, so they match literally instead of acting as wildcards.
   Matching ignores case and accents (`cafe` finds `Café`). Results are sorted by date.
3. The endpoint answers with JSON: the events, a status message, and `can_manage` (true for Admins).
   The script redraws the table with `textContent`, so event names are shown as text, never as HTML.

| Situation | What you see |
|-----------|--------------|
| Search box cleared | All events again |
| No matches | `No events match "…".` and the table is hidden |
| Server or network error | A red message and the table is hidden (no out-of-date rows) |
| Logged out in another tab | A red "Your session has ended" message with a **Log in** link (the endpoint returns JSON 401, not a redirect) |
| Typing fast | Only the latest search is shown: each new search cancels the previous request (`AbortController`), and any older response that still arrives is ignored |

The search text is kept in the address bar (`events.php?q=rocket`), so reloading keeps the search.
Without JavaScript the same box still works as a normal form that reloads the page with `?q=`.
Edit/Delete buttons in the results are only shown to Admins; the edit and delete pages still check the role themselves.

## Dashboard (Week 4)

After logging in you land on `dashboard.php`. Both roles keep the **My member profile** card
(on the right on wide screens, below everything on a phone). The rest depends on the role,
which the page reads from the server-side session (`require_login()`), not from the browser.

**Admin: "Club at a glance"**

| Tile | Counts | Link |
|------|--------|------|
| Members | every member profile | `members.php` (Manage members) |
| Upcoming events | events whose date hasn't passed | `events.php` (Manage events) |
| Registrations for upcoming events | registrations for those events (past events not counted) | `events.php` |

The whole tile is clickable. Below the tiles are **Add member**, **Add event**, and **Admin area** buttons.
The counts are live `COUNT(*)` queries, so they change as soon as data changes.

**Member: two lists**

- **My upcoming registrations:** only the logged-in member's own registrations for events that haven't happened yet, soonest first.
  Empty: "You haven't registered for any upcoming events yet." with a link to Events.
- **Upcoming events:** the next 5 events, each showing **Registered**, **Full**, or how many spots are left,
  plus a **See all events** link. Empty: "No upcoming events yet."
- Every item links to the event's detail page (`event_view.php?id=N`), where the member can register.
- Other members' names, gamertags, or usernames never appear: the lists only use the logged-in member's
  `member_id` (looked up from the session) and per-event registration **counts**.
- An account without a member profile sees a note instead of the registrations list.

The queries are in `includes/dashboard.php`. "Upcoming" means `event_date` is later than *now* according to PHP
(time zone `America/Vancouver`, set in `auth.php`). That time is passed into the SQL as a parameter rather than
using MySQL's `NOW()`, so the dashboard always agrees with the "Past" labels on the event pages, whatever time zone
the MySQL server runs in.

## Manual browser tests

Start with the server running and the demo accounts seeded.
Use a private/incognito window so you start with no session.

The URLs below use the built-in PHP server. With XAMPP, replace `http://localhost:8000/` with
`http://localhost/tru-gaming-club/`. For example, Test 4 opens <http://localhost/tru-gaming-club/admin.php>.

### Test 1: Admin login

1. Go to <http://localhost:8000>. You are redirected to the login page.
2. Log in as `admin` / `AdminDemo123!`.
3. **Expected:** the dashboard says "Welcome, admin" and "You are logged in as admin", and shows the profile for gamertag **ClubAdmin**. The navbar shows an **Admin** link and an "admin" badge.
4. Click **Admin**. **Expected:** the Admin area lists both accounts.

### Test 2: Logout

1. While logged in, click **Log out**.
2. **Expected:** you return to the login page with "You have been logged out."
3. Go to <http://localhost:8000/dashboard.php> directly. **Expected:** you are redirected to the login page.
4. Press the browser Back button, then refresh. **Expected:** you still can't see the dashboard.

### Test 3: Invalid credentials

1. Log in as `admin` with the password `wrongpassword`.
   **Expected:** "Invalid username or password." and you stay on the login page. The username field keeps `admin`; the password field is empty.
2. Log in as `nobody` / `whatever`. **Expected:** the same message.
3. Submit with both fields empty. **Expected:** the browser asks you to fill in the fields.

### Test 4: Member opens an Admin URL directly

1. Log in as `member` / `MemberDemo123!`.
2. **Expected:** the dashboard shows "You are logged in as member" and the profile for gamertag **WolfPackGamer**. The navbar has **no** Admin link.
3. Type <http://localhost:8000/admin.php> into the address bar and press Enter.
4. **Expected:** "You do not have permission to view this page." and no account list.
   In DevTools → Network, the `admin.php` request has status **403**.
5. Log out.

### Test 5: Logged-out visitor opens an Admin URL

1. While logged out, open <http://localhost:8000/admin.php>.
2. **Expected:** you are redirected to the login page.

### Test 6: Member management (Week 2)

Use <http://localhost/tru-gaming-club/>.

1. Log in as `admin`. Click **Members**. **Expected:** Alex Admin and Morgan Member are listed.
2. Click **Add member** and press **Create member** with every field empty.
   **Expected:** "Please fix the highlighted fields." and a red message under each required field.
3. Fill in username `test_student`, password `TestPass123` (twice), real name, gamertag, email `bad-email`, program.
   Submit. **Expected:** only the email is flagged, and your other entries are still filled in.
4. Fix the email and submit. **Expected:** the new member's detail page with "Created member …".
5. Click **Edit**, change the gamertag, leave the password blank, and save. **Expected:** "Saved changes to …" and the new gamertag.
6. Click **Delete**. **Expected:** the confirmation page names the login account `test_student` and says 0 registrations.
   Click **Cancel**: nothing is deleted. Click **Delete** again, then **Delete member and login account**.
   **Expected:** back on the list with "Deleted …", and `test_student` is gone.
7. Log out and try logging in as `test_student`. **Expected:** "Invalid username or password."
8. Open your own row (Alex Admin) → **Edit**. **Expected:** the Role box is greyed out. **Delete** says you can't delete your own account.
9. Log in as `member` and open <http://localhost/tru-gaming-club/members.php> and
   <http://localhost/tru-gaming-club/member_create.php>. **Expected:** "You do not have permission to view this page." (403), and no Members link in the navbar.

### Test 7: Event management

Use <http://localhost/tru-gaming-club/>.

1. Log in as `admin`. Click **Events**, then **Add event**, and press **Create event** with everything empty.
   **Expected:** a red message under each field.
2. Fill in every field with **Max players** set to `0`. **Expected:** only Max players is flagged, and your other entries are kept.
   Try a date in the past. **Expected:** "Event date must be in the future."
3. Enter a future date and `16` players, then create it. **Expected:** the event page with "Created event …" and "0 registered of 16 spots".
4. Click **Edit**, check that the date picker shows the saved date and time, change the game and location, and save. **Expected:** "Saved changes to …".
5. Log out and log in as `member`. Open **Events**. **Expected:** the event is listed and **View** works, but there's no Add, Edit, or Delete button.
6. As `member`, open <http://localhost/tru-gaming-club/event_create.php>, then `event_edit.php?id=N` and `event_delete.php?id=N`
   using the event's number from the address bar. **Expected:** "You do not have permission to view this page." (403) each time.
7. Log back in as `admin`, open the event, and click **Delete**. **Expected:** the page says no registrations will be removed and members are not deleted.
   Click **Cancel**: the event is still there. Click **Delete** → **Delete event**. **Expected:** back on the list with "Deleted event …".

### Test 8: Event registration

Use <http://localhost/tru-gaming-club/>. As `admin`, first add an event with a future date and **Max players** `2`.
(The app won't let you create a past event, so the "registration is closed" case can't be set up in the browser.)

1. Log in as `member`, open the future event. **Expected:** "0 registered of 2 spots (2 left)", "You are not registered yet.", and a **Register** button.
2. Click **Register**. **Expected:** green "You are registered for …", the status changes to **Registered**, "(1 left)", and the button is gone.
3. Reload the page (F5), then log out and back in. **Expected:** still **Registered**, and the green message doesn't come back.
4. Press the browser **Back** button to the page with the Register button and click it again. **Expected:** "You are already registered for this event." and still "(1 left)".
5. Log in as `admin`, open the same event, and click **Register**. **Expected:** "(0 left)", a red **Full** badge, and both names listed under **Registered members**.
6. As `member`, reload the event. **Expected:** **Full** badge, no names of other members.
7. As `admin`, click **Edit** and set **Max players** to `1`. **Expected:** "2 members are already registered, so max players can't be lower than that."
8. Clean up: **Delete** the test event. The confirmation page says its 2 registrations will be removed.

### Test 9: Live event search

Use <http://localhost/tru-gaming-club/> with at least two events, e.g. one for Rocket League and one for Valorant.

1. Log in as `member`, open **Events**, and type `rock` in the search box. **Expected:** the table shrinks to matching events while you type, the page doesn't reload, and the address bar shows `?q=rock`. Only **View** buttons.
2. Type something that matches nothing, e.g. `zzzz`. **Expected:** `No events match "zzzz".` and no table.
3. Clear the box (the ✕ or Backspace). **Expected:** all events come back.
4. Search for a game title, reload the page (F5). **Expected:** the same search and results are still there.
5. Log in as `admin` and repeat step 1. **Expected:** the results also have **Edit** and **Delete** buttons.
6. With the Events page open, log out in a second tab, then type in the first tab. **Expected:** a red "Your session has ended" message with a **Log in** link.

### Test 10: Dashboards

Use <http://localhost/tru-gaming-club/>.

1. Log in as `admin`. **Expected:** three tiles (Members, Upcoming events, Registrations for upcoming events) with numbers,
   **Add member** / **Add event** / **Admin area** buttons, and your profile card. Click the **Members** tile: it opens the member list.
2. Add an event with a future date (Events → Add event), go back to the dashboard. **Expected:** **Upcoming events** went up by 1.
3. Log in as `member`. **Expected:** "My upcoming registrations" and "Upcoming events" lists, no tiles, no Members/Admin links.
   With no registrations yet: "You haven't registered for any upcoming events yet."
4. Click the event in **Upcoming events**, press **Register**, then go back to the dashboard (navbar brand).
   **Expected:** the event now appears under **My upcoming registrations**, and in the upcoming list it has a green **Registered** badge.
5. Make the browser window narrow (or use DevTools' device toolbar, e.g. iPhone 12). **Expected:** everything is in one column,
   the profile card moves below the lists, the navbar wraps neatly, and there is no sideways scrolling.

## Demo sequence (about 5 minutes)

A suggested order for presenting the project at <http://localhost/tru-gaming-club/>:

1. **Login and roles.** Log in as `member`, show the Member dashboard and that the navbar has only **Events**.
   Type `/tru-gaming-club/admin.php` in the address bar: **403**. Log out.
2. **Admin dashboard.** Log in as `admin`: point out the three live counts and the profile card.
3. **Member CRUD.** Click the **Members** tile → **Add member**. Submit an empty form to show server-side validation,
   then create `demo_student`. Show its detail page and **Edit**.
4. **Event CRUD.** Back on the dashboard, click **Add event**, create an event with a future date and **Max players** `2`.
   The **Upcoming events** count on the dashboard goes up.
5. **Search.** On **Events**, type part of the game title and show the table filtering live without a reload.
6. **Registration.** Log out, log in as `member`, open the event from **Upcoming events**, and **Register**.
   Show "(1 left)" and the event under **My upcoming registrations** on the dashboard.
7. **Back to Admin.** Log in as `admin`: **Registrations for upcoming events** went up, and the event page lists who registered.
8. **Clean up.** Delete the demo event (the confirmation explains its registration is removed too) and `demo_student`.
