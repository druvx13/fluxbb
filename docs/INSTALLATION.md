# Installation

This guide covers a fresh installation and an upgrade of the checked-in FluxBB by Visman tree. Installation is performed in a browser by `install.php`; there is no package-manager install command or schema CLI.

## Requirements

- A PHP-capable web server and writable document-root deployment.
- PHP meeting the minimum tested by `install.php` (`MIN_PHP_VERSION`; the repository readme states PHP 7.2+). The project records testing on PHP 8.1–8.4 in its existing docs, but the test harness referenced there is absent from this checkout.
- One database supported by the adapter layer: MySQL/MariaDB via MySQLi, PostgreSQL, or SQLite 3.
- PHP extensions required by that database and by enabled functions. `mbstring` is used by common bootstrap; image processing uses GD/Imagick paths; `fileinfo` supports MIME detection.
- Writable runtime locations: `cache/`, upload/avatars directories as configured, and the private upload location if enabled.

## Fresh install

1. Copy the repository tree to the intended web root. Configure the web server to execute only intended PHP routes and to deny access to configuration, database files, and generated cache.
2. Grant the PHP process the minimum required write permissions for `cache/`, avatar storage, and upload storage. Do not make the entire code tree writable.
3. Visit `/install.php` over the final HTTPS URL if possible. Supply the board base URL, title, initial administrator credentials, database backend, database credentials, and table prefix.
4. For SQLite, keep the generated random filename and place the database where the web server cannot serve it directly if the deployment allows. The SQLite adapter resolves `$db_name` relative to `PUN_ROOT`; the file is therefore normally inside the application tree.
5. Complete installation and ensure `include/config.php` was created. Protect it from HTTP access and restrict filesystem permissions.
6. Remove `install.php` or use the installer/admin lock mechanism. Do not leave an unrestricted installer publicly reachable.
7. Open the board, sign in as the initial administrator, verify the board URL, language/theme, database connection, and file permissions. Confirm `cache/` can be written and generated pages do not report errors.
8. Configure TLS, backups, logs, PHP upload limits, and database access controls before inviting users.

`install.php` generates config variables and secrets (`install.php#L95-L123`), creates the initial tables (`install.php#L640-L1940`), and pre-fills SQLite with a random `fluxbb-<8 hex>.sqlite` basename (`install.php#L156-L177`). See [Configuration](CONFIGURATION.md) and [Database](DATABASE.md).

## Upload storage choices

### Classic storage

By default, uploads are stored under the web-served `img/members/<user-id>/` tree. Use the application's validation and the web-server configuration to prevent executable content from running. Directory index guard files are not a replacement for server access controls.

### Private storage

Where possible, create an absolute writable directory outside the web root and add this before `define('PUN', 1)` in `include/config.php`:

```php
define('PUN_UPFILES_DIR', '/absolute/path/outside/webroot/uploads/');
```

New uploads use private storage and are served through `upfiles.php?action=download`. Existing files are not moved automatically; old post links keep their original storage assumptions. Back up the private directory with the database.

## Upgrade

1. Take a consistent backup of the database, `include/config.php`, and all avatar/upload directories.
2. Read `CHANGELOG.md` and the target revision notes. Deploy new application files while preserving the existing `include/config.php`, user content, and locally modified files.
3. Visit `db_update.php` and complete the upgrade if prompted. The updater contains conversions and revision checks; do not rerun an unrelated migration against a production database without a backup.
4. Verify login, forum reads/writes, administration, uploads, mail delivery, and scheduled maintenance expectations before reopening.
5. Remove or restrict `db_update.php` after a successful upgrade.

`include/common.php` redirects requests to `db_update.php` when stored database/search/parser/code revisions are older than the constants compiled into the current tree (`include/common.php#L109-L118`).

## Verification

At minimum, load the installer, complete a staging installation, sign in, create a test topic/reply, upload and retrieve an allowed file, and check PHP/server logs. PHP syntax lint is documented in [Testing](TESTING.md). The old `TESTPLAN.md` describes a more extensive matrix but its scripts are not in the current repository snapshot.

## Platform notes and boundaries

- `.htaccess` is not required by application bootstrap. Apache/Nginx rules still matter for denying direct access to private files and restricting executable PHP paths.
- `nginx.dist.conf` is an example configuration, not a production-ready TLS deployment. It includes placeholder root/upstream values.
- The legacy root `INSTALL.md` records assumptions for one restrictive shared-host profile. Verify those host-specific instructions against the actual host; this guide is the general installation entry point.
