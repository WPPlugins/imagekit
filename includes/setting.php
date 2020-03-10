<?php
function imagekit_render_imagekit_setting_page() {
	global $imagekit_options;

	$imagekit_options["cname"] = !empty($imagekit_options["cname"]) ? $imagekit_options["cname"] : "";
	$imagekit_options["file_type"] = !empty($imagekit_options["file_type"]) ? $imagekit_options["file_type"] : "*.gif;*.png;*.jpg;*.jpeg;*.bmp;*.ico;*.webp";
	$imagekit_options["custom_files"] = !empty($imagekit_options["custom_files"]) ? $imagekit_options["custom_files"] : "favicon.ico\ncustom-directory";
	$imagekit_options["reject_files"] = !empty($imagekit_options["reject_files"]) ? $imagekit_options["reject_files"] : "wp-content/uploads/wpcf7_captcha/*\nwp-content/uploads/imagerotator.swf\ncustom-directory*.mp4";

	if(empty($imagekit_options["imagekit_url_endpoint"])) {
		if(empty($imagekit_options['imagekit_id']) && empty($imagekit_options['cname'])) {
			$imagekit_options["imagekit_url_endpoint"] = "";
		} else if(!empty($imagekit_options['cname'])) {
			$imagekit_options["imagekit_url_endpoint"] = $imagekit_options['cname'];
		} else if(!empty($imagekit_options['imagekit_id'])) {
			$imagekit_options["imagekit_url_endpoint"] = "https://ik.imagekit.io/".$imagekit_options['imagekit_id'];
		}
	}

	ob_start();

	wp_enqueue_style('xyz', plugins_url('imagekit') . '/includes/main.css');
?>
	<div class="wrap imagekit-setting-page">
		<div class="title">Steps to configure ImageKit.io</div>
		<div style="margin:20px 0;">
			If you haven't created an account with ImageKit.io yet, then the first step is to 
			<a href="https://imagekit.io/registration" target="_blank">register</a>.
			
			After sign-up, check out <a href="https://help.imagekit.io/integrating-imagekit/quick-integration/integrate-imagekit-on-wordpress-website" target="_blank">WordPress integration guide</a>.
		</div>

		<form method="post" action="options.php">
			<?php settings_fields('imagekit_settings_group'); ?>

			<table class="form-table">

				<tr>
					<th style="width: 240px;"><label class="description" for="imagekit_settings[imagekit_url_endpoint]"><?php _e('ImageKit URL endpoint (or CNAME)', 'imagekit_domain'); ?></th>
					<td>
					  <input id="imagekit_settings[imagekit_url_endpoint]" type="text" 
					  name="imagekit_settings[imagekit_url_endpoint]" 
					  value="<?php echo isset($imagekit_options['imagekit_url_endpoint']) ? $imagekit_options['imagekit_url_endpoint'] : ''; ?>" 
					  style="width:270px" />
					  <p class="help-text">Copy paste the the ImageKit URL endpoint (or CNAME) from ImageKit <a href="https://imagekit.io/dashboard#integration" target="_blank">dashboard<a>. <a href="https://help.imagekit.io/integrating-imagekit/definitions-and-understanding-url-structure/image-origins-url-endpoints" target="_blank">Learn more</a></p>
					</td>
				</tr>
				<tr>
					<th style="width: 240px;"><label class="description" for="imagekit_settings[file_type]"><?php _e('File types', 'imagekit_domain'); ?></th>
					<td>
					  <input id="imagekit_settings[file_type]" type="text" 
					  name="imagekit_settings[file_type]" 
					  value="<?php echo isset($imagekit_options['file_type']) ? $imagekit_options['file_type'] : ''; ?>" 
					  style="width:270px" />
					  <p class="help-text">Specify the file types that you want to be loaded via ImageKit</p>
					</td>
				</tr>
				<tr>
					<th style="width: 240px;"><label class="description" for="imagekit_settings[custom_files]"><?php _e('Custom files', 'imagekit_domain'); ?></th>
					<td>
						<textarea id="imagekit_settings[custom_files]" name="imagekit_settings[custom_files]"
							cols="40"
							rows="5"><?php echo isset($imagekit_options['custom_files']) ? $imagekit_options['custom_files'] : ''; ?></textarea><br />
						<p class="help-text">Specify any files or directories outside of theme or other common directories to be loaded via ImageKit</p>
					</td>
				</tr>
				<tr>
					<th style="width: 240px;"><label class="description" for="imagekit_settings[reject_files]"><?php _e('Rejected files', 'imagekit_domain'); ?></th>
					<td>
						<textarea id="imagekit_settings[reject_files]" name="imagekit_settings[reject_files]"
							cols="40"
							rows="5"><?php echo isset($imagekit_options['reject_files']) ? $imagekit_options['reject_files'] : ''; ?></textarea><br />
						<p class="help-text">Specify any files or directories that you do not want to load via ImageKit</p>
					</td>
				</tr>
			</table>
			<p class="submit">
				<input type="submit" class="button-primary" value="<?php _e('Save changes', 'imagekit_domain'); ?>" />
			</p>
		</form>
	</div>

	<p>
		Once you save settings, this plugin will load all post images via ImageKit. Learn more about ImageKit from the
		 <a href="https://help.imagekit.io" target="_blank">help center</a> and <a href="https://docs.imagekit.io" target="_blank">API docs</a>.
	</p>

<?php
	echo ob_get_clean();
}

function imagekit_add_setting_link() {
	add_options_page('ImageKit settings', 'ImageKit settings', 'manage_options', 'imagekit-setting', 'imagekit_render_imagekit_setting_page');
}
add_action('admin_menu', 'imagekit_add_setting_link');

function imagekit_register_settings() {
	register_setting('imagekit_settings_group', 'imagekit_settings');
}

add_action('admin_init', 'imagekit_register_settings');

?>
