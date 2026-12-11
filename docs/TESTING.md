# Testing

The checked-in repository has no test directory, automated test runner, CI workflow, or `scripts/` directory. `TESTPLAN.md` describes broader execution results, but the specific harnesses named there are absent, so those results cannot be independently rerun from this snapshot.

## Reproducible checks

### PHP syntax lint

Run from the repository root:

```sh
find . -type f -name '*.php' -not -path './include/config.php' -print0 |
  xargs -0 -n1 php -l
```

This checks syntax only; it does not test PHP extension availability, database compatibility, HTTP behavior, security policy, or browser-side JavaScript.

### Manual staging smoke test

Use a disposable database and non-production credentials. Verify:

1. Fresh install and configuration-file creation.
2. Guest board read access and guest restrictions.
3. Login/logout and administrator authorization.
4. Forum/topic/post creation and editing.
5. Search, profile settings, subscriptions, and private messages if enabled.
6. Upload validation and successful retrieval in the selected storage mode.
7. Admin settings/plugins and a post-upgrade request.
8. PHP/web-server/database logs at `E_ALL` visibility and normal production error-display settings.

Test a forbidden action as well as a successful path for each authorization-sensitive feature. Use throwaway test files/accounts and remove them after testing.

## Existing test-plan caveat

`TESTPLAN.md` claims end-to-end runs, a PHP version matrix, static checks, and parser/proxy harnesses. It references the following artifacts, none of which exist in the checked-in tree:

- `scripts/restrictive_host_test.sh`
- `scripts/e2e_test.sh`
- `scripts/functions_unit_test.php`
- `scripts/modernization_check.py`
- `scripts/parser_unit_test.php`

Consequently, do not report those counts as a current CI result or as verified by a maintainer using this checkout. The plan's environment, fixtures, and machine-readable output are also not supplied. Retain the document as historical project evidence only until the harness is restored and results rerun.

## Coverage and CI

There is no checked-in coverage configuration or CI job, so no current coverage percentage can be established. A documentation/code change should be checked with syntax lint and a relevant staging scenario. Changes to SQL/schema should be exercised against each supported adapter where possible; uploads should include extension/MIME mismatch and private/classic storage scenarios.
