<?php
function imagekit_render_imagekit_setting_page() {
	global $imagekit_options;

	ob_start();

	wp_enqueue_style('xyz', plugins_url('imagekit') . '/includes/main.css');
?>
	<div class="wrap imagekit-setting-page">
		<div class="title">ImageKit setting</div>
		
<p>
	If you haven't yet created account on ImageKit, then first step is to 
	<a href="https://imagekit.io/registration" target="_blank">sign up</a> and login. 
	Migration related options are available under the Migration section in your 
	<a href="https://imagekit.io/dashboard" target="_blank">dashboard</a>.
</p>

<p>
	Now add this wordpress website as an image sources to your ImageKit. 
	<a href="https://docs.imagekit.io/#image-sources" target="_blank">Learn more</a> about it from documentation.
</p>

<p>
	Now you should be able to access your images using default ImageKit URL Pattern
	e.g <b>http://ik.imagekit.io/&lt;imagekit id&gt;/img/&lt;image path&gt;</b>. If you want to create a new URL pattern
	and use that instead you can do that under Migration section in your dashboard.
	<a href="https://docs.imagekit.io/#url-patterns" target="_blank">Learn more</a> about it from documentation.
</p>

		<form method="post" action="options.php">
			<?php settings_fields('imagekit_settings_group'); ?>

			<table class="form-table">

				<tr>
					<th><label class="description" for="imagekit_settings[url_pattern]"><?php _e('ImageKit URL pattern', 'imagekit_domain'); ?></th>
					<td>
					  <input id="imagekit_settings[url_pattern]" type="text" 
					  name="imagekit_settings[url_pattern]" 
					  value="<?php echo isset($imagekit_options['url_pattern']) ? $imagekit_options['url_pattern'] : ''; ?>" 
					  style="width:270px" />
					  <p class="help-text">Example: http://ik.imagekit.io/&lt;imagekit id&gt;/img/</p>
					</td>
				</tr>
			</table>
			<p class="submit">
				<input type="submit" class="button-primary" value="<?php _e('Save changes', 'imagekit_domain'); ?>" />
			</p>
		</form>
	</div>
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
