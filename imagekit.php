<?php
/*
Plugin Name: ImageKit
Description: A WordPress plugin to automatically fetch your WordPress images via <a href="https://www.imagekit.io" target="_blank">ImageKit</a> for optimization and super fast delivery. <a href="https://imagekit.io/blog/how-to-optimize-images-on-wordpress-website-using-imagekit/" target="_blank">Learn more</a> from documentation.
Author: ImageKit
Author URI: https://imagekit.io
Version: 2.0.3
*/

// Variables

$imagekit_options = get_option('imagekit_settings');

if( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', function() {
	// Don't run if SCRIPT_DEBUG is set to true
	if( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
		return;
	}

	global $imagekit_options;
	$imagekitId = $imagekit_options['imagekit_id'];	

	if(empty($imagekitId)) {
		return;
	}

	// load class
	require_once __DIR__ . '/includes/ImageKitReWriter.php';
	require_once __DIR__ . '/includes/ImageKitHelper.php';

	// get url of cdn & site
	$cdn_url = "https://ik.imagekit.io/".$imagekitId;
	$site_url = get_home_url();

	// instantiate class
	$imageKit = new ImageKitReWriter( $cdn_url, $site_url, $imagekit_options);
	ob_start(
		array(&$imageKit, 'replace_all_links')
	);
});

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
