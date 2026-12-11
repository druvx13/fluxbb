# Development guide

The source is a PHP application with JavaScript/CSS assets and no dependency manager or framework manifest. Most features are implemented in page scripts plus shared includes, so a change should be traced through bootstrap, permissions, persistence, localization, and rendering.

## Local setup

1. Install PHP plus the extension(s) for the database you intend to use. `mbstring` is used in shared initialization; SQLite is the easiest local backend when the PHP runtime provides it.
2. Clone/copy the repository and serve the tree with a PHP-capable web server.
3. For a quick local-only session:

   ```sh
   php -S 127.0.0.1:8000 -t .
   ```

4. Open `/install.php`, use a disposable database, and create a local administrator. Never reuse production credentials or data.
5. Keep generated `include/config.php` and any database/uploads out of commits. `.gitignore` already excludes the config file and runtime storage.

The built-in PHP server is for local development only; it is not a production server.

## How to change the application

- Start with the relevant top-level route and follow its `include/common.php` bootstrap.
- Check permission checks and CSRF form patterns before editing mutating actions.
- Update all applicable language packs (`lang/English`, `lang/French`, `lang/Russian`) when changing localized user/admin text.
- Update templates/styles only where the visible behavior changes; theme-specific style files may have corresponding files for multiple themes.
- For database changes, update the installer schema and the versioned upgrade path in `db_update.php`; consider all four adapter families and table-prefix behavior.
- For admin plugins, follow the existing `plugins/AP_*.php` setup and settings patterns.
- Keep secrets, live board data, and generated cache out of patches.

## Style and compatibility

The codebase is mostly legacy-style procedural PHP with global state. Follow neighboring files' conventions rather than introducing a framework or broad modernization. New security-sensitive helpers should use explicit validation and match existing cross-database APIs. Do not assume strict typing across legacy files.

There is no declared formatter, linter, or formal contribution/branch convention in the repository. Use focused, reviewable changes and explain any compatibility or schema impact.

## Common tasks

### Syntax-check PHP

```sh
find . -type f -name '*.php' -not -path './include/config.php' -print0 |
  xargs -0 -n1 php -l
```

### Exercise a behavior

Use a disposable installed board and test both allowed and denied paths: guest/member/admin permissions, valid/invalid CSRF submissions, and each relevant database/storage mode. No automated test fixtures are checked in, so document the environment and manual steps in the change.

### Add a setting

Determine whether the setting belongs in generated `include/config.php`, board-level `config` rows, group permissions, or a plugin. Update installer defaults, admin UI, cache invalidation, and upgrade behavior as needed. Consult [Configuration](CONFIGURATION.md).

## Before opening a change

- Run PHP syntax lint on touched files and, where possible, the full PHP tree.
- Exercise the relevant flows in a local installation.
- Update the relevant docs/changelog for installation, configuration, schema, security, and behavior changes.
- Keep references in docs anchored to actual source locations and avoid claiming unsupported platform behavior.
