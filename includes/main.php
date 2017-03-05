<?php

/**
 * Extract all img tags from a given $content block into an array.
 *
 * @return array An array of matching arrays with two keys: 'url' and 'params'
 */
function imagekit_extract_imgs($content) {
	preg_match_all('/src=["\']http.+\/([^\s]+?)["\']/', $content, $matches);
	$results = array();
	if ($matches)
		foreach ($matches[1] as $url)
			array_push($results, $url);
	return $results;
}

/**
 * Searches "$content" for all occurences of "$url" and add the given
 * querystring parameters to the URL, preserving existing querystring
 * parameters.
 *
 * @return string Content with matching URLs having the new querystrings.
 */
function imagekit_apply_parameters_to_url($url, $params, $content) {
	$parts = explode('?', $url.'?');
	list($base_url, $base_params) = array($parts[0], $parts[1]);
	$new_url = $old_url = $base_url;
	$new_url .= '?' . $params;
	$new_url .= $base_params ? '&amp;' . $base_params : '';
	$old_url .= $base_params ? '?'. $base_params : '';
	return str_replace($old_url, $new_url, $content);
}

/**
 * Sanitize a given URL to make sure it has a scheme (or alternatively, '//'),
 * host, path, and ends with a '/'.
 *
 * @return string A sanitized URL.
 */
