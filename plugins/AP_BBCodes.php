<?php

/**
 * AP_BBCodes.php — manage the extended BBCode tags of this package.
 *
 * The extended tags (sup, sub, mark, kbd, strike, left, font, bg, abbr,
 * acronym, table, tr, th, td, video, audio, youtube) can each be
 * enabled or disabled here. A disabled tag is shown as literal text in
 * posts. The core tags (b, i, u, s, color, size, url, email, img, quote,
 * code, list, ...) are always enabled.
 *
 * Copyright (C) 2026 FluxBB by Visman contributors
 * License: http://www.gnu.org/licenses/gpl.html GPL version 2 or higher
 */

// Make sure no one attempts to run this script "directly"
if (!defined('PUN'))
	exit;

// Tell admin_loader.php that this is indeed a plugin and that it is loaded
define('PUN_PLUGIN_LOADED', 1);
define('PLUGIN_URL', pun_htmlspecialchars('admin_loader.php?plugin='.$plugin));

// The extended tag list and their enabled state live in the parser
require_once PUN_ROOT.'include/parser.php';

// Load language file
if (file_exists(PUN_ROOT.'lang/'.$admin_language.'/admin_plugin_bbcodes.php'))
	require PUN_ROOT.'lang/'.$admin_language.'/admin_plugin_bbcodes.php';
else
	require PUN_ROOT.'lang/English/admin_plugin_bbcodes.php';

// Any action must be confirmed by token
if (!empty($_POST))
{
	if (function_exists('csrf_hash'))
		confirm_referrer('AP_BBCodes.php');
	else
		check_csrf($_POST['csrf_hash'] ?? '');

	foreach (bbcode_ext_tags() as $tag)
	{
		$value = isset($_POST['tag_'.$tag]) ? '1' : '0';
		$db->query('DELETE FROM '.$db->prefix.'config WHERE conf_name = \'o_bbcode_'.$tag.'\'') or error('Unable to delete config entry', __FILE__, __LINE__, $db->error());
		$db->query('INSERT INTO '.$db->prefix.'config (conf_name, conf_value) VALUES (\'o_bbcode_'.$tag.'\', \''.$value.'\')') or error('Unable to add config entry', __FILE__, __LINE__, $db->error());
	}

	if (!defined('FORUM_CACHE_FUNCTIONS_LOADED'))
		require PUN_ROOT.'include/cache.php';

	generate_config_cache();

	redirect(PLUGIN_URL, $lang_admin_plugin_bbcodes['Saved redirect']);
}
else
{
	// Display the admin navigation menu
	generate_admin_menu($plugin);

?>
	<div class="plugin blockform">
		<h2><span><?php echo $lang_admin_plugin_bbcodes['Plugin title'] ?></span></h2>
		<div class="box">
			<form method="post" action="<?php echo PLUGIN_URL ?>">
				<input type="hidden" name="csrf_hash" value="<?php echo function_exists('csrf_hash') ? csrf_hash('AP_BBCodes.php') : pun_csrf_token(); ?>" />
				<p class="submittop"><input type="submit" name="save" value="<?php echo $lang_admin_plugin_bbcodes['Save'] ?>" tabindex="2" /></p>
				<div class="inform">
					<fieldset>
						<legend><?php echo $lang_admin_plugin_bbcodes['Core heading'] ?></legend>
						<div class="infldset">
							<p><?php echo $lang_admin_plugin_bbcodes['Core intro'] ?></p>
							<p><code><?php echo $lang_admin_plugin_bbcodes['Core list'] ?></code></p>
						</div>
					</fieldset>
				</div>
				<div class="inform">
					<fieldset>
						<legend><?php echo $lang_admin_plugin_bbcodes['Ext heading'] ?></legend>
						<div class="infldset">
							<p><?php echo $lang_admin_plugin_bbcodes['Ext intro'] ?></p>
							<table cellspacing="0">
							<thead>
								<tr>
									<th class="tcl" scope="col"><?php echo $lang_admin_plugin_bbcodes['Tag'] ?></th>
									<th class="tc2" scope="col"><?php echo $lang_admin_plugin_bbcodes['Example'] ?></th>
									<th class="tcr" scope="col"><?php echo $lang_admin_plugin_bbcodes['Description'] ?></th>
									<th class="tc2" scope="col"><?php echo $lang_admin_plugin_bbcodes['Enabled'] ?></th>
								</tr>
							</thead>
							<tbody>
<?php

	$tabindex = 3;
	foreach (bbcode_ext_tags() as $tag)
	{
		$checked = bbcode_tag_enabled($tag) ? ' checked="checked"' : '';

?>
								<tr>
									<td class="tcl"><code>[<?php echo $tag ?>]</code></td>
									<td class="tc2"><code><?php echo $lang_admin_plugin_bbcodes['tag_'.$tag.' ex'] ?></code></td>
									<td class="tcr"><?php echo $lang_admin_plugin_bbcodes['tag_'.$tag.' d'] ?></td>
									<td class="tc2"><input type="checkbox" name="tag_<?php echo $tag ?>" value="1"<?php echo $checked ?> tabindex="<?php echo $tabindex++ ?>" /></td>
								</tr>
<?php

	}

?>
							</tbody>
							</table>
						</div>
					</fieldset>
				</div>
				<p class="submitend"><input type="submit" name="save" value="<?php echo $lang_admin_plugin_bbcodes['Save'] ?>" tabindex="<?php echo $tabindex ?>" /></p>
			</form>
		</div>
	</div>
<?php

}
