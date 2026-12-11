# FIXES.md — druvx13 FluxBB fork: uploads, modernization & hardening

This document records changes made in the substantially modified
druvx13/fluxbb codebase (repository:
<https://github.com/druvx13/fluxbb>). The upstream revision
`3f1734f` ("Add escape") is a historical starting point only; this fork
has since diverged substantially. This document groups changes for that
delivery by area, with before/after snippets for important changes. The forum's
public behaviour, features and URLs are unchanged by default; the two
optional settings (private upload storage, CSP override) are opt-in.

Test results for everything below: **76/76 end-to-end checks PASS on PHP
8.1.34, 8.2.32, 8.3.9 and 8.4.23**, with `error_reporting(E_ALL)` and an
**empty PHP error log** (no warnings, notices or deprecations). See
TESTPLAN.md.

---

## PART 1 — Uploads and file access on restrictive hosts

### F1. Root cause of the 500/403 on uploaded-file access (DEFECT FIXED)

`img/members/.htaccess` shipped with **every** directive class that a
restrictive shared host forbids. With `AllowOverride` limited (or on hosts
that parse but reject these directives), Apache answers
**500 Internal Server Error** for *every* request below `img/members/`:

```apache
# OLD — img/members/.htaccess (crashes on restrictive hosts)
<IfModule mod_autoindex.c>
    Options -Indexes                 # needs AllowOverride Indexes
</IfModule>
<IfModule mod_cgi.c>
    Options -ExecCGI                 # needs AllowOverride Options
</IfModule>
<IfModule mod_php7.c>
    php_flag engine 0                # needs AllowOverride Options/PHP
</IfModule>
<IfModule mod_mime.c>
    RemoveHandler .php .phtml ...    # needs AllowOverride FileInfo
    AddType text/plain .php ...
</IfModule>
SetHandler default-handler           # bare directive, needs FileInfo
<IfModule mod_rewrite.c>
    RewriteEngine On                 # needs FileInfo + FollowSymLinks
    RewriteRule .* nofile.gif [L]
</IfModule>
```

**Fix:** the file now contains **no active directives** — only
documentation plus the old directives kept as comments an administrator
can re-enable block-by-block on a capable host. Since protection no longer
depends on `.htaccess` (see F2–F6), the forum now also runs correctly with
`AllowOverride None`.

The same treatment was applied to:

* `cache/.htaccess` — old content was `Require all denied` + Apache 2.2
  fallback (`Order Allow,Deny`), which 500s on hosts that restrict the
  AuthConfig override category. Now comments-only; the PHP-level
  replacement is F7.
* `.dist.htaccess` (the root template) — old content used
  `Header always set ... "expr=..."` (needs Apache 2.4.10+ **and**
  `AllowOverride FileInfo`), `Options -Indexes`, `ServerSignature` and
  `Header unset X-Powered-By`. All are now commented out with
  instructions; the security headers are sent by PHP instead (F12).

### F2. Application-level file serving: `upfiles.php?action=download` (NEW)

The old code had **no** way to serve an upload through PHP; files were
only reachable as direct static URLs, so the only protection was the
`.htaccess`. A read-only download action was added to `upfiles.php`
(`upf_download_file()` + `upf_send_file()`):

* **Validation before any filesystem call**: `uid` must be an integer ≥ 2,
  `file` must match `%^([\w-]+)\.(\w+)$%D` — this rejects directory
  components, traversal (`../`, `%2F`-encoded or not — PHP decodes before
  the pattern runs), null bytes and control characters outright; the
  extension is checked against the blacklist.
* **Containment**: `realpath()` of the resolved file must sit inside
  `realpath()` of the owner's storage directory — symlink escapes and
  planted files outside the tree are refused with 404.
* **Never executable, never sniffed wrong**: the stored bytes are sniffed
  with `finfo`; the file is displayed inline only when the sniffed MIME
  type matches a small per-extension allowlist (images, audio, video,
  text). Everything else — and anything that could be executable — is
  delivered as `application/octet-stream` with
  `Content-Disposition: attachment`.
* **Hardened response**: `Content-Length`, `X-Content-Type-Options:
  nosniff`, `Content-Security-Policy: sandbox; default-src 'none'`,
  `X-Frame-Options: DENY`, `Cache-Control: private`.
* **Chunked streaming**: 8 KiB `fread()` loop, never loading the file
  into memory; output buffering is discarded before sending.
* **Authorization**: mirrors classic static-file behaviour — anyone who
  may read the board (guests included, when the board is readable for
  them) may fetch a *published* file; managing/deleting still requires
  the owner or an admin. No CSRF token (read-only, embedded in posts).

Test evidence (PHP built-in server, i.e. `.htaccess` completely ignored):
download 200 with `Content-Type: image/png` + `Content-Disposition:
inline; filename="test.png"` + nosniff + sandbox CSP, bytes identical to
the upload; `../config.php`, `..%2F..%2Finclude%2Fconfig.php`,
`../../fluxbb.sqlite`, `%00config.php` and unknown names all rejected.

### F3. Directory listing blocked without `Options -Indexes`

`upfiles.php` now drops an `index.html` guard into every per-user storage
directory it creates:

```php
// NEW — in upfiles.php, after upf_ensure_dir()
if (! upf_private_mode() && ! is_file($upf_dir . 'index.html')) {
    file_put_contents($upf_dir . 'index.html',
        '<html><head><title>.</title></head><body>.</body></html>');
}
```

`img/members/index.html` and `cache/index.html` guard files are shipped
(`.gitignore` updated). Verified: requesting the directory yields the
57-byte guard page and leaks no file names, with no `.htaccess honoured.

### F4. Upload validation hardened (finfo MIME sniffing)

`include/upload.php` (`upfClass::loadFile()`) gained a sniffing step
**in addition to** the existing extension blacklist, per-group extension
whitelist, `isUnsafeContent()` byte scan and `getimagesize()` checks:

```php
// NEW — after the image-family detection in loadFile()
if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    ...
    if (isset($this->scriptMimes[$mime])) {         // text/x-php, text/html,
        $this->error = 'Bad file content';          // application/x-httpd-php, ...
        return false;
    }
    if (true === $this->fileAsImage && '' !== $mime
        && 0 !== strpos($mime, 'image/')) {         // "image" must sniff as image
        $this->error = 'Bad file content';
        return false;
    }
}
```

Verified: `evil.php`, `evil.phtml` rejected by the extension blacklist;
a `fake.png` containing `<?php echo "pwn"; ?>` rejected by content
(*both* the byte scan and the new finfo step catch it).

### F5. Private upload storage outside the webroot (NEW, opt-in)

Two storage layouts now exist (helpers in `include/upload.php`:
`upf_private_mode()`, `upf_base_dir()`, `upf_user_dir()`,
`upf_ensure_dir()`, `upf_url_for()`, `upf_mini_url_for()`,
`upf_display_name()`, `upf_admin_prefix()`, `upf_admin_fs_path()`):

1. **Classic (default)** — files in `img/members/<uid>/`, direct URLs,
   existing posts keep working unchanged.
2. **Private** — define `PUN_UPFILES_DIR` (absolute path outside the
   webroot) in `include/config.php`; new uploads are stored there under
   an unguessable name (`bin2hex(random_bytes(6)) . '-' . name.ext`),
   and the URL returned to the editor is
   `upfiles.php?action=download&uid=<uid>&file=<name>` (served by F2,
   with the original display name preserved in `Content-Disposition`).
   Already-published links are untouched (files are never moved).

All call sites were migrated off hardcoded `img/members` paths:
`upfiles.php` (upload, delete, listing, thumbnails, storage size) and
`plugins/AP_Upload.php` (admin listing, admin delete, thumbnail
regeneration, links). The admin plugin now uses storage-mode-aware
identifiers (`img/members/…` vs an `@upfiles/…` alias) resolved through
`upf_admin_fs_path()`, which fails closed for foreign identifiers.

Verified end-to-end: private-mode upload stored as
`8e4ab15a3d33-test.png` in the outside-webroot directory, URL routed
through `upfiles.php`, image served inline with the original
`filename="test.png"`, bytes identical, and **no image bytes reachable
at any direct URL** under the webroot.

### F6. Delete-flow search marker made storage-mode aware

`upfiles.php`'s "file still used in posts?" check builds a marker of the
file URL to search for in post texts:

```php
// OLD
$like = '/' . $upf_dir . $fileName;             // always img/members
// NEW
$like = upf_private_mode()
    ? 'upfiles.php?action=download&uid=' . $id . '&file=' . $fileName
    : '/img/members/' . $id . '/' . $fileName;
