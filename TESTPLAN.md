# TESTPLAN.md — druvx13 FluxBB fork (host-safe uploads release)

Project repository: <https://github.com/druvx13/fluxbb>.

Test plan structure follows IEEE 829 (Test Plan Identifier, Introduction,
Test Items, Features to be Tested / Not Tested, Approach, Pass/Fail
Criteria, Test Matrix, Environmental Needs, Results).

## 1. Test Plan Identifier

`FBV-UP-HARDEN-2026-12` — uploads/file-access host-crash fix, security
hardening and PHP 8.1–8.4 modernization of the druvx13 FluxBB fork
(upstream master @ `3f1734f`).

## 2. Introduction

Verify that (a) the forum installs and works on a host that ignores or
rejects `.htaccess` directives (`AllowOverride None`), (b) uploads can be
stored and retrieved safely in both storage modes, (c) no PHP 8.1–8.4
warnings/notices/deprecations occur, and (d) the hardening measures are
actually enforced (not just present in code).

## 3. Test items

* `.htaccess` files: root `.dist.htaccess`, `img/members/.htaccess`,
  `cache/.htaccess`.
* `upfiles.php` — upload, list, delete, new `action=download`.
* `include/upload.php` — upload validation, storage helpers.
* `include/security_headers.php`, `include/audit_log.php` (new).
* `include/common.php`, `include/functions.php`, `include/cache.php`,
  `header.php`, `login.php`, `register.php`, `post.php`, `edit.php`,
  `delete.php`, `profile.php`, `admin_loader.php`, `admin_bans.php`,
  `admin_options.php`, `admin_users.php`, `plugins/AP_Upload.php`,
  `addons/security_for_*.php`.

## 4. Features to be tested

1. Installation on a restrictive host; all public pages.
2. Upload flow: validation (extension, content, size), storage, listing,
   delete-protection of files referenced in posts.
3. File access: direct URLs (classic mode), runtime download
   (`action=download`), directory listing, PHP execution prevention,
   path traversal.
4. Private storage mode (`PUN_UPFILES_DIR`).
5. Security headers, CSRF, sessions/cookies, security-addon removal,
   audit log, password migration.
6. Extended BBCode: rendering, argument validation (XSS payloads),
   admin toggles, code-highlight assets, help page.
7. Upload permission model: members restricted, administrators free.
8. Host profile adaptation: reverse-proxy client IP (CF/X-Real-IP/XFF),
   disabled-function guards, session/cookie flags, unguessable SQLite
   file name, absence of `.htaccess` files.
9. PHP 8.1/8.2/8.3/8.4: no warnings/notices/deprecations; syntax lint of
   every file.

## 5. Features not tested here

* Mail sending (registration confirmation, password reset emails) —
  requires an SMTP path not available in the sandbox.
* MySQL/MariaDB and PostgreSQL layers — the automated runs use SQLite3;
  the SQL used by the new code is the same cross-layer API as the rest of
  the forum (`$db->query/escape/create_table/table_exists`).
* Imagick-based resizing — GD path is exercised; the resize branch logic
  was not modified.

## 6. Approach / environmental needs

**Restrictive-host simulation:** the PHP built-in web server
(`php -S 127.0.0.1:PORT -t <forum>`) never reads `.htaccess` files — this
is exactly the behaviour of Apache with `AllowOverride None`: no
`Options`, no `php_flag`, no `SetHandler`, no `RewriteRule`, no `Require`.
The harness (`scripts/restrictive_host_test.sh`) additionally runs PHP
with `error_reporting=E_ALL`, `display_errors=0`, `log_errors=1`, and
reports the error log after every run — an empty log is a hard pass
criterion. Client-side testing is done with `curl` (fresh cookie jars per
test, no JS execution), so JavaScript-only features are covered to the
extent the server requires them.

PHP versions under test (static linux CLI builds):
8.1.34, 8.2.32, 8.3.9, 8.4.23. Database: SQLite3. OS: Debian 13.

## 7. Pass/fail criteria

