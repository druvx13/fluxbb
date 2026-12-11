# Module reference

This reference groups the page-oriented source into its public route files and shared implementation modules. Most route files are direct PHP entry points rather than classes with exported interfaces; page behavior is selected by query/form parameters. Citations link to representative source anchors, not a complete list of every internal helper.

## Public and operational pages

| Script | Responsibility |
|---|---|
| `index.php` | Board index and forum/category listing. |
| `viewforum.php`, `viewtopic.php` | Forum topic listing and topic/post display. |
| `post.php`, `edit.php`, `delete.php` | Create/reply to, edit, and remove posts or topics subject to permissions. |
| `login.php`, `register.php`, `profile.php`, `userlist.php` | Authentication, account creation/profile settings, and member listing. |
| `search.php` | Search form, result listing, and user/topic/post searches. |
| `moderate.php`, `re.php`, `misc.php` | Moderation actions, reports, subscriptions, read markers, and utility actions. |
| `help.php` | Board-provided BBCode and usage help. |
| `extern.php` | Syndication, online user, and statistics integration outputs. |
| `upfiles.php` | Upload, attachment listing/removal, and validated download endpoint. |
| `pjq.php` | Authenticated quote fragment retrieval for posts and private messages. |
| `pmsnew.php` | Private-message actions and navigation. |

The main startup include is `include/common.php`; representative request setup appears in `viewforum.php` and `post.php`. `extern.php` documents its action, output, and filter parameters in its opening comment (lines 12–44). `pjq.php` checks board visibility and login before returning a quote fragment (lines 8–48).

## Administration

`admin_loader.php` is the plugin loader; `admin_index.php` is the administration landing page. Direct admin pages include `admin_bans.php`, `admin_categories.php`, `admin_censoring.php`, `admin_forums.php`, `admin_groups.php`, `admin_maintenance.php`, `admin_options.php`, `admin_permissions.php`, `admin_reports.php`, `admin_statistics.php`, and `admin_users.php`. These pages define the admin-console flag, load the shared bootstrap, and enforce administrative authorization.

Bundled admin plugins in `plugins/` are `AP_BBCodes.php`, `AP_Fancybox.php`, `AP_MergePosts.php`, `AP_Not_Sum.php`, `AP_PMS_New.php`, `AP_Poll.php`, `AP_Security.php`, `AP_Smilies.php`, `AP_Timelimit.php`, and `AP_Upload.php`. They are installed/configured through the admin plugin interface. Their settings are stored in the `config` table; the source is the definitive reference for each plugin's controls.

## Shared modules

| Module | Role |
|---|---|
| `include/common.php` | Bootstrap, configuration load, adapter selection, revision validation, response headers, user context, ban/maintenance/online processing. |
| `include/functions.php` | Shared database-independent helpers, cookie and password handling, proxy-aware client identity, CSRF, formatting, and output helpers. Key helper definitions include `forum_hmac`, `csrf_hash`, `pun_csrf_token`, and `forum_password_verify`. |
| `include/dblayer/common_db.php` and `include/dblayer/*.php` | Driver selection and connection/query/schema/transaction adapters. |
| `include/parser.php`, `include/bbcode.inc.php`, `include/poll.php` | Post parsing, BBCode and poll behavior. |
| `include/cache.php`, `include/search_idx.php` | Configuration/ban caches and full-text search indexing helpers. |
| `include/upload.php`, `include/uploadf.php`, `include/uploadp.php` | Upload configuration, file operations, image/thumbnail helpers, and policy logic. |
| `include/security_headers.php`, `include/audit_log.php` | Shared response headers and on-demand `audit_log` persistence. |
| `include/pms_new/` | Private-messaging domain helpers, page header, and split model/query modules under `mdl/`. |
| `include/user_agent.php` | User-agent parsing and image mapping helpers. |
| `include/addons.php` | Add-on manager and hook lifecycle. |

The modules predominantly communicate through global variables and direct SQL, not declared dependency injection. Do not treat internal functions as stable external APIs.

The private-message `mdl/` source files are `blocked.php`, `blockedq.php`, `blocking.php`, `close.php`, `closeq.php`, `del.php`, `edit.php`, `list.php`, `listq.php`, `new.php`, `newq.php`, `post.php`, `save.php`, `saveq.php`, `send.php`, and `topic.php`. Their naming indicates operation/query groupings, but the code in each file is authoritative for the exact behavior.

## Presentation and localization

- `include/template/` holds shared templates.
- `lang/English`, `lang/French`, and `lang/Russian` hold page/admin strings and mail templates.
- `style/` contains named themes and shared styles. `style/codeblocks.css` and `style/hljs-theme.css` support code blocks.
- `js/` contains page scripts and local browser libraries; `hljs.min.js` is the bundled syntax highlighter.
- `img/` contains themes, avatars, upload storage, smilies, and user-agent assets.

The assets are deployed as static files; no frontend bundler is configured.

## Maintenance entry points

`install.php` writes initial configuration and creates the fresh-install schema. `db_update.php` handles existing-board migrations and rebuilds. The bootstrap redirects to the updater when stored revisions lag `FORUM_DB_REVISION`, `FORUM_SI_REVISION`, `FORUM_PARSER_REVISION`, or `FORUM_VER_REVISION` (`include/common.php`, lines 109–118).