```

### F7. `cache/` contents can no longer be disclosed

Every cache file generator in `include/cache.php` now writes
`if (!defined('PUN')) exit;` as its first statement (config, bans,
censoring, stopwords, users info, admins, quick jump, smilies, …).
Previously only the quick-jump cache had the guard, so on a host where
`Require all denied` 500s (or is ignored) a direct request to
`cache/cache_config.php` printed the board's configuration array as
source. Now a direct request executes nothing.

---

## PART 2 — PHP 8.1–8.4 modernization

### M1. `error_reporting(E_ALL)` instead of `E_ALL ^ E_NOTICE`

```php
// OLD — include/common.php
error_reporting(E_ALL ^ E_NOTICE);
// NEW
error_reporting(E_ALL);
```

Hiding notices was a crutch for third-party code; with it removed, the
full E2E suite (install, upload, download, posting, admin, private
mode) runs with an **empty log on 8.1–8.4**, which is the actual proof
that no warnings/notices/deprecations occur.

### M2. Deprecated/removed functions and implicit nullable — verified clean

A parser-based audit (`scripts/modernization_check.py`) plus the runtime
behaviour under 8.4 with `E_ALL` found **zero** remaining occurrences of
`each()`, `create_function()`, `ereg*()`, `split()`, `strftime()`,
`utf8_encode()/utf8_decode()`, `money_format()`, `mhash*()`,
`get_magic_quotes*()`, `FILTER_SANITIZE_STRING`,
`date_sunrise()/date_sunset()`, `${var}` string interpolation, or
implicitly-nullable parameters (`Type $x = null` without `?Type`,
deprecated in 8.4). Upstream had already cleaned these; the important
part is that this delivery **adds none** and proves the absence
mechanically.

### M3. `declare(strict_types=1)` — deliberate, scoped decision

Added **only to the two new files** (`include/security_headers.php`,
`include/audit_log.php`), which are written strictly-typed end to end.
It was **intentionally not** added to existing files: the codebase
passes DB-returned numeric strings (e.g. `$pun_user['id']`) into `int`
parameters throughout, which weak mode coerces and strict mode would turn
into fatal `TypeError`s — a behaviour change, not a modernization.

### M4. Type declarations

New/rewritten code is fully typed (parameter and return types, explicit
`?Type` nullables, `void` returns). Examples:
`upf_send_file(string $path, string $ext, string $display_name): void`,
`upf_download_file(): void`, `upf_base_dir(): string`,
`audit_log(string $action, string $target = ''): void`,
`forum_send_security_headers(): void`, `setFileName(string $name)`.

### M5. Escaping upgrade: `ENT_SUBSTITUTE`

`pun_htmlspecialchars()` is the single escaping helper used across all
templates; it now never returns an empty string on invalid UTF-8:

```php
// OLD
return is_string($str) ? htmlspecialchars($str, ENT_QUOTES, 'UTF-8') : '';
// NEW
return is_string($str) ? htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
```

### M6. Security-purpose hashing moved off SHA-1/MD5 (compatibility preserved)

* `forum_hmac()` (cookie/token integrity): `hash_hmac('sha1', …)` →
  `hash_hmac('sha256', …)`. **Impact: every user re-logs-in once** after
  the upgrade (cookies are re-issued at the next login anyway); a
  one-time re-login also rotates out any stolen pre-upgrade cookie.
* `csrf_hash()` token composition: `pun_hash(…)` (SHA-1) →
  `hash('sha256', …)`. **Impact: forms rendered before the upgrade fail
  CSRF once; a page reload fixes it.**
* `pun_hash()` itself is deliberately **unchanged**: it is the verifier
  for pre-1.5.10.78 SHA-1 passwords in `forum_password_verify()` —
  changing it would lock out legacy users. It is no longer used for any
  new token.
* Passwords: new registrations and installs already use
  `password_hash(PASSWORD_DEFAULT)` (bcrypt). The rehash-on-login
  migration (upstream, `login.php` + `forum_password_verify()` returning
  `2|3` for legacy formats) is preserved and verified: a planted
  `sha1(password . salt1)` hash logged in and was rehashed to
  `$2y$12$…` (bcrypt) automatically.

### M7. Session/cookie hardening (FluxBB's cookie-based session)

`forum_setcookie()` now marks the auth cookie `Secure` automatically
whenever the request arrives over HTTPS, even if `$cookie_secure` is
still `0` in `config.php` (a common misconfiguration). HTTP requests keep
using the configured value. `HttpOnly` and `SameSite` (Lax default) were
already set upstream; the login flow re-issues the cookie value on
every login (session rotation) and logout clears it.

---

## PART 3 — Security hardening

### S1. Central security headers from PHP (NEW: `include/security_headers.php`)

Sent for every response from `include/common.php` right after output
buffering starts — deliberately **not** from `.htaccess`, which is the
thing that crashes on the target host:

* `X-Frame-Options: deny` (or `FORUM_FRAME_OPTIONS` from config.php when
  it matches `^(allow-from|deny|sameorigin)`; an invalid configured
  value now falls back to `deny` instead of removing the header)
* `X-Content-Type-Options: nosniff`
* `Referrer-Policy: strict-origin-when-cross-origin`
* `Permissions-Policy: accelerometer=(),…,camera=(),…,geolocation=(),…`
  (same policy the old `.dist.htaccess` shipped)
* `Content-Security-Policy`:
  `default-src 'self'; img-src * data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; font-src 'self' data:; connect-src 'self'; media-src *; object-src 'none'; frame-src http: https:; child-src http: https:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`
  — inline scripts/styles stay allowed because the forum's templates,
  editor and popups use them; plugins/objects, foreign framing, foreign
  form posts and foreign base URIs are blocked. A board can override
  the whole policy with `define('FORUM_CSP', '…')` in `config.php`.
* `Strict-Transport-Security: max-age=31536000` — only on HTTPS
  responses (`get_current_protocol()`), never on HTTP.

`header.php`'s old XFO block was removed (now centralized); the
download handler replaces CSP with `sandbox; default-src 'none'` per
response as required.

### S2. Audit logging (NEW: `include/audit_log.php`)

`audit_log($action, $target)` writes actor, action, target, a salted
SHA-256 hash of the IP, a salted SHA-256 hash of the user agent and a
timestamp into a lazily-created `audit_log` table (no `db_update.php`
run needed). Raw IP addresses are never stored. Failures are swallowed —
auditing can never take the forum down. Hooked at:

`login`, `login_fail`, `logout` (login.php), `password_change`,
`email_change` (profile.php), `post_new` (post.php), `post_edit`
(edit.php), `post_delete` (delete.php), `upload`, `file_delete`
(upfiles.php), `admin_plugin` (admin_loader.php — every admin plugin
form submission, including rejected ones), `ban_add`/`ban_delete`
(admin_bans.php, admin_users.php), `admin_options`,
`users_delete` (admin_users.php).

### S3. CSRF, SQL — verified, not rewritten

CSRF via `confirm_referrer()` / `csrf_hash()` (now SHA-256, compared
with `hash_equals()`) is enforced on login, upload, posting and admin
forms — verified by forged-token tests that were all rejected. All SQL
goes through the existing `$db->query()` layer with `$db->escape()` on
every dynamic value; the new code uses the same layer (and a prepared
statement where the layer made it natural).

### S4. Error handling

`display_errors=0` / `log_errors=1` were already set in
`include/common.php`; with M1 the reports now include notices. The
config template written by `install.php` gains commented
`error_reporting`/`ini_set('error_log', …)` lines (see INSTALL.md) so
an admin can direct the log to a file on hosts without a global PHP
error log.

### S5. Security addon removed completely (at the board owner's request)

**Symptom:** right after a clean install, logging in as the
administrator failed with *"Your browser didn't transfer service data."*
on a normal browser.

**History:** the cause was `security_test_browser()` in the fork's
bundled security addons, which demanded an `Origin` header and a
non-`*/*` `Accept` header — both legitimately missing from real logins
(older Safari, WebViews, privacy extensions, carrier/data-saver proxies,
host-side mod_security and edge proxies strip them). A first fix relaxed
the check to the three headers every real browser sends, but the board
owner's hosting still stripped one of them, and the login kept failing.
Since this is a **single-user personal site that will not be indexed**,
the owner asked for the security checking to be removed entirely — which
also removes the whole class of false-positive blockers (form keys,
minimum form age, IP binding, math captcha).

**Removed files (7):** `addons/security_for_login.php`,
`addons/security_for_post.php`, `addons/security_for_register.php`
(the addon loader in `include/addons.php` scans `addons/`, so deleting
the files deactivates the machinery cleanly), `include/security.php`
(their shared library — nothing else references it),
`lang/English/security.php`, `lang/Russian/security.php`,
`lang/French/security.php`, plus the `sec_of_*` entries in the
`db_update.php` utf8mb4 conversion list.

**Kept** (invisible for a legitimate user — none of these can lock the
owner out): bcrypt/argon2 password hashing with automatic legacy-hash
migration, CSRF tokens on every state-changing form, the upload
hardening (validation, MIME sniffing, safe serving through
`upfiles.php`), the PHP-sent security headers (CSP, `X-Frame-Options`,
`X-Content-Type-Options`, …) and the audit log. Leftover `sec_of_*`
tables and `o_sec_of_*` config rows on boards that ran the fork before
simply become unused data.

**Verified (E2E sections 13 and 18):** login works with no `Origin`
header, with no `Accept-Language` header, and with a bare curl-style
`Accept: */*` — the exact scenarios the addon used to reject; no
`form_key` is issued on the login or posting forms; 5 rapid login form
fetches produce no captcha; the packaged tree contains no addon files;
posting, uploading, admin pages, password migration and the audit log
all still work.

---

## PART 4 — Features added on the owner's request

### F8. Code highlighting, language detection, copy button (NEW)

Every code box (`[code]…[/code]`) is now highlighted by **highlight.js
v11.12.0** (BSD-3-Clause), bundled locally in `js/hljs.min.js` — no CDN,
works on restrictive hosts. The GitHub theme ships as
`style/hljs-theme.css`.

* `[code=php]…[/code]` renders `<code class="language-php">` and is
  highlighted with that language. The language argument is validated to
  `[a-z0-9+#._-]{1,30}`; anything else (quotes, spaces, payloads such as
  `[code=javascript onload=alert(1)]`) degrades to a **plain** code
  block — nothing user-supplied reaches the HTML.
