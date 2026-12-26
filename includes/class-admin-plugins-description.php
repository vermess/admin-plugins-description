<?php

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://michalrobak.pl
 * @since      1.0.0
 *
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/includes
 * @author     Michał Robak <hello@michalrobak.pl>
 */
class Admin_Plugins_Description
{

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Admin_Plugins_Description_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct()
	{
		if (defined('ADMIN_PLUGINS_DESCRIPTION_VERSION')) {
			$this->version = ADMIN_PLUGINS_DESCRIPTION_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'admin-plugins-description';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Admin_Plugins_Description_Loader. Orchestrates the hooks of the plugin.
	 * - Admin_Plugins_Description_i18n. Defines internationalization functionality.
	 * - Admin_Plugins_Description_Admin. Defines all hooks for the admin area.
	 * - Admin_Plugins_Description_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies()
	{

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-admin-plugins-description-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-admin-plugins-description-i18n.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-admin-plugins-description-admin.php';

		/**
		 * The class responsible for the settings page and the consent to check plugins on WordPress.org.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-admin-plugins-description-settings.php';

		/**
		 * The class responsible for showing the WordPress.org directory status on the plugins page.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-admin-plugins-description-status.php';

		/**
		 * The class responsible for showing notes and statuses on the Dashboard → Updates screen.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-admin-plugins-description-updates.php';



		/**
		 * The class responsible for migrating notes saved by version 1.0.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-admin-plugins-description-migration.php';

		/**
		 * The class responsible for checking plugins in the WordPress.org directory.
		 */
		require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-admin-plugins-description-directory.php';

		$this->loader = new Admin_Plugins_Description_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Admin_Plugins_Description_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale()
	{

		$plugin_i18n = new Admin_Plugins_Description_i18n();

		// On init: since WordPress 6.7 loading translations earlier triggers a notice.
		$this->loader->add_action('init', $plugin_i18n, 'load_plugin_textdomain', 1);
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks()
	{

		$plugin_admin = new Admin_Plugins_Description_Admin($this->get_plugin_name(), $this->get_version());

		$plugin_migration = new Admin_Plugins_Description_Migration();

		$plugin_directory = new Admin_Plugins_Description_Directory();

		$plugin_settings = new Admin_Plugins_Description_Settings(
			$plugin_directory,
			plugin_basename(dirname(dirname(__FILE__)) . '/admin-plugins-description.php')
		);

		$plugin_status = new Admin_Plugins_Description_Status($plugin_directory, $plugin_settings);

		$plugin_updates = new Admin_Plugins_Description_Updates($plugin_directory, $plugin_settings, $plugin_status);

		$this->loader->add_action('load-plugins.php', $plugin_migration, 'migrate');
		$this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
		$this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
		$this->loader->add_filter('after_plugin_row_meta', $plugin_admin, 'add_description_form', 9999, 2);
		$this->loader->add_filter('plugin_row_meta', $plugin_admin, 'add_description_link', 9999, 3);
		$this->loader->add_action('wp_ajax_apd_save_note', $plugin_admin, 'handle_ajax_request');
		$this->loader->add_action('wp_ajax_apd_delete_note', $plugin_admin, 'handle_remove_description');

		$this->loader->add_action('admin_menu', $plugin_settings, 'add_settings_page');
		$this->loader->add_action('admin_init', $plugin_settings, 'register_settings');
		$this->loader->add_filter('option_page_capability_' . Admin_Plugins_Description_Settings::OPTION, $plugin_settings, 'get_settings_capability');
		$this->loader->add_filter('plugin_action_links_' . plugin_basename(dirname(dirname(__FILE__)) . '/admin-plugins-description.php'), $plugin_settings, 'add_settings_link');
		$this->loader->add_action('admin_notices', $plugin_settings, 'render_consent_notice');
		// In a multisite network the plugins page is in the network admin.
		$this->loader->add_action('network_admin_notices', $plugin_settings, 'render_consent_notice');
		$this->loader->add_filter('network_admin_plugin_action_links_' . plugin_basename(dirname(dirname(__FILE__)) . '/admin-plugins-description.php'), $plugin_settings, 'add_settings_link');
		$this->loader->add_action('admin_post_apd_directory_check', $plugin_settings, 'handle_consent');
		$this->loader->add_action('admin_post_apd_check_now', $plugin_settings, 'handle_check_now');
		$this->loader->add_action('wp_ajax_apd_refresh_status', $plugin_status, 'handle_ajax_refresh');
		// After enqueue_scripts, which registers the script.
		$this->loader->add_action('admin_enqueue_scripts', $plugin_status, 'localize_script', 20);
		// Before the note, which is added with priority 9999.
		$this->loader->add_action('after_plugin_row_meta', $plugin_status, 'render_row', 9990);
		// After enqueue_scripts, which registers the script.
		$this->loader->add_action('admin_enqueue_scripts', $plugin_updates, 'localize_script', 20);
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run()
	{
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name()
	{
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Admin_Plugins_Description_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader()
	{
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version()
	{
		return $this->version;
	}
}