A test passes only if the observed HTTP status, body and headers all
match the expectation, the PHP error log for the whole run is **empty**,
and every uploaded/downloaded byte stream matches (`cmp`). The release
passes when all matrix rows pass on all four PHP versions.

## 8. Test case matrix and results

All rows executed by `scripts/e2e_test.sh` on 2026-12-06; identical
results on PHP 8.1.34, 8.2.32, 8.3.9 and 8.4.23 — **76 PASS / 0 FAIL
per version**.

| # | ID | Requirement | Test case | Expected result | Result |
|---|----|-------------|-----------|------------------|--------|
| 1 | INST-01 | Fresh install | POST install.php (SQLite, admin account) | HTTP 200, `include/config.php` written | PASS |
| 2 | PUB-01..06 | Public pages | GET index/login/register/search/userlist/help | HTTP 200 each | PASS ×6 |
| 3 | AUTH-01 | Login form tokens | GET login.php | CSRF token present, **no** security-addon form key (addon removed) | PASS |
| 4 | AUTH-02 | Admin login | POST login.php?action=in (token, submit button) | session created, "Logged in as admin" | PASS |
| 5 | AUTH-03 | Admin menu | GET index.php | admin links visible | PASS |
| 6 | HDR-01..05 | Security headers | HEAD index.php | X-Frame-Options, X-Content-Type-Options, CSP, Referrer-Policy, Permissions-Policy present | PASS ×5 |
| 7 | HDR-06 | HSTS on HTTP | HEAD index.php (plain HTTP) | HSTS **not** sent | PASS |
| 8 | UPL-01 | Plugin install | POST admin_loader.php?plugin=AP_Upload.php | plugin installed | PASS |
| 9 | UPL-02 | Upload | POST upfiles.php (PNG, CSRF) | JSON with file + url | PASS |
| 10 | UPL-03 | Storage layout | filesystem | file at `img/members/2/` | PASS |
| 11 | UPL-04 | Listing guard | filesystem | `index.html` in user dir and in `img/members/` | PASS ×2 |
| 12 | ACC-01 | Direct access (classic) | GET img/members/2/<file> | 200, `image/png` | PASS |
| 13 | ACC-02 | Directory listing blocked | GET img/members/2/ | no stored file names in response | PASS |
| 14 | ACC-03 | Listing blocked (root) | GET img/members/ | no file names leaked | PASS |
| 15 | ACC-04 | Runtime download | GET upfiles.php?action=download&uid=2&file=… | 200, bytes identical | PASS |
| 16 | ACC-05 | Download disposition | same response | `Content-Disposition: inline`, filename present | PASS |
| 17 | ACC-06 | Download content type | same response | `Content-Type: image/png` (finfo) | PASS |
| 18 | ACC-07 | Download hardening | same response | nosniff + `CSP: sandbox` + Content-Length | PASS ×3 |
| 19 | TRV-01..05 | Path traversal | `../config.php`, `..%2F..%2Finclude%2Fconfig.php`, `../../fluxbb.sqlite`, unknown, `%00config.php` | 403/404, no file content | PASS ×5 |
| 20 | ACC-08 | Guest download | same URL without session | 200 (matches classic static behaviour) | PASS |
| 21 | MAL-01 | Executable upload (.php) as **member** | POST upload (members group) | rejected | PASS |
| 22 | MAL-02 | Executable upload (.phtml) as **member** | POST upload | rejected | PASS |
| 23 | MAL-03 | Renamed payload (PHP in .png) as **member** | POST upload | rejected (content sniff) | PASS |
| 24 | CSRF-01 | Upload CSRF | POST upload with forged token | JSON error, no file | PASS |
| 25 | CSRF-02 | Login CSRF | POST login with forged token (guest session) | no session created | PASS |
| 26 | POST-01 | Topic posting | POST post.php (valid token) | topic created | PASS |
| 27 | POST-02 | Topic rendering | GET viewtopic.php | subject + parsed message | PASS ×2 |
| 28 | CSRF-03 | Reply CSRF | POST reply with forged token | reply not stored | PASS |
| 29 | ADM-01..07 | Admin pages | GET admin_index/options/users/maintenance + 3 plugins (incl. AP_BBCodes) | 200 | PASS ×7 |
| 30 | ADM-06 | Upload admin listing | GET admin_loader.php?plugin=AP_Upload.php | stored file listed | PASS |
| 31 | SEC-REM-01..02 | Login flood behaviour (addon removed) | 5 rapid login form fetches | **no** captcha, **no** form_key issued | PASS ×2 |
| 32 | PWD-01 | Legacy hash support | plant `sha1(pw+salt1)` in DB | login with old password works | PASS |
| 33 | PWD-02 | Rehash-on-login | DB check after login | stored hash is `$2y$…` (bcrypt) | PASS |
| 34 | AUD-01..05 | Audit log | DB check after flows | table exists, entries for login/upload/post_new, IP stored as 64-hex salted hash | PASS ×5 |
| 35 | SES-01 | Logout | GET login.php?action=out (token) | session cleared | PASS |
| 36 | PRV-01 | Private mode storage | define PUN_UPFILES_DIR, upload | URL is `upfiles.php?action=download…` | PASS |
| 37 | PRV-02 | Private location | filesystem | file in private dir | PASS |
| 38 | PRV-03 | Random name | filesystem | 12-hex prefix on stored name | PASS |
| 39 | PRV-04 | No direct serving | GET /img/members/2/<random name> | image bytes not served | PASS |
| 40 | PRV-05..07 | Private download | GET download URL | inline disposition, original display name, bytes match | PASS ×3 |
| 41 | LINT-01..04 | Syntax lint | `php -l` over 230 files | 0 errors on 8.1/8.2/8.3/8.4 | PASS ×4 |
| 42 | LOG-01..04 | Runtime log | whole run per version | error log empty (E_ALL) | PASS ×4 |
| 43 | SEC-01 | Login without Origin header | POST login (valid token, no `Origin`) | session created — scenario that failed with the addon | PASS |
| 44 | SEC-02 | Login without Accept-Language | POST login (header stripped) | session created — previously rejected by the browser check | PASS |
| 45 | SEC-03 | Login with curl-style `Accept: */*` | POST login (minimal headers) | session created | PASS |
| 46 | SEC-04 | Posting form clean | GET post.php?fid=1 | no `form_key` field (addon removed) | PASS |
| 47 | SEC-05..07 | Structural removal | filesystem | `addons/` holds only `index.html`; `include/security.php` absent; no `lang/*/security.php` | PASS ×3 |
| 48 | USR-01..03 | Member setup | DB: member user + member upload limits | member page opens, valid png upload accepted | PASS ×3 |
| 49 | USR-04 | Member oversize rejected | group limit 1 MB, 1.2 MB file | rejected (size limit applies to members) | PASS |
| 50 | ADM-UP-01 | Admin oversize accepted | same 1.2 MB file, admin session | stored (no forum size limit) | PASS |
| 51 | ADM-UP-02 | Admin .html accepted | blacklisted extension, admin session | stored (extension blacklist bypassed) | PASS |
| 52 | ADM-UP-03 | Admin deletes blacklisted file | delete flow | file removed | PASS |
| 53 | BBC-01 | `[code=php]` rendering | post + GET viewtopic | `<code class="language-php">` | PASS |
| 54 | BBC-02 | Plain code block | same post | `<code>plain block</code>` | PASS |
| 55 | BBC-03 | Highlight scripts registered | page HTML | `js/hljs.min.js` + `js/codeblocks.js` present | PASS |
| 56 | BBC-04 | BBCode table | same post | `<table class="bbtable">` with th/td and nested bold | PASS |
| 57 | BBC-05 | Inline ext tags | same post | sup/sub/mark/kbd rendered | PASS |
| 58 | BBC-06 | Validated-arg tags | same post | bg/font/abbr rendered | PASS |
| 59 | BBC-07 | Media tags | same post | `<video>` + youtube-nocookie iframe | PASS ×2 |
| 60 | BBC-08..11 | BBCode XSS payloads | `[code=javascript onload=…]`, `[font=…" onmouseover…]`, `[bg=javascript:…]`, `[abbr=" onclick…]` | no injected attributes, no payload classes | PASS ×4 |
| 61 | BBC-12 | Code styles on all pages | GET index.php | hljs-theme + codeblocks stylesheets | PASS |
| 62 | BBC-13..16 | Highlight assets served | GET the 4 asset files | 200 each | PASS ×4 |
| 63 | BBC-17..22 | Help page documentation | GET help.php | code=php, table, media, youtube, mark, highlighting documented | PASS ×6 |
| 64 | APB-01..02 | AP_BBCodes page | GET plugin page | 200, tags listed, CSRF token in form | PASS ×2 |
| 65 | APB-03 | Disable a tag | POST (only sup checked) | `o_bbcode_table=0` in DB | PASS |
| 66 | APB-04..06 | Disabled tag is literal | post with `[table]` + `[sup]` | `[table]` stays text, `[sup]` still renders, no table HTML | PASS ×3 |
| 67 | APB-07 | Re-enable a tag | POST with table checked | `o_bbcode_table=1` | PASS |
| 68 | APB-08 | Re-enabled tag renders | post with `[table]` | table HTML rendered again | PASS |
| 69 | HST-01 | Random SQLite name pre-filled | GET install.php | `fluxbb-<8 hex>.sqlite` in the field | PASS |
| 70 | HST-02 | No .htaccess shipped | `find` over the tree | zero `.htaccess*` files | PASS |
| 71 | HST-03 | Codebox white background | GET style/codeblocks.css | whole-`.codebox` white rule present | PASS |
| 72 | HST-04 | Real IP via CF-Connecting-IP | ban 203.0.113.55, guest request with header | banned page (proxy tier auto-detected) | PASS |
| 73 | HST-05 | Real IP via X-Real-IP | same with X-Real-IP only | banned page | PASS |
| 74 | HST-06 | No header → no ban | same request without proxy headers | normal 200 page | PASS |
| 75 | HST-07 | Login cookie flags | Set-Cookie on login POST | `HttpOnly` + `SameSite=Lax` | PASS |
| 76 | HST-08 | Host profile run | full E2E under the host's 67+ `disable_functions` (PHP 8.4) | **133/133 PASS**, empty error log | PASS |
| 77 | UNIT-02..18 | Proxy IP / protocol unit harness (`scripts/functions_unit_test.php`) | loopback+CF/X-Real-IP/XFF, public-peer spoofing ignored, X-Forwarded-Proto | 17/17 PASS on 8.1–8.4 | PASS |

Additional static verification: `scripts/modernization_check.py` — zero
implicitly-nullable parameters and zero deprecated/removed function
usages across the codebase; `scripts/parser_unit_test.php` — 55/55
BBCode round-trip checks (rendering, nesting, argument validation,
toggle behaviour) on PHP 8.1.34 and 8.4.23; highlight.js
auto-detection verified offline against PHP/Python/bash snippets.

## 9. Summary of results

* **133/133 PASS on PHP 8.1.34, 8.2.32, 8.3.9 and 8.4.23** (full matrix on
  every version; restrictive-host simulation: `.htaccess` completely
  ignored — the package no longer ships any).
* **133/133 PASS on the host-profile run** (PHP 8.4 with the diagnostic's
  67+ disabled functions, incl. `set_time_limit` and `sleep`).
* **230/230 files lint clean on all four PHP versions.**
* **PHP error log empty on all runs** with `E_ALL` active throughout.
* Baseline before the changes (upstream, same harness): 31 PASS /
  14 FAIL — the failing rows were exactly the security headers, the
  runtime download/traversal cases, directory-listing protection and the
  (then test-broken) password-migration case; the upload/download layer
  previously depended on `.htaccess` alone.