* Plain `[code]` is **auto-detected**: `js/codeblocks.js` calls
  `hljs.highlightAuto()` and shows the detected language in a new bar
  on top of the box.
* The same bar carries a **copy button** (SVG icon, no external
  library) that copies the code via the async clipboard API with an
  `execCommand` fallback for plain-HTTP hosts.
* A new `extract_code_blocks()` in `include/parser.php` replaces the
  plain `[code]` extraction, so the language survives preparse → store
  → render; the old `extract_blocks()` remains untouched for other
  uses.
* Styles load on every page (`header.php`); the scripts are registered
  through the fork's `$page_js` mechanism only on pages that actually
  render a code block.

### F9. Full BBCode set + admin management (AP_BBCodes.php, NEW)

New tags, each individually switchable in the admin panel
(**Admin → Plugins → BBCode tags**): `sup`, `sub`, `mark`, `kbd`,
`strike`, `left`, `font` (whitelisted families), `bg` (validated
colours), `abbr`, `acronym`, `table`/`tr`/`th`/`td` (nestable),
`video`, `audio`, `youtube` (bare ID or full link; embeds through the
privacy-friendly `youtube-nocookie.com`).

Every argument is validated before it reaches HTML: colours use the
same pattern as `[color]`, font names are matched against a fixed
whitelist, YouTube IDs are reduced to `[a-z0-9_-]{11}`, media URLs must
be plain `http(s)/ftp(s)` URLs — the same trust level as the fork's
`[img]`. Disabling a tag makes it literal text (posts keep their
content). Toggles are config rows `o_bbcode_<tag>`; no `db_update.php`
run is needed and nothing is written unless the admin changes
something.

