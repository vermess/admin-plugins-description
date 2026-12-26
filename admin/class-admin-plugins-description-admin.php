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
			array_merge($asset_file['dependencies'], array('jquery')),
			$asset_file['version'],
			true
		);
		wp_localize_script($this->plugin_name . '-scripts', 'apdData', array(
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce'   => wp_create_nonce('apd-nonce'),
			'error'   => __('Something went wrong. Reload the page and try again.', 'admin-plugins-description'),
		));
	}

	public function add_description_form($plugin_file)
	{
		$description = $this->get_plugin_description($plugin_file);
		echo '<div class="apd-description">' . esc_html($description) . '</div>';
		echo '<div class="apd-form hidden">';
		echo '<textarea type="textarea" class="apd-textarea" placeholder="' . esc_attr__('Add custom description...', 'admin-plugins-description') . '">' . esc_textarea($description) . '</textarea>';
		echo '<div class="apd-error" role="alert"></div>';
		echo '<div class="apd-buttons-container">';
		echo '<div>';
		echo '<button data-apd-plugin="' . esc_attr($plugin_file) . '" type="button" class="apd-button button button-primary">' . esc_html__('Save plugin description', 'admin-plugins-description') . '</button> ';
		echo '<button type="button" class="apd-cancel-button button">' . esc_html__('Cancel', 'admin-plugins-description') . '</button>';
		echo '</div>';
		echo '<a data-apd-plugin="' . esc_attr($plugin_file) . '" type="button" class="apd-delete-button">' . esc_html__('Delete description', 'admin-plugins-description') . '</a>';
		echo '</div>';
		echo '</div>';
	}

	public function add_description_link($links, $plugin_file)
	{
		$icon = '<span class="dashicons dashicons-edit"></span>';
		$link_add  = '<span class="apd-link add" data-apd-plugin="' . esc_attr($plugin_file) . '">' . $icon . __('Add description', 'admin-plugins-description') . '</span>';
		$link_edit = '<span class="apd-link edit" data-apd-plugin="' . esc_attr($plugin_file) . '">' . $icon . __('Edit description', 'admin-plugins-description') . '</span>';
		$links[] = $link_add . $link_edit;
		return $links;
	}

	public function handle_ajax_request()
	{
		check_ajax_referer('apd-nonce', 'nonce');

		if (! current_user_can('activate_plugins')) {
			wp_send_json_error(__('You are not allowed to manage plugin descriptions', 'admin-plugins-description'), 403);
		}

		$descriptions = get_option('apd-descriptions', array());
		empty($descriptions) ? $descriptions = array() : $descriptions;

		if (isset($_POST['description']) && !empty($_POST['description'])) {
			$description = sanitize_textarea_field(wp_unslash($_POST['description']));
		} else {
			wp_send_json_error(__('Description cannot be empty', 'admin-plugins-description'));
		}
		if (isset($_POST['plugin'])) {
			$plugin = sanitize_text_field(wp_unslash($_POST['plugin']));
		} else {
			wp_send_json_error(__('Plugin identifier is missing', 'admin-plugins-description'));
		}

		if (empty($description)) {
			wp_send_json_error(__('Description cannot be empty', 'admin-plugins-description'));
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
			wp_send_json_error(__('You are not allowed to manage plugin descriptions', 'admin-plugins-description'), 403);
		}

		$descriptions = get_option('apd-descriptions', array());
		if (empty($descriptions)) {
			wp_send_json_error(__('There is no descriptions', 'admin-plugins-description'));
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
