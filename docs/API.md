# HTTP and integration interfaces

FluxBB is a server-rendered PHP application, not a REST API. Its interfaces consist of browser pages and forms, plus a small set of syndication and AJAX-like endpoints. There is no OpenAPI document, universal JSON error contract, or versioned API prefix in this repository.

## Page routes

Each top-level PHP script is a direct URL. Page scripts generally return HTML and use GET parameters to select a view/action and POST forms for state changes. Their authorization and validation are page-specific. The principal routes and feature groupings are listed in [Modules](MODULES.md). There is no promise that an internal page action is a supported external API.

## Syndication and board information: `extern.php`

`extern.php` accepts `action`, `type`, `fid`, `nfid`, `tid`, `show`, and `order` parameters (opening comment, lines 12–44).

| Parameter | Meaning |
|---|---|
| `action` | `feed` (default), `online`, `online_full`, or `stats`. Legacy `active`/`new` aliases map to feed order. |
| `type` | For feeds: `rss`, `atom`, `xml`, or `html`; defaults to `html`, and invalid values fall back to `html`. RSS output is RSS 2.0; Atom output is Atom 1.0. |
| `fid` | One or more forum IDs to include. |
| `nfid` | Forum IDs to exclude. |
| `tid` | Topic ID whose posts are included; takes precedence over forum filters. |
| `show` | Number of feed results; documented range 1–50, default 15. |
| `order` | `last_post` or `posted` feed ordering. |

The board read permission is checked before output; guests may be challenged with HTTP Basic authentication when credentials are supplied/required (`extern.php`, lines 60–92). The response is HTML/XML/RSS/Atom according to action and type; there is no JSON contract.

## Uploads and downloads: `upfiles.php`

The upload page requires a readable board, a non-guest user, upload configuration, and appropriate group settings. It supports browser/AJAX behavior; exact upload fields and JSON result shape are defined in the handler and `include/upload.php`, not by a separate schema.

The read-only download endpoint is:

```text
GET upfiles.php?action=download&uid=<owner-user-id>&file=<stored-basename>[&mini=1]
```

- Files are addressed by owner ID and basename, not an arbitrary filesystem path.
- The handler validates the basename, resolves the path under that owner's storage directory, and returns 404 for invalid/missing/out-of-root files (`upfiles.php`, `upf_download_file()`).
- Content type is sniffed when `fileinfo` is available. Only allowlisted extension/MIME pairs are inline; otherwise the response is `application/octet-stream` with attachment disposition.
- Download responses include content length, `nosniff`, a sandbox CSP, `X-Frame-Options: DENY`, and private caching (`upfiles.php`, `upf_send_file()`).
- Downloads are read-only and do not require a CSRF token. Board-read authorization still applies; published files can be fetched by guests on boards they may read.

Private storage links are generated for uploads stored outside the web root using `PUN_UPFILES_DIR`; previous classic-storage links are not automatically migrated. See [Installation](INSTALLATION.md).

## Quote fragments: `pjq.php`

`pjq.php` accepts POST `action` and `id`. `action=quote` returns a `<quote_post>…</quote_post>` fragment after checking visibility of the associated forum/topic. `action=pmquote` additionally requires private messaging enabled and the caller to be sender or recipient. Unknown actions and inaccessible/missing records return a localized error string (`pjq.php`, lines 14–48). It does not declare a JSON response.

## Authentication, CSRF, and errors

User-facing mutation forms use the forum's CSRF helpers (`include/functions.php`, `csrf_hash()` and `pun_csrf_token()`); state-changing actions are expected to follow the local form pattern. This is not a blanket API guarantee: check the relevant page handler before automating it. Page errors commonly use localized HTML/message helpers; HTTP status codes and bodies are not uniform. No general rate-limit headers or API quota contract are documented.

## Integrator guidance

- Use RSS/Atom feeds for read-only topic syndication rather than scraping internal HTML where practical.
- Do not automate admin or mutation actions without following their form token and permission checks.
- Treat URLs, form fields, and page action names as implementation-specific; compatibility across releases is not promised.
- Do not expose `include/config.php`, cache internals, or the database file through the web server.