### F10. Administrator uploads unrestricted (owner's request)

Administrators (group 1) upload **without any forum-side restriction**:
no size limit, no extension whitelist/blacklist, no MIME sniffing, no
content scan, no automatic image resizing, and files with blacklisted
extensions can be deleted again (and stay downloadable in private
mode, where they are served as attachments with `X-Content-Type-
Options`). The upload page shows the host's actual PHP limits.

Two honest caveats: (1) the **host's** `upload_max_filesize` /
`post_max_size` still apply — the forum cannot lift those; (2) an
administrator account that can upload `.php` files into the webroot
controls the site — that is the accepted trade-off of a single-user
personal site. Regular members keep every restriction (E2E-verified:
member uploads of `evil.php`, `evil.phtml`, a fake `.png` and an
oversize file are all still rejected).

### F11. Help page documents the full BBCode set

`help.php` and `lang/{English,Russian,French}/help.php` now document
every tag: the extended set from F9, the fork tags that were never
documented (`ins`, `del`, `em`, `h`, `hr`, `mono`, `left`, `right`,
`center`, `justify`, `spoiler`, `imgl`/`imgr` float), the code
highlighting behaviour from F8 (with live, highlighted examples), plus
tables and media sections. The editor's toolbar icons are unchanged,
as requested.

