<?php

/**
 * Central security response headers for FluxBB by Visman.
 *
 * Sending these headers from PHP (instead of .htaccess, which many shared
 * hosts do not allow — "Header" needs AllowOverride FileInfo and the
 * conditional forms need Apache 2.4.10+) makes them work on every host,
 * including hosts with AllowOverride None.
 *
 * This file is a drop-in part of the forum bootstrap: include/common.php
 * requires it right after output buffering starts, so every regular
 * response carries the headers. Responses that need a stricter policy
 * (upfiles.php?action=download) simply send their own header afterwards —
 * a repeated header() call replaces the one sent here.
 *
 * Copyright (C) 2025 FluxBB by Visman contributors
 * License: http://www.gnu.org/licenses/gpl.html GPL version 2 or higher
 */

declare(strict_types=1);

// Make sure no one attempts to run this script "directly"
if (!defined('PUN'))
	exit;

if (!function_exists('forum_send_security_headers'))
{
	function forum_send_security_headers(): void
	{
		// Only once per request.
		if (defined('PUN_SECURITY_HEADERS_SENT'))
			return;
		define('PUN_SECURITY_HEADERS_SENT', 1);

		// Content-Security-Policy. The forum still uses inline scripts and
		// styles in its templates, editor and popups, and posts may embed
		// remote images and media frames, so those sources stay open while
		// everything dangerous is closed: no plugins/objects, no framing by
		// other sites, no form posts to other origins, no foreign base.
		// Boards that want a stricter policy can define('FORUM_CSP', '...')
		// in include/config.php.
		$csp = defined('FORUM_CSP') && is_string(FORUM_CSP) && '' !== FORUM_CSP
			? FORUM_CSP
			: "default-src 'self'; img-src * data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; font-src 'self' data:; connect-src 'self'; media-src *; object-src 'none'; frame-src http: https:; child-src http: https:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

		// X-Frame-Options is kept as defense in depth for old browsers.
		// FORUM_FRAME_OPTIONS (include/config.php) may set a valid
		// alternative; "deny" is used whenever none is configured, so
		// admin-defined garbage can never accidentally remove the header.
		$xfo = 'deny';
		if (defined('FORUM_FRAME_OPTIONS') && preg_match('/^(?:allow-from|deny|sameorigin)/i', FORUM_FRAME_OPTIONS))
			$xfo = FORUM_FRAME_OPTIONS;

		header('X-Frame-Options: ' . $xfo);
		header('X-Content-Type-Options: nosniff');
		header('Referrer-Policy: strict-origin-when-cross-origin');
		header('Permissions-Policy: accelerometer=(),ambient-light-sensor=(),autoplay=(),battery=(),camera=(),display-capture=(),document-domain=(),encrypted-media=(),fullscreen=(self),geolocation=(),gyroscope=(),magnetometer=(),microphone=(),midi=(),payment=(),picture-in-picture=(),sync-xhr=(self),usb=()');
		header('Content-Security-Policy: ' . $csp);

		// HSTS only makes sense on an HTTPS response (sending it from HTTP
		// is ignored by browsers and flagged by scanners).
		if ('https' === get_current_protocol())
			header('Strict-Transport-Security: max-age=31536000');
	}
}
