# TRU Gaming Club Management Portal

COMP 3540 final project. Built with plain PHP (PDO), MySQL, Bootstrap 5, HTML, and vanilla JavaScript.

**Week 1 (this version):** database schema, demo accounts, login/logout, and server-side role checks.
Member CRUD, event CRUD, and event registration come in later weeks.

## Project layout

```
public/           Web root: the only folder the browser can reach
  index.php       Sends you to the dashboard or the login page
  login.php       Login form and login handling
  dashboard.php   Protected landing page (any logged-in user)
  admin.php       Admin-only page (role check on the server)
  logout.php      Ends the session (POST only)
includes/         Shared PHP code, not reachable from the browser
  db.php          PDO connection, reads settings from .env
  auth.php        Sessions, require_login(), require_role(), CSRF helpers
  header.php      Shared page header and navbar
  footer.php      Shared page footer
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

XAMPP's **phpMyAdmin** (<http://localhost/phpmyadmin/>) does **not** connect to this server.
It uses XAMPP's own MySQL socket (`/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock`). While
XAMPP's MySQL is stopped, phpMyAdmin shows `mysqli::real_connect(): (HY000/2002): No such file or directory`.
To look at the app's data, use the Homebrew client:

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