---

## PART 5 — Host profile adaptation + owner-requested changes

The owner ran a full diagnostic on a sibling account of the same shared
host (PHP 8.4.28, litespeed behind a Cloudflare → nginx tier, 67
disabled PHP functions, 20M/30M upload limits, open_basedir, HTTPS).
This part adapts the package to exactly those values.

### H1. Real client IP behind the reverse-proxy tier

On this host every request reaches PHP with a **loopback** REMOTE_ADDR
(the proxy runs locally); the real client IP is in `CF-Connecting-IP`
or `X-Real-IP`, as the diagnostic notes. Without handling this, every
visitor would share the proxy's IP — bans, the online list, the audit
log and the IP-bound CSRF tokens would all be useless.

`forum_behind_reverse_proxy()` (new, `include/functions.php`) detects
the tier automatically: a request whose immediate peer is a loopback
address came through the local proxy, and a remote attacker can never
connect from loopback, so the forwarding headers cannot be spoofed by a
direct connection. Hosts whose proxy is not on loopback can still
define `FORUM_BEHIND_REVERSE_PROXY` as before. `get_remote_address()`
now prefers `CF-Connecting-IP`, then `X-Real-IP`, then the first
`X-Forwarded-For` entry — each validated with `filter_var()` (IPv4 and
IPv6) and ignored when malformed. `get_current_protocol()` honours
`X-Forwarded-Proto` on the same tier, so HTTPS is detected even when
TLS is terminated at the proxy. Verified by 17 unit checks including
the spoofing cases (headers ignored when the peer is public) and by
E2E: a ban on the real IP hits guests through both headers.

