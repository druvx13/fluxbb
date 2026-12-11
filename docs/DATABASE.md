# Database reference

The database schema is created by `install.php` through the selected adapter, not by standalone SQL migrations. The fresh-install schema below records all declared tables and columns. The exact data types, nullability, defaults, and engine-specific adjustments remain authoritative in the cited schema arrays because the types are translated per database engine.

## Tables and columns

| Table | Columns (all declared fields) | Primary/unique key | Secondary indexes |
|---|---|---|---|
| `bans` | `id`, `username`, `ip`, `email`, `message`, `expire`, `ban_creator` | PK `id` | `username_idx(username)` |
| `categories` | `id`, `cat_name`, `disp_position` | PK `id` | — |
| `censoring` | `id`, `search_for`, `replace_with` | PK `id` | — |
| `config` | `conf_name`, `conf_value` | PK `conf_name` | — |
| `forum_perms` | `group_id`, `forum_id`, `read_forum`, `post_replies`, `post_topics` | PK (`group_id`, `forum_id`) | — |
| `forums` | `id`, `forum_name`, `forum_desc`, `redirect_url`, `moderators`, `num_topics`, `num_posts`, `last_post`, `last_post_id`, `last_poster`, `last_topic`, `sort_by`, `disp_position`, `cat_id`, `no_sum_mess`, `parent_forum_id` | PK `id` | — |
| `groups` | `g_id`, `g_title`, `g_user_title`, `g_promote_min_posts`, `g_promote_next_group`, `g_moderator`, `g_mod_edit_users`, `g_mod_rename_users`, `g_mod_change_passwords`, `g_mod_ban_users`, `g_mod_promote_users`, `g_read_board`, `g_view_users`, `g_post_replies`, `g_post_topics`, `g_edit_posts`, `g_delete_posts`, `g_delete_topics`, `g_post_links`, `g_set_title`, `g_search`, `g_search_users`, `g_send_email`, `g_post_flood`, `g_search_flood`, `g_email_flood`, `g_report_flood`, `g_deledit_interval`, `g_pm`, `g_pm_limit` | PK `g_id` | — |
| `online` | `user_id`, `ident`, `logged`, `idle`, `last_post`, `last_search`, `witt_data` | Unique (`user_id`, `ident`) | `ident_idx(ident)`, `logged_idx(logged)` |
| `posts` | `id`, `poster`, `poster_id`, `poster_ip`, `poster_email`, `message`, `hide_smilies`, `edit_post`, `posted`, `edited`, `edited_by`, `user_agent`, `topic_id` | PK `id` | `topic_id_idx(topic_id)`, `multi_idx(poster_id, topic_id)` |
| `reports` | `id`, `post_id`, `topic_id`, `forum_id`, `reported_by`, `created`, `message`, `zapped`, `zapped_by` | PK `id` | `zapped_idx(zapped)` |
| `search_cache` | `id`, `ident`, `search_data` | PK `id` | `ident_idx(ident)` |
| `search_matches` | `post_id`, `word_id`, `subject_match` | No declared PK | `word_id_idx(word_id)`, `post_id_idx(post_id)` |
| `search_words` | `id`, `word` | PK `word` (MySQL/PostgreSQL); SQLite uses PK `id` and unique `word_idx(word)` | `id_idx(id)` |
| `topic_subscriptions` | `user_id`, `topic_id` | PK (`user_id`, `topic_id`) | — |
| `forum_subscriptions` | `user_id`, `forum_id` | PK (`user_id`, `forum_id`) | — |
| `topics` | `id`, `poster`, `subject`, `posted`, `first_post_id`, `last_post`, `last_post_id`, `last_poster`, `num_views`, `num_replies`, `closed`, `sticky`, `stick_fp`, `moved_to`, `forum_id`, `poll_type`, `poll_time`, `poll_term`, `poll_kol` | PK `id` | `forum_id_idx(forum_id)`, `moved_to_idx(moved_to)`, `last_post_idx(last_post)`, `first_post_id_idx(first_post_id)` |
| `pms_new_block` | `bl_id`, `bl_user_id` | No declared PK | `bl_id_idx(bl_id)`, `bl_user_id_idx(bl_user_id)` |
| `pms_new_posts` | `id`, `poster`, `poster_id`, `poster_ip`, `message`, `hide_smilies`, `posted`, `edited`, `edited_by`, `post_new`, `topic_id` | PK `id` | `topic_id_idx(topic_id)`, `multi_idx(poster_id, topic_id)` |
| `pms_new_topics` | `id`, `topic`, `starter`, `starter_id`, `to_user`, `to_id`, `replies`, `last_posted`, `last_poster`, `see_st`, `see_to`, `topic_st`, `topic_to` | PK `id` | `multi_idx_st(starter_id, topic_st)`, `multi_idx_to(to_id, topic_to)` |
| `users` | `id`, `group_id`, `username`, `password`, `email`, `title`, `realname`, `url`, `jabber`, `icq`, `msn`, `aim`, `yahoo`, `location`, `signature`, `disp_topics`, `disp_posts`, `email_setting`, `notify_with_post`, `auto_notify`, `show_smilies`, `show_img`, `show_img_sig`, `show_avatars`, `show_sig`, `timezone`, `dst`, `time_format`, `date_format`, `language`, `style`, `num_posts`, `last_post`, `last_search`, `last_email_sent`, `last_report_sent`, `registered`, `registration_ip`, `last_visit`, `admin_note`, `activate_string`, `activate_key`, `messages_enable`, `messages_email`, `messages_flag`, `messages_new`, `messages_all`, `pmsn_last_post`, `warning_flag`, `warning_all`, `gender` | PK `id`; unique `username_idx(username)` | `registered_idx(registered)` |
| `smilies` | `id`, `image`, `text`, `disp_position` | PK `id` | — |
| `warnings` | `id`, `poster`, `poster_id`, `posted`, `message` | PK `id` | — |
| `poll` | `tid`, `question`, `field`, `choice`, `votes` | PK (`tid`, `question`, `field`) | — |
| `poll_voted` | `tid`, `uid`, `rez` | PK (`tid`, `uid`) | — |
| `audit_log` | `id`, `user_id`, `username`, `action`, `target`, `ip_hash`, `ua_hash`, `logged` | PK `id` | `user_id_idx(user_id)`, `action_idx(action)`, `logged_idx(logged)` |

