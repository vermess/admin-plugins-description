<?php

/**
 * Shows notes and WordPress.org statuses on the Dashboard → Updates screen.
 *
 * @link       https://michalrobak.pl
 * @since      2.0.0
 *
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/admin
 */

/**
 * Shows notes and WordPress.org statuses on the Dashboard → Updates screen.
 *
 * WordPress has no hook in the rows of the plugin updates table, so the data is
 * passed to the script, which adds it below each plugin. The notes are read only
 * here; they are edited on the plugins page. Only saved statuses are shown, the
 * screen never connects to WordPress.org.
 *
 * @since      2.0.0
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/admin
 */
class Admin_Plugins_Description_Updates {

	/**
	 * The directory status checker.
	 *
	 * @since    2.0.0
	 * @var      Admin_Plugins_Description_Directory
	 */
	private $directory;

	/**
	 * The plugin settings.
	 *
	 * @since    2.0.0
	 * @var      Admin_Plugins_Description_Settings
	 */
	private $settings;

	/**
	 * The status view, used for the status HTML.
	 *
	 * @since    2.0.0
	 * @var      Admin_Plugins_Description_Status
	 */
	private $status;

	/**
	 * Initialize the class.
	 *
	 * @since    2.0.0
	 * @param    Admin_Plugins_Description_Directory    $directory    The directory status checker.
	 * @param    Admin_Plugins_Description_Settings     $settings     The plugin settings.
	 * @param    Admin_Plugins_Description_Status       $status       The status view.
	 */
	public function __construct( $directory, $settings, $status ) {
		$this->directory = $directory;
		$this->settings  = $settings;
		$this->status    = $status;
	}

	/**
	 * Pass the notes and statuses of plugins with an update to the script.
	 *
	 * @since    2.0.0
	 * @param    string    $hook_suffix    The current admin page.
	 */
	public function localize_script( $hook_suffix ) {
		if ( 'update-core.php' !== $hook_suffix || ! current_user_can( Admin_Plugins_Description_Settings::CAPABILITY ) ) {
			return;
		}

		wp_localize_script(
			'admin-plugins-description-scripts',
			'apdUpdates',
			array(
				'plugins'   => $this->get_plugins(),
				'noteLabel' => __( 'Note:', 'admin-plugins-description' ),
				'editLabel' => __( 'Edit on the plugins page', 'admin-plugins-description' ),
				'editUrl'   => self_admin_url( 'plugins.php?plugin_status=upgrade' ),
			)
		);
	}

	/**
	 * Get the note and the status HTML of each plugin with an update.
	 *
	 * @since    2.0.0
	 * @return   array    Plugin file => array( 'note' => plain text, 'status' => escaped HTML ).
	 */
	public function get_plugins() {
		if ( ! function_exists( 'get_plugin_updates' ) ) {
			require_once ABSPATH . 'wp-admin/includes/update.php';
		}

		$notes    = get_option( 'apd-descriptions', array() );
		$notes    = is_array( $notes ) ? $notes : array();
		$statuses = $this->settings->is_directory_check_enabled() ? $this->directory->get_results()['plugins'] : array();
		$plugins  = array();

		foreach ( array_keys( get_plugin_updates() ) as $plugin_file ) {
			$note   = isset( $notes[ $plugin_file ] ) ? (string) $notes[ $plugin_file ] : '';
			$status = isset( $statuses[ $plugin_file ] ) ? $this->get_warning_html( $statuses[ $plugin_file ] ) : '';

			if ( '' !== $note || '' !== $status ) {
				$plugins[ $plugin_file ] = array(
					'note'   => $note,
					'status' => $status,
				);
			}
		}

		return $plugins;
	}

	/**
	 * Get the status HTML, but only for a warning (closed or not updated for years).
	 *
	 * A plugin with an update is in the directory or has its own update server,
	 * so the plain summary would only repeat what the screen already says.
	 *
	 * @since    2.0.0
	 * @param    array     $status    Plugin status from Admin_Plugins_Description_Directory::get_results().
	 * @return   string    Escaped HTML, empty if there is no warning.
	 */
	private function get_warning_html( $status ) {
		$warning = Admin_Plugins_Description_Directory::CLOSED === $status['status']
			|| ( Admin_Plugins_Description_Directory::LISTED === $status['status'] && $this->directory->is_abandoned( $status ) );

		return $warning ? $this->status->get_html( $status ) : '';
	}
}
