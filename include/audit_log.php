<?php

/**
 * Security audit log for FluxBB by Visman.
 *
 * Records security-relevant events with a pseudonymized fingerprint of the
 * actor: user id and name, action, target, a salted hash of the IP, a
 * salted hash of the user agent and the timestamp. Raw IP addresses are
 * never stored; the hashes cannot be reversed without the forum's
 * cookie_seed, and comparing two rows still tells apart two actors.
 *
 * Events are written by the pages themselves (login, logout, profile,
 * posting, moderation, admin plugins, uploads). Logging failures never
 * break the request: if the table cannot be created or written to, the
 * event is silently dropped.
 *
 * The table is created lazily on first use — the same pattern the bundled
 * security addons use (see addons/security_for_login.php) — so no run of
 * db_update.php is needed and the log works identically on existing
 * installations.
 *
 * Copyright (C) 2025 FluxBB by Visman contributors
 * License: http://www.gnu.org/licenses/gpl.html GPL version 2 or higher
 */

declare(strict_types=1);

// Make sure no one attempts to run this script "directly"
if (!defined('PUN'))
	exit;

if (!function_exists('audit_log'))
{
	function audit_log(string $action, string $target = ''): void
	{
		global $db, $pun_user, $pun_config, $cookie_seed;

		// Never let a logging problem break the request.
		try
		{
			if (!audit_log_ready())
				return;

			$ip_hash = hash('sha256', get_remote_address() . '|' . (string) $cookie_seed);
			$ua_hash = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . (string) $cookie_seed);
			$user_id = (int) ($pun_user['id'] ?? 0);
			$username = (string) ($pun_user['username'] ?? '');

			$db->query('INSERT INTO ' . $db->prefix . 'audit_log (user_id, username, action, target, ip_hash, ua_hash, logged) VALUES(' . $user_id . ', \'' . $db->escape($username) . '\', \'' . $db->escape($action) . '\', \'' . $db->escape($target) . '\', \'' . $ip_hash . '\', \'' . $ua_hash . '\', ' . time() . ')');
		}
		catch (Throwable $e)
		{
			// swallowed on purpose: auditing must never take the forum down
		}
	}
}

if (!function_exists('audit_log_ready'))
{
	function audit_log_ready(): bool
	{
		global $db, $pun_config;

		static $ready = null;
		if (null !== $ready)
			return $ready;

		if (isset($pun_config['o_audit_log']) && '1' === (string) $pun_config['o_audit_log'])
			return $ready = true;

		// Table missing (first use): create it. An error here (for example
		// a concurrent request created it first) is not fatal — the final
		// table_exists() check decides.
		if (! $db->table_exists('audit_log'))
		{
			$schema = [
				'FIELDS' => [
					'id'       => ['datatype' => 'SERIAL', 'allow_null' => false],
					'user_id'  => ['datatype' => 'INT(10) UNSIGNED', 'allow_null' => false, 'default' => '0'],
					'username' => ['datatype' => 'varchar(200)', 'allow_null' => false, 'default' => "''"],
					'action'   => ['datatype' => 'varchar(50)', 'allow_null' => false, 'default' => "''"],
					'target'   => ['datatype' => 'varchar(255)', 'allow_null' => false, 'default' => "''"],
					'ip_hash'  => ['datatype' => 'char(64)', 'allow_null' => false, 'default' => "''"],
					'ua_hash'  => ['datatype' => 'char(64)', 'allow_null' => false, 'default' => "''"],
					'logged'   => ['datatype' => 'INT(10) UNSIGNED', 'allow_null' => false, 'default' => '0'],
				],
				'PRIMARY KEY' => ['id'],
				'INDEXES' => [
					'user_id_idx' => ['user_id'],
					'action_idx'  => ['action'],
					'logged_idx'  => ['logged'],
				],
			];

			$db->create_table('audit_log', $schema);
		}

		if (! $db->table_exists('audit_log'))
			return $ready = false;

		$db->query('INSERT INTO ' . $db->prefix . 'config (conf_name, conf_value) VALUES(\'o_audit_log\', \'1\')');

		// Refresh the config cache so the next request skips this block.
		if (!defined('FORUM_CACHE_FUNCTIONS_LOADED'))
		{
			if (file_exists(PUN_ROOT . 'include/cache.php'))
				require PUN_ROOT . 'include/cache.php';
		}
		if (function_exists('generate_config_cache'))
			generate_config_cache();

		return $ready = true;
	}
}
