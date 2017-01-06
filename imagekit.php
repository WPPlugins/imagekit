<?php
/*
Plugin Name: ImageKit
Description: A WordPress plugin to automatically fetch your WordPress images via <a href="https://www.imagekit.io" target="_blank">ImageKit</a> for optimization and super fast delivery. <a href="https://docs.imagekit.io/" target="_blank">Learn more</a> from documentation.
Author: ImageKit
Author URI: https://imagekit.io
Version: 1.0.0
*/

// Variables
$imagekit_options = get_option('imagekit_settings');

include('includes/main.php');
include('includes/setting.php');

// Settings
function imagekit_plugin_admin_links($links, $file) {
	static $my_plugin;
	if (!$my_plugin) {
		$my_plugin = plugin_basename(__FILE__);
	}
	if ($file == $my_plugin) {
		$settings_link = '<a href="options-general.php?page=imagekit-setting">Settings</a>';
		array_unshift($links, $settings_link);
	}
	return $links;
}

add_filter('plugin_action_links', 'imagekit_plugin_admin_links', 10, 2);
?>