### H2. Disabled functions (set_time_limit and friends)

The host blocks 67 functions, among them `set_time_limit` and `sleep`.
A disabled function is a **fatal** "Call to undefined function" error
in PHP 8 — the `@` operator does not suppress it. The forum called
`set_time_limit()` in eight places (installer, updater, forum/category
/user deletion, maintenance, profile). Every call is now guarded with
`function_exists()`; the host's 60-second execution cap applies where
the guard skips. The rest of the disabled list was audited
(`exec`/`system`/`proc_*`/`popen`/`shell_exec`, `getallheaders`,
`disk_total_space`, `symlink`, `escapeshellcmd`, `curl_multi_exec`,
`apache_*`, `posix_*`, `socket_*`, …): the forum calls none of them.
Imagick is not installed on the host — the upload module already falls
back to GD. The whole E2E suite was re-run under the host's exact
`disable_functions` list (see TESTPLAN.md, host profile run).

### H3. Session and cookie flags per the diagnostic's security notes

The host's PHP leaves `session.cookie_httponly`,
`session.cookie_secure` and `session.cookie_samesite` at insecure
defaults and the report asks the application to fix them. The forum's
own cookies were already hardened (`forum_setcookie()`: HttpOnly,
SameSite=Lax, Secure on every HTTPS request). The one place that
starts a **PHP** session (`db_update.php`) now sets the three flags
with `ini_set()` before `session_start()`. The installer additionally
writes `$cookie_secure = 1` into config.php when the board is installed
over HTTPS, matching the always-HTTPS host.