`install.php` creates 24 base tables (anchors include `install.php#L640`, `#L663`, `#L686`, `#L704`, `#L738`, `#L819`, `#L976`, `#L1033`, `#L1104`, `#L1157`, `#L1186`, `#L1213`, `#L1241`, `#L1260`, `#L1279`, `#L1386`, `#L1408`, `#L1470`, `#L1546`, `#L1798`, `#L1826`, `#L1886`, `#L1920`, and `#L1940`). `audit_log` is an additional table created lazily when auditing is first used; its fields and indexes are in `include/audit_log.php#L82-L97`.

### Declared column types and nullability

The following compact inventory preserves the adapter-neutral type and nullability declarations. `SERIAL` and integer/text types are translated by each adapter; backend-specific definitions and defaults are in the installer source at the anchors above. `audit_log` uses `include/audit_log.php#L82-L96`.

```text
bans: id SERIAL NOT NULL; username VARCHAR(200) NULL; ip VARCHAR(255) NULL; email VARCHAR(80) NULL; message VARCHAR(255) NULL; expire INT(10) UNSIGNED NULL; ban_creator INT(10) UNSIGNED NOT NULL
categories: id SERIAL NOT NULL; cat_name VARCHAR(80) NOT NULL; disp_position INT(10) NOT NULL
censoring: id SERIAL NOT NULL; search_for VARCHAR(60) NOT NULL; replace_with VARCHAR(60) NOT NULL
config: conf_name VARCHAR(190) NOT NULL; conf_value TEXT NULL
forum_perms: group_id INT(10) NOT NULL; forum_id INT(10) NOT NULL; read_forum TINYINT(1) NOT NULL; post_replies TINYINT(1) NOT NULL; post_topics TINYINT(1) NOT NULL
forums: id SERIAL NOT NULL; forum_name VARCHAR(80) NOT NULL; forum_desc TEXT NULL; redirect_url VARCHAR(100) NULL; moderators TEXT NULL; num_topics MEDIUMINT(8) UNSIGNED NOT NULL; num_posts MEDIUMINT(8) UNSIGNED NOT NULL; last_post INT(10) UNSIGNED NULL; last_post_id INT(10) UNSIGNED NULL; last_poster VARCHAR(200) NULL; last_topic VARCHAR(255) NULL; sort_by TINYINT(1) NOT NULL; disp_position INT(10) NOT NULL; cat_id INT(10) UNSIGNED NOT NULL; no_sum_mess TINYINT(1) NOT NULL; parent_forum_id INT(10) UNSIGNED NOT NULL
groups: g_id SERIAL NOT NULL; g_title VARCHAR(50) NOT NULL; g_user_title VARCHAR(50) NULL; g_promote_min_posts INT(10) UNSIGNED NOT NULL; g_promote_next_group INT(10) UNSIGNED NOT NULL; g_moderator TINYINT(1) NOT NULL; g_mod_edit_users TINYINT(1) NOT NULL; g_mod_rename_users TINYINT(1) NOT NULL; g_mod_change_passwords TINYINT(1) NOT NULL; g_mod_ban_users TINYINT(1) NOT NULL; g_mod_promote_users TINYINT(1) NOT NULL; g_read_board TINYINT(1) NOT NULL; g_view_users TINYINT(1) NOT NULL; g_post_replies TINYINT(1) NOT NULL; g_post_topics TINYINT(1) NOT NULL; g_edit_posts TINYINT(1) NOT NULL; g_delete_posts TINYINT(1) NOT NULL; g_delete_topics TINYINT(1) NOT NULL; g_post_links TINYINT(1) NOT NULL; g_set_title TINYINT(1) NOT NULL; g_search TINYINT(1) NOT NULL; g_search_users TINYINT(1) NOT NULL; g_send_email TINYINT(1) NOT NULL; g_post_flood SMALLINT(6) NOT NULL; g_search_flood SMALLINT(6) NOT NULL; g_email_flood SMALLINT(6) NOT NULL; g_report_flood SMALLINT(6) NOT NULL; g_deledit_interval INT(10) NOT NULL; g_pm TINYINT(1) NOT NULL; g_pm_limit INT(10) UNSIGNED NOT NULL
online: user_id INT(10) UNSIGNED NOT NULL; ident VARCHAR(200) NOT NULL; logged INT(10) UNSIGNED NOT NULL; idle TINYINT(1) NOT NULL; last_post INT(10) UNSIGNED NULL; last_search INT(10) UNSIGNED NULL; witt_data VARCHAR(255) NOT NULL
posts: id SERIAL NOT NULL; poster VARCHAR(200) NOT NULL; poster_id INT(10) UNSIGNED NOT NULL; poster_ip VARCHAR(39) NULL; poster_email VARCHAR(80) NULL; message MEDIUMTEXT NULL; hide_smilies TINYINT(1) NOT NULL; edit_post TINYINT(1) NOT NULL; posted INT(10) UNSIGNED NOT NULL; edited INT(10) UNSIGNED NULL; edited_by VARCHAR(200) NULL; user_agent VARCHAR(255) NULL; topic_id INT(10) UNSIGNED NOT NULL
reports: id SERIAL NOT NULL; post_id INT(10) UNSIGNED NOT NULL; topic_id INT(10) UNSIGNED NOT NULL; forum_id INT(10) UNSIGNED NOT NULL; reported_by INT(10) UNSIGNED NOT NULL; created INT(10) UNSIGNED NOT NULL; message TEXT NULL; zapped INT(10) UNSIGNED NULL; zapped_by INT(10) UNSIGNED NULL
search_cache: id INT(10) UNSIGNED NOT NULL; ident VARCHAR(200) NOT NULL; search_data MEDIUMTEXT NULL
search_matches: post_id INT(10) UNSIGNED NOT NULL; word_id INT(10) UNSIGNED NOT NULL; subject_match TINYINT(1) NOT NULL
search_words: id SERIAL NOT NULL; word VARCHAR(20) NOT NULL
topic_subscriptions: user_id INT(10) UNSIGNED NOT NULL; topic_id INT(10) UNSIGNED NOT NULL
forum_subscriptions: user_id INT(10) UNSIGNED NOT NULL; forum_id INT(10) UNSIGNED NOT NULL
topics: id SERIAL NOT NULL; poster VARCHAR(200) NOT NULL; subject VARCHAR(255) NOT NULL; posted INT(10) UNSIGNED NOT NULL; first_post_id INT(10) UNSIGNED NOT NULL; last_post INT(10) UNSIGNED NOT NULL; last_post_id INT(10) UNSIGNED NOT NULL; last_poster VARCHAR(200) NULL; num_views MEDIUMINT(8) UNSIGNED NOT NULL; num_replies MEDIUMINT(8) UNSIGNED NOT NULL; closed TINYINT(1) NOT NULL; sticky TINYINT(1) NOT NULL; stick_fp TINYINT(1) NOT NULL; moved_to INT(10) UNSIGNED NULL; forum_id INT(10) UNSIGNED NOT NULL; poll_type TINYINT(4) NOT NULL; poll_time INT(10) UNSIGNED NOT NULL; poll_term TINYINT(4) NOT NULL; poll_kol INT(10) UNSIGNED NOT NULL
pms_new_block: bl_id INT(10) UNSIGNED NOT NULL; bl_user_id INT(10) UNSIGNED NOT NULL
pms_new_posts: id SERIAL NOT NULL; poster VARCHAR(200) NOT NULL; poster_id INT(10) UNSIGNED NOT NULL; poster_ip VARCHAR(39) NULL; message TEXT NULL; hide_smilies TINYINT(1) NOT NULL; posted INT(10) UNSIGNED NOT NULL; edited INT(10) UNSIGNED NULL; edited_by VARCHAR(200) NULL; post_new TINYINT(1) NOT NULL; topic_id INT(10) UNSIGNED NOT NULL
pms_new_topics: id SERIAL NOT NULL; topic VARCHAR(255) NOT NULL; starter VARCHAR(200) NOT NULL; starter_id INT(10) UNSIGNED NOT NULL; to_user VARCHAR(200) NOT NULL; to_id INT(10) UNSIGNED NOT NULL; replies MEDIUMINT(8) UNSIGNED NOT NULL; last_posted INT(10) UNSIGNED NOT NULL; last_poster TINYINT(1) NOT NULL; see_st INT(10) UNSIGNED NOT NULL; see_to INT(10) UNSIGNED NOT NULL; topic_st TINYINT(4) NOT NULL; topic_to TINYINT(4) NOT NULL
users: id SERIAL NOT NULL; group_id INT(10) UNSIGNED NOT NULL; username VARCHAR(200) NOT NULL; password VARCHAR(255) NOT NULL; email VARCHAR(80) NOT NULL; title VARCHAR(50) NULL; realname VARCHAR(40) NULL; url VARCHAR(100) NULL; jabber VARCHAR(80) NULL; icq VARCHAR(12) NULL; msn VARCHAR(80) NULL; aim VARCHAR(30) NULL; yahoo VARCHAR(30) NULL; location VARCHAR(30) NULL; signature TEXT NULL; disp_topics TINYINT(3) UNSIGNED NULL; disp_posts TINYINT(3) UNSIGNED NULL; email_setting TINYINT(1) NOT NULL; notify_with_post TINYINT(1) NOT NULL; auto_notify TINYINT(1) NOT NULL; show_smilies TINYINT(1) NOT NULL; show_img TINYINT(1) NOT NULL; show_img_sig TINYINT(1) NOT NULL; show_avatars TINYINT(1) NOT NULL; show_sig TINYINT(1) NOT NULL; timezone FLOAT NOT NULL; dst TINYINT(1) NOT NULL; time_format TINYINT(1) NOT NULL; date_format TINYINT(1) NOT NULL; language VARCHAR(25) NOT NULL; style VARCHAR(25) NOT NULL; num_posts INT(10) UNSIGNED NOT NULL; last_post INT(10) UNSIGNED NULL; last_search INT(10) UNSIGNED NULL; last_email_sent INT(10) UNSIGNED NULL; last_report_sent INT(10) UNSIGNED NULL; registered INT(10) UNSIGNED NOT NULL; registration_ip VARCHAR(39) NOT NULL; last_visit INT(10) UNSIGNED NOT NULL; admin_note VARCHAR(30) NULL; activate_string VARCHAR(255) NULL; activate_key VARCHAR(8) NULL; messages_enable TINYINT(1) NOT NULL; messages_email TINYINT(1) NOT NULL; messages_flag TINYINT(1) NOT NULL; messages_new INT(10) UNSIGNED NOT NULL; messages_all INT(10) UNSIGNED NOT NULL; pmsn_last_post INT(10) UNSIGNED NULL; warning_flag TINYINT(1) NOT NULL; warning_all INT(10) UNSIGNED NOT NULL; gender TINYINT(4) UNSIGNED NOT NULL
smilies: id SERIAL NOT NULL; image VARCHAR(40) NOT NULL; text VARCHAR(20) NOT NULL; disp_position TINYINT(4) UNSIGNED NOT NULL
warnings: id SERIAL NOT NULL; poster VARCHAR(200) NOT NULL; poster_id INT(10) UNSIGNED NOT NULL; posted INT(10) UNSIGNED NOT NULL; message TEXT NULL
poll: tid INT(10) UNSIGNED NOT NULL; question TINYINT(4) NOT NULL; field TINYINT(4) NOT NULL; choice VARCHAR(255) NOT NULL; votes INT(10) UNSIGNED NOT NULL
poll_voted: tid INT(10) UNSIGNED NOT NULL; uid INT(10) UNSIGNED NOT NULL; rez TEXT NULL
audit_log: id SERIAL NOT NULL; user_id INT(10) UNSIGNED NOT NULL; username VARCHAR(200) NOT NULL; action VARCHAR(50) NOT NULL; target VARCHAR(255) NOT NULL; ip_hash CHAR(64) NOT NULL; ua_hash CHAR(64) NOT NULL; logged INT(10) UNSIGNED NOT NULL
```

