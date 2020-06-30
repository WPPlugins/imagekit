<?php
/*
Plugin Name: ImageKit
Description: A WordPress plugin to automatically fetch your WordPress images via <a href="https://www.imagekit.io" target="_blank">ImageKit</a> for optimization and super fast delivery. <a href="https://imagekit.io/blog/how-to-optimize-images-on-wordpress-website-using-imagekit/" target="_blank">Learn more</a> from documentation.
Author: ImageKit
Author URI: https://imagekit.io
Version: 4.0.1
*/

// Variables

$imagekit_options = get_option('imagekit_settings');

if( ! defined( 'ABSPATH' ) ) {
	exit;
}

if( ! defined( 'IK_PLUGIN_PATH' ) ){
	define('IK_PLUGIN_PATH', __DIR__);
}

if( ! defined( 'IK_PLUGIN_ENTRYPOINT' ) ){
	define('IK_PLUGIN_ENTRYPOINT', __FILE__);
}

add_action( 'template_redirect', function() {
	// Don't run if SCRIPT_DEBUG is set to true
	if( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
		return;
	}

	global $imagekit_options;

	if(isset($imagekit_options['imagekit_id'])) {
		$imagekitId = $imagekit_options['imagekit_id'];	
	}
	
	if(isset($imagekit_options['imagekit_url_endpoint'])) {
		$imagekitUrlEndpoint = $imagekit_options['imagekit_url_endpoint'];	
	}

	if(empty($imagekitId) && empty($imagekitUrlEndpoint)) {
		return;
	}

	// load class
	require_once __DIR__ . '/includes/ImageKitReWriter.php';
	require_once __DIR__ . '/includes/ImageKitHelper.php';

	// get url of cdn & site
	if(!empty($imagekitId)) {
		$cdn_url = "https://ik.imagekit.io/".$imagekitId;
	}
	
	if(!empty($imagekit_options["cname"])) {
		$cdn_url = $imagekit_options["cname"];
	}

	if(!empty($imagekitUrlEndpoint)) {
		$cdn_url = $imagekitUrlEndpoint;
	}
	
	
	$cdn_url = ensure_valid_url($cdn_url);
	if(empty($cdn_url)){
		return;
	}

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

function ensure_valid_url($url) {
	$slash = strpos($url, '//') == 0 ? '//' : '';
	if($slash)
		$url = substr($url, 2);
	$urlp = parse_url($url);
	$pref = array_key_exists('scheme', $urlp) ? $urlp['scheme'].'://' : $slash;
	if(!$slash && strpos($pref, 'http') !== 0)
		$pref = 'http://';
	$result = $urlp['host'] ? $pref . $urlp['host'] . $urlp['path'] : '';
	if($result)
		return substr($result, -1) == "/" ? $result: $result.'/';
	return NULL;
}

add_filter('plugin_action_links', 'imagekit_plugin_admin_links', 10, 2);
?>
