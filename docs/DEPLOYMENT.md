# Deployment and operations

The repository is a deployable PHP application, but it does not contain a release pipeline, container definition, platform manifest, or automated deployment workflow. Operators provide the web server, PHP runtime, database, TLS, logging, and backups.

## Production layout

- Serve the application through a supported PHP web server. The checked-in `nginx.dist.conf` uses example `root`, `server_name`, and `fastcgi_pass` values that require adaptation; it listens on HTTP and is not a complete TLS configuration.
- Keep `include/config.php` and SQLite database files from direct HTTP access. Do not expose source, cache, secrets, or logs.
- Use a private upload directory outside the document root when available. Otherwise, configure the web server so uploaded files cannot execute as PHP or other scripts.
- Give write access only to runtime storage (`cache/`, selected uploads/avatars, and any required generated files). Keep application PHP read-only to the web process where practical.
- Terminate TLS at a trusted web server or proxy. Configure forwarded headers only for known proxies; see [Security](SECURITY.md).

## Release procedure

1. Review `CHANGELOG.md`, `FIXES.md`, and revision constants in `include/common.php`.
2. Back up the database, `include/config.php`, uploads, and avatars.
3. Stage the new version and preserve local configuration/content. Do not overwrite or publish `include/config.php`.
4. Run `db_update.php` if the bootstrap requests a schema update. Monitor PHP and database logs.
5. Smoke-test public pages, login, admin, posting, search, attachments, and email behavior in staging, then production.
6. Remove/lock the install and update scripts after use.
7. Record the deployed code revision, database revision, and backup location in the operator's own release log.

No deploy job or artifact packaging is present in the repository. Releases are currently file-tree deployments unless the operator adds automation.

## Backups, restore, rollback

Back up database and files as one coordinated state. Preserve the matching `include/config.php`, uploaded content, avatars, and external `PUN_UPFILES_DIR`, if configured. Generated cache can generally be regenerated.

Before upgrading, keep the previous application tree and backup. If an upgrade fails, restore the previous code **and** the database/filesystem snapshot; restoring code alone after a schema migration may be incompatible. The project has no documented down-migrations or automatic rollback.

Use database-native consistent backup tools. See [Database](DATABASE.md) for SQLite, MySQL/MariaDB, and PostgreSQL guidance. Test restores periodically.

## Monitoring and scaling

Monitor PHP/web-server errors, database connectivity, disk space, writable storage, backup completion, and abnormal authentication/upload activity. `include/common.php` enables `E_ALL`, disables displayed PHP errors, and enables logging; configure a protected PHP/server error-log destination.

No built-in metrics endpoint, queue worker, cron scheduler, health-check route, or horizontal-scaling contract is documented. The `extern.php?action=stats` output is board information, not an operations health endpoint. Shared cache and filesystem semantics must be considered before running multiple application nodes.
