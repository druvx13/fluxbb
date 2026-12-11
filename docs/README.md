# Documentation index

This index links the operator, maintainer, and contributor guides for the druvx13-maintained FluxBB fork. The canonical source repository is [druvx13/fluxbb](https://github.com/druvx13/fluxbb). Documentation reflects the checked-in source at the time of writing; where source artifacts or runtime evidence are absent, that limitation is called out rather than inferred.

## Start here

- [Project README](../README.md) — purpose, requirements, quick installation and local run.
- [Repository analysis](REPOSITORY_ANALYSIS.md) — inventory, languages, source evidence, known documentation gaps, and repository history.
- [Installation](INSTALLATION.md) — fresh install and upgrade steps.

## Technical reference

- [Architecture](ARCHITECTURE.md) — bootstrap and request flow.
- [Modules](MODULES.md) — page families and shared components.
- [HTTP and integration interfaces](API.md) — web pages, syndication, uploads, and quote requests.
- [Database](DATABASE.md) — installer schema, table/column inventory, keys, adapters, and maintenance.
- [Configuration](CONFIGURATION.md) — generated settings, optional constants, and runtime configuration.

## Operating and contributing

- [Deployment](DEPLOYMENT.md) — production hardening, backups, upgrades, and rollback.
- [Development](DEVELOPMENT.md) — repository workflow and local setup.
- [Testing](TESTING.md) — reproducible checks and current test-plan limitations.
- [Security](SECURITY.md) — implemented controls, threat boundaries, and reporting.
- [Troubleshooting](TROUBLESHOOTING.md) — installation, database, upload, and runtime diagnostics.
- [Contributing](../CONTRIBUTING.md) — change and documentation workflow.
- [Code of Conduct](../CODE_OF_CONDUCT.md) — expectations for project participation.

## Existing project records

- [Changelog](../CHANGELOG.md)
- [Fix notes](../FIXES.md)
- [Legacy test plan](../TESTPLAN.md)
- [License text](../COPYING)

No license recommendation is needed: the source tree already ships `COPYING`.

## Documentation maintenance

Keep these pages versioned with the source and update them in the same pull request as behavior, schema, configuration, or operational changes. Review relative links and source line anchors whenever files move. The repository currently has no CI workflow; adding a documentation job for Markdown linting, link checking, and Mermaid rendering would provide repeatable validation.