function imagekit_ensure_valid_url($url) {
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

/**
 * Given a wordpress registered size keyword, return its properties.
 *
 * @return array Size's width, height and crop values.
 */
function imagekit_get_size_info($size){
	global $_wp_additional_image_sizes;
	if($size == 'original')
		return array('width' => '', 'height' => '', 'crop' => false);
	elseif(is_array($size))
		return array('width' => $size[1],
		             'height' => $size[0],
		             'crop' => false);
	elseif (in_array($size, array('thumbnail', 'medium', 'large')))
		return array('width' => get_option($size . '_size_w'),
					 'height' => get_option($size . '_size_h'),
					 'crop' => (bool) get_option( $size . '_crop'));
	elseif(isset($_wp_additional_image_sizes[$size]))
		return array('width' => $_wp_additional_image_sizes[$size]['width'],
					 'height' => $_wp_additional_image_sizes[$size]['height'],
					 'crop' => $_wp_additional_image_sizes[$size]['crop']);
	else
		return NULL;
}

/**
 * Parse through img element src attributes to extract height and width parameters
 * based on the structure of the src URL's path.
 *
 * For example, if we are giving an img src ending in "dfsfsf-400x300.png",
 * we return an array structured like so:
 *
 *    array(array(
 *      'raw' => '-400x300.png',
 *      'w' => '400',
 *      'h' => '300',
 *      'type' => 'png',
 *      'extra' => ''
 *    ))
 *
 * @return array An array of arrays that has extracted the URL's inferred w',
 * 'h', and 'type'
 */
function imagekit_extract_img_details($content) {
	global $imagekit_options;
	$imagekitId = $imagekit_options['imagekit_id'];
	$new_host = imagekit_ensure_valid_url("https://ik.imagekit.io/".$imagekit_options['imagekit_id']);
	$group = "";

	if(!empty($imagekitId) && $new_host) {
		$group = preg_quote($new_host, "/");
	}

	preg_match_all('/'.$group.'(.*)-([0-9]+)x([0-9]+)\.([^"\']+)/', $content, $matches);

	$lookup = array("raw", "urlWithoutHostAndParam", 'w', 'h', 'type');
	$data = array();
	foreach ($matches as $k => $v) {
		foreach ($v as $ind => $val) {
			// echo '<h1>'.$val.'</h1>';
			if (!array_key_exists($ind, $data)) {
				$data[$ind] = array();
			}

			$key = $lookup[$k];
			if ($key === 'type') {
				if (strpos($val, '?') !== false) {
					$parts = explode('?', $val);
					$data[$ind]['type'] = $parts[0];
					$data[$ind]['extra'] = $parts[1];
				} else {
					$data[$ind]['type'] = $val;
					$data[$ind]['extra'] = '';
				}
			} else {
				$data[$ind][$key] = $val;
			}
		}
	}

	return $data;
}

/**
 * Finds references to the wordpress site URL in the given string,
 * (optionally prefixed by "src"), and changes them to the imagekit URL.
 *
 * @return array An array countaining the final string, and a boolean value
 * indicating if it's different from the given input string.
 */
function imagekit_replace_host($str, $require_prefix = false) {
	global $imagekit_options;
	$imagekit_id = $imagekit_options['imagekit_id'];
	$new_host = imagekit_ensure_valid_url("https://ik.imagekit.io/".$imagekit_options['imagekit_id']);
	if(empty($imagekit_id) || !$new_host)
		return array($str, false);
	// @TODO - add srcset support too
	$prefix = $require_prefix? 'src=[\'"]': '';
	$src = '('.preg_quote(home_url('/'), '/').'|\/\/)';
	$patt = '/('.$prefix.')'.$src.'/i';
	$str = preg_replace($patt, '$1'.$new_host, $str, -1, $count);
	return array($str, (bool) $count);
}

/**
 * Given an inmage URL and the target wordpress size to display the image, 
 * return the appropriate transformed image url.
 *
 * @return string equivalent imagekit source with correct parameters.
 */
function imagekit_replace_src($src, $size) {
	global $imagekit_options;
	$imagekit_id = $imagekit_options['imagekit_id'];
	$new_host = imagekit_ensure_valid_url("https://ik.imagekit.io/".$imagekit_options['imagekit_id']);
	$size_info = imagekit_get_size_info($size);
	if(!empty($imagekit_id) && !empty($new_host) && $size_info){
		list($src, $match_src) = imagekit_replace_host($src, false);
		if ($match_src) {
			$transformation = array();
			// if (isset($size_info['crop']) && $size_info['crop'])
			// 	array_push($params, 'fit=crop');
			if (isset($size_info['width']) && $size_info['width'])
				array_push($transformation, 'w-'.$size_info['width']);
			if (isset($size_info['height']) && $size_info['height'])
				array_push($transformation, 'h-'.$size_info['height']);
			$transformationString = "tr:" . implode(',', $transformation) . "/";

			// now insert this transformation string in url
			$src = preg_replace("/".preg_quote($new_host, "/")."/", $new_host.$transformationString , $src, -1);
		}
	}
	return $src;
}

add_filter('image_downsize', 'imagekit_no_image_downsize', 10, 3);
function imagekit_no_image_downsize($return, $id, $size) {
	global $imagekit_options;
	$imagekit_id = $imagekit_options['imagekit_id'];
	$new_host = imagekit_ensure_valid_url("https://ik.imagekit.io/".$imagekit_options['imagekit_id']);
	if(empty($imagekit_id) || empty($new_host)) {
		return $return;
	}
	$url = wp_get_attachment_url($id);
	$new_url = imagekit_replace_src($url, $size);
	$size_info = imagekit_get_size_info($size);
	return array($new_url, $size_info['width'], $size_info['height'], true);
}

add_filter('the_content', 'imagekit_replace_non_wp_images');
function imagekit_replace_non_wp_images($content){
	list($content, $match) = imagekit_replace_host($content, true);
	global $imagekit_options;
	$imagekit_id = $imagekit_options['imagekit_id'];
	$new_host = imagekit_ensure_valid_url("https://ik.imagekit.io/".$imagekit_options['imagekit_id']);
	if(!empty($imagekit_id) && !empty($new_host) && $match) {
		//remove ---x--- from the end and add transformation string accordingly
		foreach (imagekit_extract_img_details($content) as $img) {
			$transformation = array();
			if($img['w']) array_push($transformation, 'w-'.$img['w']);
			if($img['h']) array_push($transformation, 'h-'.$img['h']);
			$transformationExist = strpos($img['urlWithoutHostAndParam'], 'tr');

			if($transformationExist === false) {
				$transformationString = "tr:" . implode(',', $transformation) . "/";
			} else {
				$transformationString = "";
			}

			$to_replace = $img['raw'];
			$extra_params = $img['extra'] ? '&amp;'.$img['extra'] : '';
			$new_url = $new_host.$transformationString.$img['urlWithoutHostAndParam'].'.'.$img['type'].$extra_params;
			$content = str_replace($to_replace, $new_url, $content);
		}
	}
	return $content;
}

?>
