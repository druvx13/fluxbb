# Repository analysis

This report records an evidence-based map of the repository at commit `57302c8` (`Initial commit`, 2026-12-10). It describes the checked-in tree, not claims about omitted build systems, test harnesses, deployed hosts, or upstream history.

## Inventory

The source snapshot contains 608 files and 2,981,004 bytes outside `.git`. The distribution is 217 PHP, 216 PNG, 56 template (`.tpl`), 45 HTML, 40 CSS, 12 JavaScript, 7 GIF, 5 Markdown, 4 text, and 4 other/extensionless or named-license files. Top-level application files include 47 entries. The counts come from a `find` inventory; they predate this documentation set.

```text
.
├── top-level PHP page/admin/install/update entry points and project records
├── addons/
├── cache/
├── img/
│   ├── avatars/
│   ├── f/
│   ├── icons/
│   ├── members/
│   ├── smilies/
│   └── user_agent/{browser,system}/
├── include/
│   ├── dblayer/
│   ├── pms_new/mdl/
│   ├── template/
│   └── user/
├── js/textarea-caret-position/
├── lang/
│   ├── English/mail_templates/
│   ├── French/mail_templates/
│   └── Russian/mail_templates/
├── plugins/
└── style/
    ├── Air/img/
    ├── Cobalt/img/
    ├── Earth/img/
    ├── Fire/img/
    ├── GrayOrange/img/bbcode/
    ├── Lithium/
    ├── Mercury/
    ├── Oxygen/
    ├── Radium/
    ├── Sulfur/
    ├── Technetium/
    └── imports/
```

The tree notation groups repeated file families, but all directories are shown. The top-level page/admin PHP files are `admin_bans.php`, `admin_categories.php`, `admin_censoring.php`, `admin_forums.php`, `admin_groups.php`, `admin_index.php`, `admin_loader.php`, `admin_maintenance.php`, `admin_options.php`, `admin_permissions.php`, `admin_reports.php`, `admin_statistics.php`, `admin_users.php`, `db_update.php`, `delete.php`, `edit.php`, `extern.php`, `footer.php`, `header.php`, `help.php`, `index.php`, `install.php`, `login.php`, `misc.php`, `moderate.php`, `pjq.php`, `pmsnew.php`, `post.php`, `profile.php`, `re.php`, `register.php`, `search.php`, `upfiles.php`, `userlist.php`, `viewforum.php`, and `viewtopic.php`. Root records/assets additionally include `readme.md`, `INSTALL.md`, `CHANGELOG.md`, `FIXES.md`, `TESTPLAN.md`, `COPYING`, `.gitignore`, `.gitattributes`, `nginx.dist.conf`, `robots.txt`, and `favicon.ico`.

There are no checked-in `docs/`, `tests/`, `scripts/`, `.github/`, Docker, Make, Composer, npm, or PHPUnit files in the original snapshot. The project has no `LICENSE` file because `COPYING` contains the license.

The codebase is PHP with browser-side JavaScript, HTML templates, CSS, and image assets. No framework or package-manager manifest is present. `include/common.php` declares Forum version `1.5.11`, DB revision `21`, search-index revision `2.1`, parser revision `2`, and fork revision `87` (lines 29–38). The readme describes PHP 7.2+ and databases; `INSTALL.md` documents the configured environment. Compatibility statements are project documentation, not a complete runtime matrix reproducible from this tree.

## Entry points and control flow

The main web interface is a collection of top-level PHP scripts (`index.php`, `viewforum.php`, `viewtopic.php`, `post.php`, `profile.php`, and related actions), not a single front controller. Most pages define `PUN_ROOT` and include `include/common.php`.

The common bootstrap loads `include/config.php`, redirects to `install.php` if `PUN` is not defined, loads shared functions and add-ons, selects a DB adapter through `include/dblayer/common_db.php`, starts a transaction, loads cached configuration, checks schema revisions, sends response security headers, loads the audit logger, resolves the user cookie, loads language, checks maintenance/bans, and refreshes the online list (`include/common.php`, lines 43–166). Admin pages additionally use `include/common_admin.php` and require administrator permissions. `install.php` builds the initial schema; `db_update.php` contains the versioned upgrade flow.

## Modules and data flow

