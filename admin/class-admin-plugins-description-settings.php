<?php

/**
 * The settings page and the consent to check plugins on WordPress.org.
 *
 * @link       https://michalrobak.pl
 * @since      2.0.0
 *
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/admin
 */

/**
 * The settings page and the consent to check plugins on WordPress.org.
 *
 * The plugin connects to WordPress.org only after an administrator has enabled
 * the directory check, either in the notice on the plugins page or on the
 * settings page.
 *
 * @since      2.0.0
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/admin
 */
class Admin_Plugins_Description_Settings {

	const OPTION = 'apd-settings';

	const PAGE = 'admin-plugins-description';

	/**
	 * Capability needed for everything the plugin does.
	 */
	const CAPABILITY = 'activate_plugins';

	/**
	 * Values of the directory_check setting. Empty means not decided yet.
	 */
	const ON  = 'on';
	const OFF = 'off';

	/**
	 * The directory status checker.
	 *
	 * @since    2.0.0
	 * @var      Admin_Plugins_Description_Directory
	 */
	private $directory;

	/**
	 * Path of the main plugin file relative to the plugins folder.
	 *
	 * @since    2.0.0
	 * @var      string
	 */
	private $plugin_basename;

	/**
	 * Initialize the class.
	 *
	 * @since    2.0.0
	 * @param    Admin_Plugins_Description_Directory    $directory          The directory status checker.
	 * @param    string                                 $plugin_basename    Path of the main plugin file.
	 */
	public function __construct( $directory, $plugin_basename ) {
		$this->directory       = $directory;
		$this->plugin_basename = $plugin_basename;
	}

	/**
	 * Get the saved settings.
	 *
	 * @since    2.0.0
	 * @return   array    {
	 *     @type string $directory_check One of ON, OFF or empty if not decided yet.
	 * }
	 */
	public function get_settings() {
		$settings = get_option( self::OPTION, array() );

		return wp_parse_args(
			is_array( $settings ) ? $settings : array(),
			array( 'directory_check' => '' )
		);
	}

	/**
	 * Check if the directory check is enabled.
	 *
	 * @since    2.0.0
	 * @return   bool
	 */
	public function is_directory_check_enabled() {
		return self::ON === $this->get_settings()['directory_check'];
	}

	/**
	 * Add the settings page to the Settings menu.
	 *
	 * @since    2.0.0
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'Admin Plugins Description', 'admin-plugins-description' ),
			__( 'Admin Plugins Description', 'admin-plugins-description' ),
			self::CAPABILITY,
			self::PAGE,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register the setting saved by the settings page form.
	 *
	 * @since    2.0.0
	 */
	public function register_settings() {
		register_setting(
			self::OPTION,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Let everyone who can manage plugins save the settings, not only site owners.
	 *
	 * @since    2.0.0
	 * @return   string
	 */
	public function get_settings_capability() {
		return self::CAPABILITY;
	}

	/**
	 * Sanitize the settings page form.
	 *
	 * @since    2.0.0
	 * @param    mixed    $input    Submitted values.
	 * @return   array
	 */
	public function sanitize_settings( $input ) {
		$settings = $this->get_settings();

		// An unchecked checkbox is not sent at all.
		$settings['directory_check'] = is_array( $input ) && ! empty( $input['directory_check'] ) ? self::ON : self::OFF;

		return $settings;
	}

	/**
	 * Add the Settings link next to Deactivate on the plugins list.
	 *
	 * @since    2.0.0
	 * @param    array    $actions    Plugin action links.
	 * @return   array
	 */
	public function add_settings_link( $actions ) {
		$link = '<a href="' . esc_url( $this->get_settings_url() ) . '">' . esc_html__( 'Settings', 'admin-plugins-description' ) . '</a>';

		return array_merge( array( 'settings' => $link ), $actions );
	}

	/**
	 * Ask for consent on the plugins page until the administrator decides.
	 *
	 * @since    2.0.0
	 */
	public function render_consent_notice() {
		if ( 'plugins.php' !== $GLOBALS['pagenow'] || ! current_user_can( self::CAPABILITY ) || '' !== $this->get_settings()['directory_check'] ) {
			return;
		}
		?>
		<div class="notice notice-info apd-consent">
			<p>
				<strong><?php esc_html_e( 'Admin Plugins Description', 'admin-plugins-description' ); ?>:</strong>
				<?php esc_html_e( 'Show next to each plugin whether it is still available on WordPress.org, when it was last updated and whether it has been closed.', 'admin-plugins-description' ); ?>
				<?php esc_html_e( 'This sends the list of installed plugins to WordPress.org once a day.', 'admin-plugins-description' ); ?>
				<a href="<?php echo esc_url( $this->get_settings_url() ); ?>"><?php esc_html_e( 'Details', 'admin-plugins-description' ); ?></a>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="apd_directory_check">
				<?php wp_nonce_field( 'apd_directory_check' ); ?>
				<p>
					<button type="submit" name="directory_check" value="<?php echo esc_attr( self::ON ); ?>" class="button button-primary"><?php esc_html_e( 'Enable', 'admin-plugins-description' ); ?></button>
					<button type="submit" name="directory_check" value="<?php echo esc_attr( self::OFF ); ?>" class="button"><?php esc_html_e( 'Not now', 'admin-plugins-description' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Save the choice made in the consent notice.
	 *
	 * @since    2.0.0
	 */
	public function handle_consent() {
		check_admin_referer( 'apd_directory_check' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'admin-plugins-description' ), 403 );
		}

		$choice = isset( $_POST['directory_check'] ) ? sanitize_key( wp_unslash( $_POST['directory_check'] ) ) : '';

		$settings                    = $this->get_settings();
		$settings['directory_check'] = self::ON === $choice ? self::ON : self::OFF;
		update_option( self::OPTION, $settings, false );

		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}

	/**
	 * Check the plugins now, from the settings page.
	 *
	 * @since    2.0.0
	 */
	public function handle_check_now() {
		check_admin_referer( 'apd_check_now' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'admin-plugins-description' ), 403 );
		}

		$checked = $this->is_directory_check_enabled() && $this->directory->refresh();

		wp_safe_redirect( add_query_arg( 'apd-checked', $checked ? '1' : '0', $this->get_settings_url() ) );
		exit;
	}

