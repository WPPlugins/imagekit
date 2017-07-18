<?php

class ImageKitReWriter {
	/**
	 * @var string
	 */
	private $cdn_url = '';

	/**
	 * @var array
	 */
	private $excludes = array(".js",".css");

	/**
	 * @var string
	 */
	private $site_url = '';

	/**
	 * Constructor
	 *
	 * @param string $cdn_url
	 * @param string $site_url
	 */
	public function __construct( $cdn_url, $site_url ) {
		// Store cdn url & site url in property
		$this->site_url = $site_url;
		$this->cdn_url = $this->ensure_valid_url($cdn_url);
	}

	protected function ensure_valid_url($url) {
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

	protected function exclude_asset(&$asset) {
		// excludes
		foreach ($this->excludes as $exclude) {
			if (!!$exclude && stristr($asset, $exclude) != false) {
				return true;
			}
		}
		return false;
	}

	protected function get_dir_scope() {
		$input = explode(',', $this->dirs);

        // default
		if ($this->dirs == '' || count($input) < 1) {
			return 'wp\-content|wp\-includes';
		}

		return implode('|', array_map('quotemeta', array_map('trim', $input)));
	}

	protected function extract_img_details($content) {
		preg_match_all('/(.*)-([0-9]+)x([0-9]+)\.([^"\']+)/', $content, $matches);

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

	protected function rewrite_url($asset) {
		if ($this->exclude_asset($asset[0])) {
			return $asset[0];
		}
		$site_url = $this->site_url;
		$final_url = "";

        // check if not a relative path
		if (strstr($asset[0], $site_url)) {
			$final_url = str_replace($site_url, $this->cdn_url, $asset[0]);
		} else {
			$final_url = $this->cdn_url . $asset[0];
		}

		$img = $this->extract_img_details($asset[1])[0];
		if($img) {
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
			return $this->cdn_url.$transformationString.$img['urlWithoutHostAndParam'].'.'.$img['type'].$extra_params;
		} else {
			return $this->cdn_url . $asset[1];
		}
	}

	/**
	 * @param $url
	 *
	 * @return mixed
	 */
	public function rewrite( $html ) {
        // get dir scope in regex format
		$dirs = $this->get_dir_scope();
        $site_url = quotemeta($this->site_url);

		// regex rule start
		$regex_rule = '#(?<=[(\"\'])';
		
		$regex_rule .= '(?:'.$site_url.')?';

        // regex rule end
		$regex_rule .= '/(?:((?:'.$dirs.')[^\"\')]+)|([^/\"\']+\.[^/\"\')]+))(?=[\"\')])#';

        // call the cdn rewriter callback
		$cdn_html = preg_replace_callback($regex_rule, array(&$this, 'rewrite_url'), $html);

		return $cdn_html;
	}
}