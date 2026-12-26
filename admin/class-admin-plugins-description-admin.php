<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://michalrobak.pl
 * @since      1.0.0
 *
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/admin
 * @author     Michał Robak <hello@michalrobak.pl>
 */
class Admin_Plugins_Description_Admin
{

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version)
	{

		$this->plugin_name = $plugin_name;
		$this->version = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 * @param    string    $hook_suffix    The current admin page.
	 */
	public function enqueue_styles($hook_suffix)
	{

		// The plugins page and Dashboard → Updates, where the notes are shown too.
		if (! in_array($hook_suffix, array('plugins.php', 'update-core.php'), true)) {
			return;
		}

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Admin_Plugins_Description_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Admin_Plugins_Description_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		$asset_file = include(plugin_dir_path(__FILE__) . '../assets/apd.asset.php');
		wp_enqueue_style(
			$this->plugin_name . '-styles',
			plugins_url('../assets/apd.css', __FILE__),
			array(),
			$asset_file['version']
		);
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 * @param    string    $hook_suffix    The current admin page.
	 */
	public function enqueue_scripts($hook_suffix)
	{

		// The plugins page and Dashboard → Updates, where the notes are shown too.
		if (! in_array($hook_suffix, array('plugins.php', 'update-core.php'), true)) {
			return;
		}

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Admin_Plugins_Description_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Admin_Plugins_Description_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		$asset_file = include(plugin_dir_path(__FILE__) . '../assets/apd.asset.php');
		wp_enqueue_script(
			$this->plugin_name . '-scripts',
			plugins_url('../assets/apd.js', __FILE__),
			array_merge($asset_file['dependencies'], array('jquery', 'wp-a11y')),
			$asset_file['version'],
			true
		);
		wp_localize_script($this->plugin_name . '-scripts', 'apdData', array(
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce'   => wp_create_nonce('apd-nonce'),
			'error'   => __('Something went wrong. Reload the page and try again.', 'admin-plugins-description'),
			'empty'   => __('The note cannot be empty.', 'admin-plugins-description'),
			'dialog'  => array(
				'delete'  => array(
					'title'   => __('Delete this note?', 'admin-plugins-description'),
					/* translators: %s: Plugin name. */
					'text'    => __('The note for %s will be deleted. This cannot be undone.', 'admin-plugins-description'),
					'confirm' => __('Delete note', 'admin-plugins-description'),
					'cancel'  => __('Cancel', 'admin-plugins-description'),
				),
				'discard' => array(
					'title'   => __('Discard your changes?', 'admin-plugins-description'),
					/* translators: %s: Plugin name. */
					'text'    => __('Your changes to the note for %s have not been saved.', 'admin-plugins-description'),
					'confirm' => __('Discard changes', 'admin-plugins-description'),
					'cancel'  => __('Keep editing', 'admin-plugins-description'),
				),
			),
			'saved'   => __('Note saved.', 'admin-plugins-description'),
			'deleted' => __('Note deleted.', 'admin-plugins-description'),
		));
	}

	/**
	 * Show the note, its actions and the form to edit it below the plugin description.
	 *
	 * While the note is edited, the form takes its place.
	 *
	 * @since    1.0.0
	 * @param    string    $plugin_file    The plugin file.
	 * @param    array     $plugin_data    The plugin data.
	 */
	public function add_description_form($plugin_file, $plugin_data = array())
	{
		$note = $this->get_plugin_description($plugin_file);
		$id   = $this->get_form_id($plugin_file);
		$name = isset($plugin_data['Name']) ? $plugin_data['Name'] : $plugin_file;

		echo '<div class="apd-note' . ('' === $note ? ' hidden' : '') . '">';
		echo '<span class="screen-reader-text">' . esc_html__('Note:', 'admin-plugins-description') . ' </span>';
		echo '<div class="apd-description">' . esc_html($note) . '</div>';
		/* translators: %s: Plugin name. */
		$edit_label = sprintf(__('Edit note for %s', 'admin-plugins-description'), $name);
		/* translators: %s: Plugin name. */
		$delete_label = sprintf(__('Delete note for %s', 'admin-plugins-description'), $name);

		echo '<div class="apd-note-actions">';
		echo '<button type="button" class="button-link apd-link edit" aria-expanded="false" aria-controls="' . esc_attr($id) . '" aria-label="' . esc_attr($edit_label) . '">';
		echo esc_html_x('Edit', 'note action', 'admin-plugins-description');
		echo '</button>';
		echo ' <span class="apd-separator" aria-hidden="true">|</span> ';
		echo '<button type="button" class="button-link apd-delete-button" aria-label="' . esc_attr($delete_label) . '">';
		echo esc_html_x('Delete', 'note action', 'admin-plugins-description');
		echo '</button>';
		echo '</div>';
		echo '</div>';

		echo '<div class="apd-form hidden" id="' . esc_attr($id) . '">';
		echo '<label class="screen-reader-text" for="' . esc_attr($id) . '-text">';
		/* translators: %s: Plugin name. */
		echo esc_html(sprintf(__('Note for %s', 'admin-plugins-description'), $name));
		echo '</label>';
		echo '<textarea id="' . esc_attr($id) . '-text" class="apd-textarea" placeholder="' . esc_attr__('What is this plugin for? Who asked for it? Anything to check before updating?', 'admin-plugins-description') . '">' . esc_textarea($note) . '</textarea>';
		echo '<div class="apd-buttons-container">';
		echo '<button data-apd-plugin="' . esc_attr($plugin_file) . '" type="button" class="apd-button button button-primary">' . esc_html__('Save note', 'admin-plugins-description') . '</button> ';
		echo '<button type="button" class="apd-cancel-button button">' . esc_html__('Cancel', 'admin-plugins-description') . '</button>';
		echo '<span class="spinner"></span>';
		echo '</div>';
		echo '</div>';

		echo '<div class="apd-error" role="alert"></div>';

		// The "Add note" button for the meta links, for when the note is deleted.
		echo '<template class="apd-add-template">' . $this->get_add_button($plugin_file, $name) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_add_button().
	}

	/**
	 * Add the "Add note" button to the plugin meta links of a plugin without a note.
	 *
	 * A plugin with a note has its actions in the note.
	 *
	 * @since    1.0.0
	 * @param    array     $links          The plugin meta links.
	 * @param    string    $plugin_file    The plugin file.
	 * @param    array     $plugin_data    The plugin data.
	 * @return   array
	 */
	public function add_description_link($links, $plugin_file, $plugin_data = array())
	{
		if ('' === $this->get_plugin_description($plugin_file)) {
			$links[] = $this->get_add_button($plugin_file, isset($plugin_data['Name']) ? $plugin_data['Name'] : $plugin_file);
		}

		return $links;
	}

	/**
	 * Get the escaped HTML of the "Add note" button.
	 *
	 * @since    2.0.0
	 * @param    string    $plugin_file    The plugin file.
	 * @param    string    $name           The plugin name.
	 * @return   string
	 */
	private function get_add_button($plugin_file, $name)
	{
		/* translators: %s: Plugin name. */
		$label = sprintf(__('Add note for %s', 'admin-plugins-description'), $name);

		return '<button type="button" class="button-link apd-link add" aria-expanded="false" aria-controls="' . esc_attr($this->get_form_id($plugin_file)) . '" aria-label="' . esc_attr($label) . '">'
			. '<span class="dashicons dashicons-edit" aria-hidden="true"></span>'
			. esc_html__('Add note', 'admin-plugins-description')
			. '</button>';
	}

	/**
	 * Get the HTML id of the note form of a plugin.
	 *
	 * @since    2.0.0
	 * @param    string    $plugin_file    The plugin file.
	 * @return   string
	 */
	private function get_form_id($plugin_file)
	{
		return 'apd-form-' . md5($plugin_file);
	}

	public function handle_ajax_request()
	{
		check_ajax_referer('apd-nonce', 'nonce');

		if (! current_user_can('activate_plugins')) {
			wp_send_json_error(__('You are not allowed to manage plugin notes.', 'admin-plugins-description'), 403);
		}

		$descriptions = get_option('apd-descriptions', array());
		empty($descriptions) ? $descriptions = array() : $descriptions;

		if (isset($_POST['description']) && !empty($_POST['description'])) {
			$description = sanitize_textarea_field(wp_unslash($_POST['description']));
		} else {
			wp_send_json_error(__('The note cannot be empty.', 'admin-plugins-description'));
		}
		if (isset($_POST['plugin'])) {
			$plugin = sanitize_text_field(wp_unslash($_POST['plugin']));
		} else {
			wp_send_json_error(__('Plugin identifier is missing', 'admin-plugins-description'));
		}

		if (empty($description)) {
			wp_send_json_error(__('The note cannot be empty.', 'admin-plugins-description'));
		} else {
			$descriptions[$plugin] = $description;
			update_option('apd-descriptions', $descriptions, false);
			wp_send_json_success(array(
				'description' => $description,
				'plugin' => $plugin,
			));
		}
	}

	public function handle_remove_description()
	{
		check_ajax_referer('apd-nonce', 'nonce');

		if (! current_user_can('activate_plugins')) {
			wp_send_json_error(__('You are not allowed to manage plugin notes.', 'admin-plugins-description'), 403);
		}

		$descriptions = get_option('apd-descriptions', array());
		if (empty($descriptions)) {
			wp_send_json_error(__('There are no notes.', 'admin-plugins-description'));
		}

		if (isset($_POST['plugin'])) {
			$plugin = sanitize_text_field(wp_unslash($_POST['plugin']));
		} else {
			wp_send_json_error(__('Plugin identifier is missing', 'admin-plugins-description'));
		}
		unset($descriptions[$plugin]);

		update_option('apd-descriptions', $descriptions, false);
		wp_send_json_success(array(
			'plugin' => $plugin,
		));
	}

	private function get_plugin_description($plugin)
	{
		$descriptions = get_option('apd-descriptions', array());
		return isset($descriptions[$plugin]) ? $descriptions[$plugin] : '';
	}
}