	/**
	 * Check the plugins in the background when the plugins page is opened.
	 *
	 * @since    2.0.0
	 */
	public function handle_ajax_refresh() {
		check_ajax_referer( 'apd_refresh_status', 'nonce' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}

		if ( ! $this->is_directory_check_enabled() ) {
			wp_send_json_error();
		}

		if ( $this->directory->needs_refresh() && ! $this->directory->refresh() ) {
			wp_send_json_error();
		}

		wp_send_json_success( $this->directory->get_results() );
	}

	/**
	 * Tell the script on the plugins page whether to check the plugins.
	 *
	 * @since    2.0.0
	 * @param    string    $hook_suffix    The current admin page.
	 */
	public function localize_script( $hook_suffix ) {
		if ( 'plugins.php' !== $hook_suffix ) {
			return;
		}

		wp_localize_script(
			'admin-plugins-description-scripts',
			'apdStatus',
			array(
				'refresh' => $this->is_directory_check_enabled() && $this->directory->needs_refresh(),
				'nonce'   => wp_create_nonce( 'apd_refresh_status' ),
			)
		);
	}

	/**
	 * Show the settings page.
	 *
	 * @since    2.0.0
	 */
	public function render_settings_page() {
		$enabled    = $this->is_directory_check_enabled();
		$checked_at = $this->directory->get_results()['checked_at'];
		// Only a message to show, no action is taken.
		$checked = isset( $_GET['apd-checked'] ) ? sanitize_key( wp_unslash( $_GET['apd-checked'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Admin Plugins Description', 'admin-plugins-description' ); ?></h1>

			<?php if ( '1' === $checked ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The plugins have been checked.', 'admin-plugins-description' ); ?></p></div>
			<?php elseif ( '0' === $checked ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'WordPress.org could not be reached. Try again later.', 'admin-plugins-description' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
				<?php settings_fields( self::OPTION ); ?>
				<h2><?php esc_html_e( 'WordPress.org plugin directory', 'admin-plugins-description' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Plugin status', 'admin-plugins-description' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[directory_check]" value="1" <?php checked( $enabled ); ?>>
								<?php esc_html_e( 'Show the WordPress.org status next to each plugin', 'admin-plugins-description' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Shows whether a plugin is still available on WordPress.org, when it was last updated and whether it has been closed.', 'admin-plugins-description' ); ?>
							</p>
							<p class="description">
								<?php esc_html_e( 'Once a day, when the plugins page is opened, the folder names of installed plugins are sent to WordPress.org. Notes, versions and personal data are not sent.', 'admin-plugins-description' ); ?>
								<a href="https://wordpress.org/about/privacy/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WordPress.org privacy policy', 'admin-plugins-description' ); ?></a>
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<?php if ( $enabled ) : ?>
				<h2><?php esc_html_e( 'Last check', 'admin-plugins-description' ); ?></h2>
				<p>
					<?php
					echo esc_html(
						$checked_at
							? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $checked_at )
							: __( 'Not checked yet.', 'admin-plugins-description' )
					);
					?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="apd_check_now">
					<?php wp_nonce_field( 'apd_check_now' ); ?>
					<?php submit_button( __( 'Check now', 'admin-plugins-description' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Get the address of the settings page.
	 *
	 * @since    2.0.0
	 * @return   string
	 */
	private function get_settings_url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}
}
