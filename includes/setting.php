<?php
function imagekit_render_imagekit_setting_page() {
	global $imagekit_options;

	ob_start();

	wp_enqueue_style('xyz', plugins_url('imagekit') . '/includes/main.css');
?>
	<div class="wrap imagekit-setting-page">
		<div class="title">Steps to configure ImageKit.io</div>
	
	<ol>
		<li>
			If you haven't yet created account on ImageKit, then first step is to 
			<a href="https://imagekit.io/registration" target="_blank">register</a>.
			During registration choose a unique ImageKit Id which will be later used to access your images.
		</li>
		<li>
			After log in. Visit <a href="https://imagekit.io/dashboard#/sources-pattern" target="_blank">dashboard</a>.
		</li>
		<li>
			Click "Add new source" button. And fill the form fields like below:
			<ul class="bullets-ul">
				<li> Type : Choose <strong>Web Folder</strong> </li>
				<li> Name : Anything you want</li>
				<li> Base URL : Enter your wordpress site URL - <strong><?php echo get_site_url() ?></strong></li>
				<li> Click save </li>
			</ul>
		</li>
		<li>
			Now enter your ImageKit Id in below field.
		</li>
	</ol>

		<form method="post" action="options.php">
			<?php settings_fields('imagekit_settings_group'); ?>

			<table class="form-table">

				<tr>
					<th style="width: 100px;"><label class="description" for="imagekit_settings[imagekit_id]"><?php _e('ImageKit Id', 'imagekit_domain'); ?></th>
					<td>
					  <input id="imagekit_settings[imagekit_id]" type="text" 
					  name="imagekit_settings[imagekit_id]" 
					  value="<?php echo isset($imagekit_options['imagekit_id']) ? $imagekit_options['imagekit_id'] : ''; ?>" 
					  style="width:270px" />
					  <p class="help-text">Enter the Imagekit Id used during registration in step 1</p>
					</td>
				</tr>
			</table>
			<p class="submit">
				<input type="submit" class="button-primary" value="<?php _e('Save changes', 'imagekit_domain'); ?>" />
			</p>
		</form>
	</div>

	<p>
		Now all your existing and new images will be fetched from ImageKit.io.
		<a href="https://docs.imagekit.io" target="_blank">Learn more</a> about it from documentation.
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
