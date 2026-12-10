# INSTALL.md — Installing FluxBB by Visman on a restrictive shared host

This guide covers installing the forum on a shared host where `.htaccess`
files are ignored (`AllowOverride None`) or restricted, which is exactly the
environment where the previous release crashed with **500 Internal Server
Error** as soon as a user accessed an uploaded file.

Requirements:

* PHP **8.1 – 8.4** (also runs on 7.2+, but 8.1+ is what this release is
  tested against). The `fileinfo`, `mbstring` and `gd` (or `imagick`)
  extensions are recommended; `fileinfo` is used for upload/download
  content sniffing and ships enabled in every standard PHP build.
* A database: MySQL 5.5.3+ / MariaDB, PostgreSQL, or SQLite 3.
* **No `.htaccess support is required.** All protection the old
  `.htaccess` files provided is now enforced by the PHP code.

---

## 1. Standard installation (classic upload storage)

1. Upload the contents of this package to your web directory (for this
   guide: `public_html/forum/`).
2. Give the web server write access to `cache/`, `img/avatars/` and
   `img/members/` (e.g. `chmod 755` and owner `www-data`, or `chmod 777`
   if your host only supports that — many shared hosts pre-configure
   this).
3. Open `http://your.example/forum/install.php` in a browser and follow
   the installer: choose the database type, fill in the administrator
   account, board title and **base URL**.
4. After the installer finishes, **delete `install.php`** (the installer
   itself offers to lock the installation).
5. Set `include/config.php` to read-only if you like
   (`chmod 444`) — it is only written by the installer.

Uploaded files are stored in `img/members/<user id>/` and linked directly.
This is the default and matches every previous release: existing posts,
attachments and avatars keep working without any change.

### Do you need a root `.htaccess`?

No. `.dist.htaccess` is a **template**: copy it to `.htaccess` only if you
want its optional extras, and then enable its commented blocks one at a
time (see the comments inside). If any block produces a 500 error, your
host does not allow that directive — leave it commented out. All security
headers are sent by PHP (`include/security_headers.php`) and directory
listing is blocked by `index.html` guard files, so the forum is fully
functional and protected with **no** `.htaccess at all.

## 2. Optional: private upload storage (outside the web root)

If your host lets you place directories above the web root, uploads can
be stored where the web server cannot reach them at all. New uploads are
then only accessible through `upfiles.php?action=download` (validated,
authorization-checked, sniffed and streamed by PHP).

1. Create a directory outside the web root, e.g.
   `/home/youraccount/upfiles/`, writable by the web server.
2. Edit `include/config.php` and add before the `define('PUN', 1);` line:

   ```php
   define('PUN_UPFILES_DIR', '/home/youraccount/upfiles/');
   ```

3. Done. New uploads now go to that directory under an unguessable name
   (`0123456789ab-report.pdf`), and the link inserted into posts is
   `upfiles.php?action=download&uid=<id>&file=<name>`. Downloading shows
   the original file name (`report.pdf`) in the browser.

Notes:

* Files uploaded **before** the switch are not moved; posts linking them
  keep working unchanged.
* If your host does not allow anything outside the web root, simply skip
  this section — the classic storage is protected by the application
  (upload validation + blacklist + MIME sniffing, `index.html` listing
  guards, `upfiles.php?action=download` as the safe serving path).
* Private mode makes downloads require the same access as reading the
  board; guests of a public board can still fetch published files (this
  matches how direct links behaved before).

## 3. Configuration reference (include/config.php)

The installer writes the standard settings. Additional optional lines:

```php
// Optional: store uploads outside the web root (see section 2).
// define('PUN_UPFILES_DIR', '/home/youraccount/upfiles/');

// Optional: override the Content-Security-Policy sent by
// include/security_headers.php (default keeps the forum fully working:
// inline scripts/styles of the editor are allowed, plugins/objects and
// foreign framing are not).
// define('FORUM_CSP', "default-src 'self'; ...");

// Optional: X-Frame-Options value ('deny', 'sameorigin' or
// 'allow-from <uri>'); anything invalid falls back to 'deny'.
// define('FORUM_FRAME_OPTIONS', 'deny');