`include/functions.php` provides session/cookie, CSRF, formatting, password, URL, and filesystem helpers; `include/parser.php` handles BBCode/post rendering; `include/upload.php` and `upfiles.php` validate, store, list, delete, and serve uploads; `include/cache.php` writes PHP cache fragments; `include/security_headers.php` and `include/audit_log.php` implement response headers and event records. Four database adapter files are loaded by `common_db.php`. `plugins/` modules are loaded by `admin_loader.php`; language packs and styles are selected per board/user configuration.

Typical request flow is:

```text
web server -> top-level page -> include/common.php -> config + helpers + DB
           -> cached configuration + user/group authorization
           -> page query/update -> parser/template/language output
           -> transaction close and HTTP response
```

The data model is defined in `install.php` as adapter-neutral schema arrays. The installer creates 24 base tables; `include/audit_log.php` creates `audit_log` lazily. Table names are prefixed through the adapter. The application stores forum settings in `config`, user/group data in `users`/`groups`, hierarchy and content in `categories`/`forums`/`topics`/`posts`, plus reports, search indexes, subscriptions, polls, warnings, private-message tables, online state, bans, smilies, and audit events. See [Database](DATABASE.md) for the complete installer field inventory.

## Interfaces

This is a server-rendered forum, not a documented REST service. Browser requests target PHP pages and submit page-specific forms. The distinct integration interfaces are:

- `extern.php`: feed, online-user, and statistics output; RSS 2.0 and Atom 1.0 are supported (`extern.php`, lines 12–44).
- `upfiles.php`: upload UI/AJAX, listing/deletion, and `action=download` streaming (see [API](API.md)).
- `pjq.php`: authenticated quote and private-message quote fragments.
- Regular page URLs and query/form parameters, documented in [Modules](MODULES.md).

No OpenAPI/Swagger specification or centralized API schema is present. Rate limits and error response consistency vary by page; do not assume REST semantics.

## Configuration and dependencies

`include/config.php` is generated by `install.php` and ignored by Git (`.gitignore`, line 22). It contains database and cookie secrets. The optional `PUN_UPFILES_DIR`, `FORUM_CSP`, and `FORUM_FRAME_OPTIONS` constants are read from this file. There is no environment-variable configuration layer or dependency manifest. Supported database adapter labels are selected in `include/dblayer/common_db.php` (lines 15–38).

## Tests and CI

No automated test runner, test directory, scripts directory, or CI workflow is checked in. `TESTPLAN.md` describes test scripts and passing matrices, but its referenced `scripts/e2e_test.sh`, `scripts/restrictive_host_test.sh`, `scripts/functions_unit_test.php`, `scripts/modernization_check.py`, and `scripts/parser_unit_test.php` are absent in this checkout. Those results are therefore historical/documentary assertions that cannot be reproduced from the current repository alone. PHP syntax lint is the available local baseline.

`nginx.dist.conf` is an example server configuration, not a deployment pipeline. No Dockerfile, compose file, release automation, deployment workflow, or runtime service manifest exists.

## Existing documentation and gaps

- `readme.md` identifies the software and legacy requirements but has stale/non-clickable URL spellings and minimal setup instructions.
- `INSTALL.md` is detailed but includes host-specific assumptions. Optional behavior should be checked against code and configuration before applying it elsewhere.
- `CHANGELOG.md` and `FIXES.md` describe changes and design choices; `TESTPLAN.md` reports tests whose harnesses are not in the repository.
- `COPYING` is the GPL-2 text. There is no `CONTRIBUTING.md`, Code of Conduct, schema SQL file, formal API spec, or operator backup/restore runbook.

## Purpose and history

The repository is the substantially modified druvx13-maintained FluxBB fork ([source repository](https://github.com/druvx13/fluxbb)), built for forum administrators and users, with an admin plugin system and traditional shared-host installation. Historical upstream references record lineage only and should not be read as a claim of current code parity. Features evidenced in the source include registration, login, forum/topic/post flows, moderation, search, messaging, polls, file uploads, styles, translations, and feed output.

The available Git history contains one commit, `57302c8` (`Initial commit`, 2026-12-10, attributed to `druvx13`), one branch (`main`, with `origin/main`), and no tags. No deeper history, release tags, contributor roster, or reliable change chronology can be inferred from this checkout. `CHANGELOG.md` names an upstream base revision `3f1734f`; that upstream reference is a changelog statement, not a local commit in the one-commit history.
