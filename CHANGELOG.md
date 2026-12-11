# CHANGELOG

Changes recorded for the druvx13-maintained FluxBB fork. The source notes
an upstream starting point at `3f1734f` ("Add escape"); this is historical
lineage only and does not imply current parity with that codebase.
Project repository: <https://github.com/druvx13/fluxbb>.

## [Unreleased] — host-safe uploads, PHP 8.1–8.4, security hardening

### Adaptation to the target host profile (owner's diagnostic)

The package was re-tuned to the values measured by the owner's host
diagnostic (PHP 8.4, Cloudflare → nginx → Apache tier, 67 disabled
functions, HTTPS, no .htaccess support).

* **Added: real client IP behind the reverse proxy.** When the request
  peer is a loopback address (the host's proxy tier), the forum now
  resolves the client from `CF-Connecting-IP`, `X-Real-IP` or
  `X-Forwarded-For` — validated, IPv4/IPv6 — so bans, the online list,
  the audit log and IP-bound CSRF tokens work with real addresses.
  Spoofed headers on direct connections are ignored (a remote client
  can never appear as loopback). `X-Forwarded-Proto` is honoured for
  HTTPS detection. `FORUM_BEHIND_REVERSE_PROXY` still forces the
  behaviour for non-loopback proxies.
* **Fixed: fatal errors from disabled functions.** `set_time_limit()`
  (disabled on the host; a fatal "call to undefined function" in PHP 8)
  is guarded with `function_exists()` at all eight call sites. The rest
  of the host's disabled list was audited — unused by the forum.
* **Fixed: PHP session cookie flags** (`db_update.php`): HttpOnly,
  SameSite=Lax and Secure-on-HTTPS are set before `session_start()`,
  as the diagnostic's security notes request.
* **Changed: unguessable SQLite file name.** With no `.htaccess`
  support the database file in the web root is a static URL; the
  installer now pre-fills `fluxbb-<random>.sqlite` (see INSTALL.md §8
  for the one-time rename of an existing installation).
* **Removed: every `.htaccess` file** (`.dist.htaccess`,
  `cache/.htaccess`, `img/members/.htaccess`) at the owner's request —
  none of them worked on this host, and every protection they hinted at
  is implemented in PHP.
* **Fixed: code boxes have a white background across the whole block**
  (previously the white stopped where the last code line ended), with
  a baseline dark text colour for dark styles before JavaScript loads.

### Features added on the owner's request

* **Added: code highlighting with automatic language detection and a
  copy button.** Every code box is highlighted by the bundled
  highlight.js v11.12.0 (BSD-3-Clause, local file — no CDN). Plain
  `[code]` blocks are auto-detected and the detected language is shown
  in a bar on the box; `[code=php]` forces a language (validated
  against `[a-z0-9+#._-]`, invalid names degrade to a plain block);
  the copy button works on plain-HTTP hosts through an `execCommand`
  fallback.
* **Added: full BBCode set with admin management** (new plugin
  **AP_BBCodes**, Admin → Plugins → BBCode tags): `sup`, `sub`, `mark`,
  `kbd`, `strike`, `left`, `font` (whitelisted families), `bg`
  (validated colours), `abbr`, `acronym`, nestable `table`/`tr`/`th`/
  `td`, `video`, `audio`, `youtube` (bare ID or full link, embedded
  via youtube-nocookie.com). Every tag can be enabled/disabled in the
  admin panel; a disabled tag is shown as literal text. All arguments
  are validated before reaching HTML (same trust level as the fork's
  `[img]`/`[color]`).
* **Added: administrators upload without restrictions.** No forum-side
  size limit, extension blacklist, MIME sniffing or content scan for
  the administrators group; the upload page shows the host's real PHP
  limits. The host's `upload_max_filesize`/`post_max_size` still
  apply, and members keep every restriction (verified by tests).
* **Added: the Help page now documents the complete BBCode set** in
  English, Russian and French — the new tags, the previously
  undocumented fork tags (spoiler, mono, alignment, floated images,
  ins/del/em, h, hr), and the code-highlighting behaviour with live
  examples. The posting toolbar is unchanged, as requested.

### Uploads and file access (host-crash fix)

* **Fixed: 500/403 on uploaded-file access on restrictive hosts.**
  `img/members/.htaccess` (and `cache/.htaccess`, `.dist.htaccess`) are now
  empty of active directives — they contain documentation plus the
  previous directives as optional, commented-out blocks for capable hosts.
  The previous files used `Options`, `php_flag`, `RemoveHandler`/
  `AddType`, `SetHandler`, `RewriteEngine`/`RewriteRule` and
  `Require all denied`, every one of which can make a restricted
  `AllowOverride` answer 500.
* **New:** `upfiles.php?action=download&uid=<id>&file=<name>` — uploads
  can be served through the application: basename-pattern validation
  (no traversal/null bytes), `realpath` containment, `finfo` content
  sniffing with an inline display allowlist, `application/octet-stream`
  + attachment disposition for everything else, `nosniff`, sandboxed
  CSP, `X-Frame-Options: DENY`, `Content-Length`, chunked 8 KiB
  streaming. Read-only (no CSRF token), guests may fetch published
  files like the classic direct links allowed.
* **New:** private upload storage outside the web root — define
  `PUN_UPFILES_DIR` in `include/config.php`; new uploads get random
  stored names and are only reachable through `upfiles.php`; published
  links are untouched. The admin plugin (AP_Upload) manages both
  storages.
* **New:** `index.html` directory-listing guards in `img/members/` and
  `cache/`, and every user upload directory created at runtime.
* **Hardened:** upload validation now also sniffs content with `finfo` —
  uploads that sniff as PHP/HTML are rejected, and files treated as
  images must sniff as images.
* **Fixed:** cache files generated by `include/cache.php` now all start
  with `if (!defined('PUN')) exit;` — direct HTTP requests to `cache/`
  can no longer disclose the cached configuration array as source.

### Security

* **New:** central security headers sent from PHP
  (`include/security_headers.php`, called in `include/common.php`):
  Content-Security-Policy (configurable via `FORUM_CSP`), X-Frame-Options
  (via `FORUM_FRAME_OPTIONS`, falling back to `deny`), nosniff,
  Referrer-Policy, Permissions-Policy, and HSTS on HTTPS responses only.
* **New:** audit log (`include/audit_log.php`, table `audit_log`): login,
  login_fail, logout, password_change, email_change, post_new,
  post_edit, post_delete, upload, file_delete, admin_plugin, ban_add,
  ban_delete, admin_options, users_delete — with salted IP and
  user-agent hashes, never raw IPs. Failures never break the request.
* **Changed:** cookie/token integrity HMAC and CSRF token composition
  upgraded from SHA-1 to SHA-256 (`forum_hmac`, `csrf_hash`). One-time
  effect: all users re-login once; forms rendered before the upgrade fail
  CSRF once. `pun_hash()` (the legacy password verifier) is unchanged on
  purpose.
* **Changed:** the auth cookie is marked `Secure` automatically on HTTPS
  responses even when `$cookie_secure` is 0.
* **Changed:** `pun_htmlspecialchars()` adds `ENT_SUBSTITUTE` (invalid
  UTF-8 is replaced instead of silently producing an empty string).
* **Verified (not changed):** CSRF enforcement on all state-changing
  forms and SQL escaping through the DB layer — covered by negative
  tests.
* **Removed:** the bundled security addon entirely
  (`addons/security_for_*.php`, `include/security.php`, the addon lang
  files) at the board owner's request — a single-user, non-indexed
  personal site. The addon's browser-header check rejected legitimate
  logins ("Your browser didn't transfer service data.") whenever a
  proxy, extension or browser omitted or stripped a header such as
  `Origin`; relaxing the check was not enough for the owner's hosting,
  so all of the addon's conditions (browser-header checks, one-time
  form keys, minimum form age, IP binding, rate-limit math captcha) are
  gone. Remaining protections: bcrypt/argon2 password hashing with
  legacy rehash-on-login, CSRF tokens on every state-changing form,
  hardened uploads, PHP-sent security headers, and the audit log.