// Recommended on production hosts without a global error log: send PHP
// errors to a file (display_errors is always 0 — errors are never shown
// to visitors). The file must be writable by the web server.
// ini_set('error_log', '/home/youraccount/logs/php-error.log');
```

Cookies: `$cookie_secure = 1` when the board runs on HTTPS only (the
auth cookie is additionally marked `Secure` automatically on every HTTPS
response, even if this is left at 0); `$cookie_samesite` may be `Strict`,
`Lax` (default) or `None`.

## 4. Troubleshooting

### "Your browser didn't transfer service data." when logging in

This message came from the fork's bundled security addon (browser-header
checks, one-time form keys, minimum form age, IP binding, math captcha).
**In this package the addon is removed completely** — there are no
header, timing or captcha conditions on the login at all. If you ever
see this message you are running an older package: upload the current
files (the ZIP never contains `include/config.php`, so your installation
is kept) and log in again. Login now depends only on username, password
and the CSRF token the form itself carries.

What still protects the board (all invisible to a legitimate user):
bcrypt/argon2 password hashing, CSRF tokens on every state-changing
form, hardened uploads (validation, MIME sniffing, safe serving), and
the PHP-sent security headers (CSP, `X-Frame-Options`, …).

### 500 / 403 on uploaded files

This is the defect this release fixes. If you are still seeing it:

1. **A leftover `.htaccess` from the old release is in `img/members/`**
   (or its parent directories). Replace it with the one shipped in this
   package — it contains only comments and cannot cause errors. Also
   check the forum root: if you copied `.dist.htaccess` to `.htaccess`
   earlier, either delete it or keep only the blocks your host accepts
   (the template's comments explain how to test them one by one).
2. **Check the host's error log.** A line such as
   `.../.htaccess: Options not allowed here` or
   `php_flag not allowed here` confirms a directive problem; remove that
   directive.
3. **File permissions.** If uploads fail with a "move failed"-style
   message but the forum itself works, `img/members/` (or your private
   `PUN_UPFILES_DIR`) is not writable by the web server.
4. **`upfiles.php` returns "Bad request"** for a download link: the link
   belongs to another storage mode (the file was uploaded before/after
   switching `PUN_UPFILES_DIR`), or the file no longer exists. The
   runtime download path never falls back to arbitrary paths by design.
5. **500 on `/cache/...` URLs only**: an old `cache/.htaccess` with
   `Require all denied` — replace it with the shipped comments-only file.
   The cache files themselves are guarded in PHP
   (`if (!defined('PUN')) exit;`).

## 5. After installing: quick security checklist

* Delete or lock `install.php` and `db_update.php` (db_update only after
  running it once when upgrading an existing board).
* Serve the board over HTTPS; HSTS is then sent automatically.
* Log in once as the administrator — the first login of every existing
  user re-issues their cookie (token algorithms were upgraded to SHA-256).
* Keep regular backups of `include/config.php`, the database, and your
  private upload directory if you use one.

## 6. Where the security features live

| Feature | Enforced in |
|---|---|
| Upload validation (extension blacklist/whitelist, MIME sniffing, size) | `include/upload.php` — **administrators are exempt** (see below) |
| Safe file serving, path validation, download headers | `upfiles.php` (`action=download`) |
| Directory-listing guards | `index.html` files in `img/members/`, `cache/`; auto-created per user |
| Security headers (CSP, XFO, nosniff, Referrer-Policy, Permissions-Policy, HSTS) | `include/security_headers.php` |
| CSRF tokens (`confirm_referrer`) | `include/functions.php` + every form |
| Password hashing + rehash-on-login for legacy hashes | `include/functions.php`, `login.php` |
| Audit log (login, uploads, moderation, admin actions) | `include/audit_log.php` (`audit_log` table) |

The fork's bundled security addon (browser-header checks, one-time form
keys, minimum form age, IP binding, math captcha) is **removed** in this
package at the owner's request — this board is a single-user personal
site, and the addon could lock the only user out (see FIXES.md S5).

## 7. Board features added in this package

### Code highlighting in posts

Every code box is highlighted automatically by **highlight.js v11.12.0**
(BSD-3-Clause), bundled locally (`js/hljs.min.js` + `style/hljs-theme.css`
— no CDN, nothing to configure). The language is auto-detected from the
code and shown in the top-left corner of the box; the button in the
top-right corner copies the code to the clipboard. To force a language,
write `[code=php]…[/code]` instead of `[code]…[/code]` (any name made of
letters, digits and `+ # . _ -` works; unknown names fall back to
automatic detection).

