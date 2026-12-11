# Contributing

Contributions should preserve the behavior of the druvx13-maintained FluxBB fork and should include enough evidence for another maintainer to review the change. The [canonical repository](https://github.com/druvx13/fluxbb) contains no formal branch, commit-message, CLA, or code-review policy; the workflow below is a practical baseline, not an existing project mandate.

## Before making a change

1. Read the relevant source and docs, especially [Development](docs/DEVELOPMENT.md), [Testing](docs/TESTING.md), and [Security](docs/SECURITY.md).
2. Keep the change scoped. Explain any compatibility impact, database migration, new configuration, and upgrade requirement.
3. Do not include `include/config.php`, credentials, production data, generated cache, logs, or user uploads.

## Implementation and review

- Follow neighboring procedural PHP and global/bootstrap conventions.
- Preserve permission checks, CSRF validation, escaping, and adapter compatibility.
- Update all relevant language packs, styles, and docs when behavior or UI changes.
- For schema changes, update both the fresh-install definitions and `db_update.php`; consider MySQL-family, PostgreSQL, and SQLite behavior.
- Include a focused reproduction or manual test procedure. Run PHP syntax lint and the relevant staging scenario; there is no checked-in automated test suite.
- Keep review notes factual. Do not claim test coverage or passing harness runs that are not available in the branch.

## Documentation contributions

Treat docs as versioned source. Update the README/index and the relevant architecture, API, database, configuration, install, security, or troubleshooting reference in the same change. Cite source paths/line anchors for non-obvious claims, mark unknowns clearly, and remove stale instructions when the implementation changes.

## Submitting

Use the repository's current hosting platform to submit a focused pull request if contributions are enabled. Describe the problem, change, affected compatibility surface, manual checks performed, and any migration/rollback considerations. Follow the [Code of Conduct](CODE_OF_CONDUCT.md). There is no checked-in issue template; follow current maintainer instructions when reporting issues.
