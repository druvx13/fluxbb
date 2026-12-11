# Architecture

The druvx13 FluxBB fork is a classic PHP page-oriented forum. Individual PHP scripts handle web routes; `include/common.php` is the shared application bootstrap and database/session boundary. The design has no framework container, controller router, package manager, or service process.

## Contents

- [Request lifecycle](#request-lifecycle)
- [Subsystem boundaries](#subsystem-boundaries)
- [Data flow](#data-flow)
- [Design constraints](#design-constraints)

## Request lifecycle

```mermaid
flowchart TD
    A[Web server / PHP request] --> B[Top-level page]
    B --> C[include/common.php]
    C --> D[include/config.php]
    C --> E[functions and add-on manager]
    C --> F[database adapter]
    F --> G[config/cache and schema revision check]
    G --> H[security headers and audit helper]
    H --> I[cookie, user, language, maintenance, bans]
    I --> J[page-specific authorization and query/update]
    J --> K[parser, templates, language, assets]
    K --> L[HTTP response and transaction close]
```

The bootstrap sequence is visible in `include/common.php`: it reads configuration and may redirect first-time users to `install.php` (lines 43–68); loads helpers and add-ons (64–82); loads the DB abstraction and transaction (96–99); reads cached configuration and checks the DB/search/parser/fork revisions (101–118); installs shared response headers and audit logging (130–141); and then initializes the user, language, maintenance, bans, and online state (143–166). Not all page exits follow the same output path; the codebase includes legacy helpers that terminate after rendering an error.

## Subsystem boundaries

| Boundary | Responsibility | Main source |
|---|---|---|
| Page handlers | Public pages, account actions, posting, moderation, administration | Root `*.php`, especially `index.php`, `viewforum.php`, `viewtopic.php`, `post.php`, `profile.php`, `moderate.php`, `admin_*.php` |
| Bootstrap and common helpers | Global configuration, user identity, authorization context, CSRF, formatting, caches | `include/common.php`, `include/functions.php`, `include/cache.php` |
| Persistence adapter | Connection, SQL execution/escaping, schema helpers, transactions | `include/dblayer/common_db.php`, `include/dblayer/{mysqli,mysqli_innodb,pgsql,sqlite3}.php` |
| Content parsing | BBCode, smilies, censoring, post rendering | `include/parser.php`, `include/bbcode.inc.php` |
| Uploads and downloads | Storage policy, validation, metadata, listing, serving | `include/upload.php`, `upfiles.php`, `include/uploadf.php`, `include/uploadp.php` |
| Add-ons and admin plugins | Hook infrastructure and admin-configurable extensions | `include/addons.php`, `plugins/`, `admin_loader.php` |
| Localization and presentation | Language strings, templates, themes and assets | `lang/`, `include/template/`, `style/`, `img/`, `js/` |
| Operational maintenance | First install and legacy database upgrades | `install.php`, `db_update.php` |
| Security support | Headers and pseudonymized event logging | `include/security_headers.php`, `include/audit_log.php` |

`common_db.php` maps supported DB type strings to concrete adapters and constructs a shared `$db` instance (lines 15–42). Page modules use this adapter directly rather than repositories or an ORM.

## Data flow

1. A page defines `PUN_ROOT`, includes `common.php`, and then performs page-specific permission checks and SQL queries.
2. The database adapter applies the configured prefix and database-specific SQL behavior.
3. Writes update denormalized counters/state in addition to the content row; the schema does not declare foreign-key constraints, so application code maintains relationships.
4. Configuration and ban lists are cached as PHP files under `cache/`; the bootstrap regenerates missing caches.
5. Post content is passed through parser helpers and localized templates to build HTML. User-specific style/language settings select assets and strings.
6. File uploads are persisted under the configured upload path. Public classic-storage links may be served by the web server; `upfiles.php?action=download` also provides validated application streaming. See [API](API.md).

## Design constraints

- **Compatibility across database engines:** schema definitions are expressed through the adapter API in `install.php`, while SQL remains in each page/module. Installer definitions include database-conditional types, indexes, and engines. SQLite, PostgreSQL, and MySQL-family behavior should be validated separately.
- **Shared-host operation:** central security headers are emitted by PHP instead of relying on `.htaccess` (`include/security_headers.php`, lines 5–18 and 29–67). This avoids a dependency on Apache overrides, but does not replace correct web-server permissions or PHP configuration.
- **Legacy, page-oriented PHP:** the existing design relies on global state (`$db`, `$pun_user`, `$pun_config`), direct SQL, and include-time bootstrap effects. New code should follow local patterns carefully; broad architectural rewrites are not implied by this documentation.
- **Installer-defined schema:** `install.php` is the canonical fresh-install schema; `db_update.php` contains compatibility migrations. There is no standalone migration directory.
- **No async worker requirement is evidenced:** scheduled jobs or background workers are not part of this tree. Mail uses PHP mail helpers; the actual delivery environment is supplied by the operator.