### Extended BBCode tags + admin management

New tags: `sup`, `sub`, `mark`, `kbd`, `strike`, `left`, `font`
(whitelisted families), `bg`, `abbr`, `acronym`, `table`/`tr`/`th`/`td`
(nestable), `video`, `audio`, `youtube`. All of them are documented with
examples on the board's **Help** page (English, Russian and French),
together with the fork tags that existed before but were not documented.
The posting toolbar is unchanged.

Manage them under **Admin → Plugins → BBCode tags** (AP_BBCodes): each
tag can be disabled, in which case it appears as plain text in posts.
No database update is needed — the settings are ordinary config rows.

### Administrator uploads without restrictions

Members upload under the group settings (allowed extensions, maximum
file size, storage quota — configured in Admin → Plugins → Upload mod).
**Administrators have no forum-side restrictions**: any file type, any
size, no MIME sniffing or content scanning, no automatic image
resizing. Two things to know:

1. The hosting account's PHP limits (`upload_max_filesize` /
   `post_max_size`) still apply to everyone — the forum cannot lift a
   host limit. The upload page shows these values for administrators.
2. An administrator who can upload `.php` files into the web space
   effectively controls the whole site. On a single-user personal
   board that is the accepted trade-off; keep the admin password
   strong. If you ever open the board to other users, demote their
   accounts — regular members keep all restrictions (verified by
   automated tests).

## 8. Host profile — the shared host this package is tuned for

The board was re-tuned against a full diagnostic of the hosting
environment (PHP 8.4, litespeed behind a Cloudflare → nginx → Apache
tier, HTTPS). Everything below is already handled by the code; this
section documents what was measured and what to keep in mind.

| Host value | Handling |
|---|---|
| Real client IP only in `CF-Connecting-IP` / `X-Real-IP` (REMOTE_ADDR is loopback) | Auto-detected; bans, online list, audit log and CSRF binding use the real IP |
| TLS terminated at the proxy (`X-Forwarded-Proto`) | HTTPS detection honours it; secure cookies and HSTS follow |
| `set_time_limit`, `sleep` + 65 more functions disabled | Guarded or unused; the forum runs the full user journey under the exact `disable_functions` list (see TESTPLAN) |
| `session.cookie_*` flags left at insecure defaults | The forum's cookies and its one PHP session are flagged HttpOnly / SameSite=Lax / Secure-on-HTTPS |
| `upload_max_filesize` 20M, `post_max_size` 30M | Shown to administrators on the upload page; members' limits are the group settings |
| `open_basedir` = htdocs + `/home/uploads` + `/home/tmp` + `/php_sessions` | Everything works inside htdocs; for private upload storage (outside the web root) use a directory under `/home/uploads/…` and see §5 |
| No `.htaccess` support (`AllowOverride` off) | **The package ships no `.htaccess` file at all** — all protections (headers, listing guards, file serving) are implemented in PHP |
| Imagick not installed | Upload image handling falls back to GD automatically |
| No cron, no shell, no background workers | The forum needs none of them |
| `mail()` available (sendmail) | Registration/notification emails work as before |

### One-time step for an existing installation: rename the database

Without `.htaccess` support, the SQLite file inside the web root could
be downloaded as a plain file by anyone who guesses its name. Fresh
installs now get a random name (`fluxbb-<8 hex>.sqlite`) automatically.
**Do this once on the existing site:**

1. Rename the database file in the forum root, e.g.
   `fluxbb.sqlite` → `fluxbb-1a2b3c4d.sqlite` (use your own random
   characters).
2. Open `include/config.php` and set
   `$db_name = 'fluxbb-1a2b3c4d.sqlite';` to the new name.

That is all — the forum picks up the new file on the next request.

### A note on the ".htaccess error" seen on the live site

This package contains no `.htaccess` files, so a directive error can
no longer originate from the forum. If the "Internal Server Error"
reappears after updating, it is served from a stale host-side handler
cache or another application in the account — clear the hosting
control panel's cache and contact the host if it persists.
