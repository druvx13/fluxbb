# Security notes

FluxBB is an internet-facing PHP application that stores user accounts, posts, settings, and uploaded files. Security depends on application checks **and** the operator's PHP, database, filesystem, web-server, proxy, and backup configuration. This document describes implemented controls and explicitly does not certify the application or deployment as secure.

## Trust boundaries

```mermaid
flowchart LR
    U[Browser / guest / member / admin] --> W[Web server and PHP]
    W --> A[FluxBB page and permission checks]
    A --> D[(Database)]
    A --> F[Upload and avatar storage]
    P[Trusted reverse proxy] --> W
    O[Operator / deployment] --> W
    O --> D
    O --> F
```

Treat database credentials, cookie secrets, private uploads, server logs, and backups as sensitive. The application cannot compensate for publicly readable configuration/database files, compromised administrator credentials, an untrusted proxy, or an insecure PHP/web-server configuration.

## Controls present in the source

| Area | Behavior | Source |
|---|---|---|
| CSRF | Shared CSRF token/hash helpers are used by mutation forms; validation is performed by helper functions. | `include/functions.php`, `csrf_hash()` and `check_csrf()` |
| Passwords and cookies | Cookie integrity uses HMAC-SHA-256; password verification supports modern password hashes and legacy hash migration on login. | `include/functions.php`, `forum_hmac()`, `forum_password_verify()`; `login.php` |
| Output | Shared HTML escaping uses `htmlspecialchars`; parser controls post formatting/BBCode. | `include/functions.php`, `pun_htmlspecialchars()`; `include/parser.php` |
| Response headers | PHP emits CSP, X-Frame-Options, `nosniff`, Referrer-Policy, Permissions-Policy, and HSTS only when request protocol is HTTPS. | `include/security_headers.php` |
| Upload validation | Member uploads use extension/size/content checks in upload code. Private storage can keep new files outside the web root. | `include/upload.php`; `upfiles.php` |
| Download handling | Download handler validates a basename and real path, sniffs MIME where available, and forces unsupported types to attachment/octet-stream with sandbox headers. | `upfiles.php`, `upf_download_file()` and `upf_send_file()` |
| Audit events | Selected account, posting, upload, moderation, and admin events are stored with salted IP/user-agent hashes rather than raw values. | `include/audit_log.php` |
| SQL | Database queries use shared adapter escaping and prefix helpers in many paths; code is still direct SQL rather than a parameterized repository abstraction. | `include/dblayer/`, page handlers |

`include/common.php` sets `E_ALL`, disables displayed PHP errors, and enables error logging. Configure a protected log destination at the PHP/web-server layer.

## Important limitations

- The bundled security add-on is not present in the checked-in tree; the changelog states that its browser-header checks, form-age/form-key checks, IP binding, and math-captcha/login-flood behavior were removed. Do not rely on those mechanisms.
- Administrator uploads are intentionally exempt from forum-side extension, size, MIME, and content checks, as documented in `INSTALL.md` and `include/upload.php`. An administrator who can write executable files to a web-served directory can compromise the site. Use private storage and server-side execution restrictions; do not grant admin access casually.
- Classic upload storage is inside the web tree. Application download checks do not automatically prevent direct static file serving. Configure the web server to prevent execution and to protect private content.
- The default CSP permits inline scripts/styles and remote media/image sources for compatibility. It is not a strict isolation policy. The default X-Frame-Options is DENY; custom policy overrides must be validated.
- Audit logging is not a tamper-proof security ledger. The code intentionally suppresses audit persistence failures so requests continue; events may be missing. Hashes are keyed from the forum's `cookie_seed`, so protect that secret and logs.
- The application has no repository-provided deployment hardening profile, external vulnerability scanner, rate-limit service, or documented incident-response service.
- This documentation is not a vulnerability assessment or a promise that every SQL statement, page action, plugin, and deployment mode has been independently audited.

## Operator hardening checklist

1. Use HTTPS end-to-end where possible; use secure cookies and keep proxy trust limited to known proxies.
2. Keep `include/config.php`, SQLite files, cache internals, logs, backups, and private uploads out of public access.
3. Use a least-privilege database account and filesystem permissions. Keep application code read-only to PHP where possible.
4. Remove or restrict `install.php` and `db_update.php` after use.
5. Restrict administrator accounts and use strong, unique passwords. Do not give admin status to ordinary upload users.
6. Configure upload storage and web-server handlers so uploaded code cannot execute.
7. Keep PHP, database, web server, and operating system updated; monitor their logs.
8. Back up the database, configuration, and uploads; test restores.
9. Review CSP overrides, proxy headers, and database-file paths before exposing a new host.

## Reporting security issues

No `SECURITY.md` process, private reporting address, or disclosure policy existed in the source snapshot. Use the repository owner's current private reporting route if one is published; avoid posting sensitive exploit details publicly before maintainers have had a chance to respond. Do not include production credentials, user data, or secret configuration in reports.