### PHP 8.1–8.4 modernization

* **Changed:** `error_reporting(E_ALL ^ E_NOTICE)` → `E_ALL`; the full
  application now runs without any warning/notice/deprecation in the log
  on PHP 8.1, 8.2, 8.3 and 8.4 (verified by automated end-to-end runs).
* **Verified:** no implicitly-nullable parameters, no
  deprecated/removed function usage (`each`, `create_function`, `ereg*`,
  `split`, `strftime`, `utf8_encode/decode`, `money_format`, `mhash*`,
  `get_magic_quotes*`, `FILTER_SANITIZE_STRING`, `${var}` interpolation)
  — mechanically checked and runtime-proven.
* **Added:** `declare(strict_types=1)` on the new files only; legacy
  files are intentionally left in weak mode (DB rows feed typed
  parameters throughout — converting them would change behaviour).
* **Added:** full parameter/return type declarations on all new and
  rewritten code.

### Documentation

* **New:** `FIXES.md` (every change with before/after), `INSTALL.md`
  (restrictive-host installation, both storage modes, configuration
  reference, 500/403 troubleshooting), `TESTPLAN.md` (IEEE 829-style
  test plan with the executed matrix and results).

### Upgrade notes

1. Upload the new files, keeping your `include/config.php`.
2. Existing boards: run `db_update.php` once (no new required schema —
  the audit table self-installs on first use).
3. Users log in again once (token algorithm upgrade).
4. If your host allowed `.htaccess` overrides and you want the optional
  defence-in-depth back, uncomment the blocks inside
  `img/members/.htaccess` and reload the forum after each one.
