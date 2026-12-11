# Troubleshooting

Start with PHP and web-server logs. The common bootstrap enables `E_ALL`, turns off visitor-visible PHP errors, and enables logging (`include/common.php`, lines 14–19). Keep logs outside public directories and include the failing URL, PHP version, database backend, and sanitized error text when asking for help.

## Installer problems

### Installer redirects repeatedly or says configuration is missing

`include/common.php` redirects to `install.php` when `include/config.php` is absent or does not define `PUN` (`include/common.php`, lines 43–68). Check that installation completed, that the file is readable by PHP, and that it is not being replaced by deployment automation. Do not publish the file contents when requesting help.

### Database connection or table-creation failure

Confirm the database extension/driver is enabled, credentials and database name are correct, the database user can create tables, and the prefix is valid. The adapter labels are selected in `include/dblayer/common_db.php`; the installer reports schema creation failures in `install.php`.

### Upgrade redirect after deploying code

The bootstrap compares database, search-index, parser, and code revisions and sends older installations to `db_update.php` (`include/common.php`, lines 109–118). Back up first, then complete the updater once. If it fails, keep the backup and capture the updater stage/error before trying a restore.

## Login and permissions

### A user is denied access or sees a permission message

Check the user's group, board/forum permissions, maintenance mode, ban records, and whether the correct account is signed in. Guest access and group abilities are derived from `users`, `groups`, `forum_perms`, and application checks.

### Existing users are logged out after an upgrade

The changelog documents an authentication-token/HMAC update that can require a one-time login. Verify the deployment matches the intended release and allow a fresh login; do not rotate `cookie_seed` as a workaround.

### Login flood or CAPTCHA behavior differs from old notes

The current change notes say the old security add-on was removed. Its form-key, timing, browser-header, IP-binding, and math-captcha checks should not be expected. Verify the installed files if an old error message appears.

## Uploads and downloads

### Upload fails

Check PHP's `upload_max_filesize` and `post_max_size`, the group's extension/size/quota settings, upload plugin configuration, and write permissions on the selected storage directory. Administrators may bypass forum-side upload restrictions, but never host-level PHP limits.

### Download returns 404 / "Bad request"

The `upfiles.php` download action rejects malformed names, unknown user directories, missing files, and paths outside the expected storage root. Check that the link matches the original storage mode, the file still exists, and the owner ID is correct. The handler intentionally does not fall back to arbitrary paths.

### New private uploads are unavailable

Confirm `PUN_UPFILES_DIR` is defined before `PUN`, points to an absolute path, and is writable/readable by PHP. Files uploaded before enabling private mode are not moved automatically; their original links need their original files.

### Classic upload URL returns 403/500 or executes unexpectedly

Inspect web-server logs and rules for the upload path. Do not assume `.htaccess` is honored; configure the host's actual server-level handler rules to disallow script execution in uploads. Prefer private storage outside the web root for sensitive deployments.

## Database and cache

### Error after restoring or changing a database

Verify database type, table prefix, `include/config.php`, schema revision, and that the database and uploaded files are from a matching snapshot. Run `db_update.php` only after a backup and only when required by the deployed version.

### Cache cannot be written

Make the `cache/` directory writable by the PHP process without making the source tree broadly writable. Cache files are generated from database configuration; clear/rebuild only when advised by the relevant maintenance process.

### SQLite file cannot be opened

The SQLite layer resolves `$db_name` under `PUN_ROOT`. Check file/directory permissions and ensure the web server cannot serve the database file directly. If changing the database path/name, update the matching configuration and move the actual file carefully while writes are stopped.

## HTTP headers, proxy, and email

- Missing HSTS on plain HTTP is expected; the code sends it only when HTTPS is detected.
- If real client addresses appear wrong behind a proxy, verify `REMOTE_ADDR` and the trusted proxy topology. Never trust arbitrary client-provided forwarding headers; define `FORUM_BEHIND_REVERSE_PROXY` only when traffic is guaranteed to pass through a trusted proxy.
- If CSP blocks inline editor behavior or embeds, review `FORUM_CSP` carefully and inspect browser console messages. Broadly relaxing the policy can weaken protection.
- Email delivery depends on the PHP mail/host configuration; the repository does not include SMTP credentials or a mail transport service. Inspect the host mail logs and the forum's configuration.

## Getting help

Include sanitized environment details and exact steps. Remove passwords, cookie values, user emails/IPs, database contents, and private upload names from logs. The repository has no issue template or documented support SLA; follow the current maintainer's reporting guidance.