## Relationships and integrity

The application treats these integer columns as relationships:

- `users.group_id` → `groups.g_id`.
- `forums.cat_id` → `categories.id`; `forums.parent_forum_id` → `forums.id`.
- `forum_perms.group_id`/`forum_id` → groups/forums.
- `topics.forum_id` → `forums.id`; `topics.first_post_id`/`last_post_id` and `posts.topic_id` connect topics and posts.
- `posts.poster_id` → `users.id`; `reports.post_id`/`topic_id`/`forum_id` and `reported_by` refer to post/topic/forum/user records.
- `topic_subscriptions` and `forum_subscriptions` connect users to topics/forums.
- `poll` and `poll_voted` use topic IDs; votes use user IDs.
- `pms_new_topics` and `pms_new_posts` connect private-message participants and message posts.

These are application-level relationships, not declared foreign keys in the installer schema. Referential cleanup and denormalized counters are handled by page/updater code. The key definitions in the table above are the declared primary/unique keys; indexes are not substitutes for referential constraints.

## Adapter and migrations

`include/dblayer/common_db.php` dispatches `mysql`/`mysqli` to the MySQLi layer, the `*_innodb` labels to its InnoDB variant, `pgsql` to PostgreSQL, and `sqlite3` to SQLite. The installer uses adapter schema APIs and conditionally changes selected index definitions for MySQL-family backends. Table prefixes are configured as `$db_prefix`.

`include/common.php` compares stored database, search-index, parser, and code revisions before ordinary requests continue (lines 109–118); `db_update.php` contains the upgrade stages. Back up before running the updater. No migration rollback framework is present.

## Backup and restore

Back up a consistent database snapshot, `include/config.php`, and the upload/avatar directories. If private uploads are enabled, include the external `PUN_UPFILES_DIR`. Cache files are generated and can be rebuilt; they are not a substitute for backing up data.

- SQLite: take a consistent copy using SQLite's backup facility or stop writes before copying the database file.
- MySQL/MariaDB: use the database server's logical or physical backup procedure and preserve character-set/collation settings.
- PostgreSQL: use PostgreSQL's native dump/restore tools.

Restore the database and matching filesystem/configuration snapshot together. Confirm table prefix, credentials, base URL, permissions, and upload paths before reopening the site. Exact commands depend on the database deployment; credentials should be supplied through protected option files or secret handling, not shell history.