### H4. Unguessable SQLite database file name

With no `.htaccess` support (see H5) the SQLite file inside the web
root would be downloadable as a static file to anyone who guesses its
name. The installer now pre-fills `fluxbb-<8 random hex>.sqlite` (and
generates such a name when the field is submitted empty), so a fresh
install is not guessable. **For the existing installation** see
INSTALL.md §8 — a two-line rename that should be applied once.

### H5. .htaccess files removed completely (owner's request)

`.dist.htaccess`, `cache/.htaccess` and `img/members/.htaccess` are
deleted; the package ships **no** `.htaccess` file at all. Nothing is
lost: on this host they never worked (`AllowOverride` is off), and
every protection they used to hint at is already implemented in PHP —
security headers (S1), directory-listing guards via `index.html` (F3),
application-level upload serving and validation (F2, F4). The upload
blacklist still rejects uploading a `.htaccess` file itself. The
"Internal Server Error" the owner saw after deleting the files by FTP
was host-side (stale handler cache); an installation without any
`.htaccess` file cannot trigger directive errors.

### H6. Code boxes: white background across the whole block

The highlight.js theme only paints the `<code>` element itself, so the
white background stopped where the last code line ended instead of
covering the whole box. `style/codeblocks.css` now gives the entire
`.codebox` (bar included) the white background, plus a baseline dark
text colour so code stays readable in dark styles even before
JavaScript loads.

---

## Files changed

Modified (32): `.gitignore`, `admin_bans.php`, `admin_categories.php`,
`admin_forums.php`, `admin_loader.php`, `admin_maintenance.php`,
`admin_options.php`, `admin_users.php`, `cache/index.html`,
`db_update.php`, `delete.php`, `edit.php`, `header.php`, `help.php`,
`include/cache.php`, `include/common.php`, `include/functions.php`,
`include/parser.php`, `include/upload.php`, `install.php`,
`lang/English/help.php`, `lang/English/upload.php`, `lang/French/help.php`,
`lang/French/upload.php`, `lang/Russian/help.php`, `lang/Russian/upload.php`,
`login.php`, `plugins/AP_Upload.php`, `post.php`, `profile.php`,
`readme.md`, `upfiles.php`.

Modified (CSS/JS): `style/codeblocks.css`.

Added (11): `include/security_headers.php`, `include/audit_log.php`,
`img/members/index.html`, `js/hljs.min.js` (bundled highlight.js
v11.12.0, BSD-3-Clause), `js/codeblocks.js`, `style/hljs-theme.css`,
`style/codeblocks.css`, `plugins/AP_BBCodes.php`,
`lang/English/admin_plugin_bbcodes.php`,
`lang/French/admin_plugin_bbcodes.php`,
`lang/Russian/admin_plugin_bbcodes.php`.

Deleted (10): the fork's security addon files (see S5) and, per the
owner's request, `.dist.htaccess`, `cache/.htaccess`,
`img/members/.htaccess`.
