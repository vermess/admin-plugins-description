<?php

/**
 * Shows the WordPress.org directory status on the plugins page.
 *
 * @link       https://michalrobak.pl
 * @since      2.0.0
 *
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/admin
 */

/**
 * Shows the WordPress.org directory status on the plugins page.
 *
 * The page shows the saved statuses. If they are out of date, the script on the
 * page asks for a check in the background and replaces them with the new ones.
 *
 * @since      2.0.0
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/admin
 */
class Admin_Plugins_Description_Status {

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
	 * Initialize the class.
	 *
	 * @since    2.0.0
	 * @param    Admin_Plugins_Description_Directory    $directory    The directory status checker.
	 * @param    Admin_Plugins_Description_Settings     $settings     The plugin settings.
	 */
	public function __construct( $directory, $settings ) {
		$this->directory = $directory;
		$this->settings  = $settings;
	}

	/**
	 * Show the status below the plugin description.
	 *
	 * The container is shown even without a status, so the script can fill it in.
	 *
	 * @since    2.0.0
	 * @param    string    $plugin_file    The plugin file.
	 */
	public function render_row( $plugin_file ) {
		if ( ! $this->settings->is_directory_check_enabled() ) {
			return;
		}

		$plugins = $this->directory->get_results()['plugins'];
		$html    = isset( $plugins[ $plugin_file ] ) ? $this->get_html( $plugins[ $plugin_file ] ) : '';

		echo '<div class="apd-status" data-apd-plugin="' . esc_attr( $plugin_file ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_html().
	}

	/**
	 * Check the plugins in the background when the plugins page is opened.
	 *
	 * @since    2.0.0
	 */
	public function handle_ajax_refresh() {
		check_ajax_referer( 'apd_refresh_status', 'nonce' );

		if ( ! current_user_can( Admin_Plugins_Description_Settings::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}

		if ( ! $this->settings->is_directory_check_enabled() ) {
			wp_send_json_error();
		}

		if ( $this->directory->needs_refresh() && ! $this->directory->refresh() ) {
			wp_send_json_error();
		}

		$html = array();
		foreach ( $this->directory->get_results()['plugins'] as $plugin_file => $status ) {
			$html[ $plugin_file ] = $this->get_html( $status );
		}

		wp_send_json_success( array( 'plugins' => $html ) );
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
				'refresh' => $this->settings->is_directory_check_enabled() && $this->directory->needs_refresh(),
				'nonce'   => wp_create_nonce( 'apd_refresh_status' ),
			)
		);
	}

	/**
	 * Get the escaped HTML of a plugin status.
	 *
	 * @since    2.0.0
	 * @param    array     $status    Plugin status from Admin_Plugins_Description_Directory::get_results().
	 * @return   string    Empty if there is nothing certain to show.
	 */
	public function get_html( $status ) {
		switch ( $status['status'] ) {
			case Admin_Plugins_Description_Directory::LISTED:
				if ( $this->directory->is_abandoned( $status ) ) {
					return $this->get_badge(
						'abandoned',
						sprintf(
							/* translators: %s: Month and year, e.g. July 2015. */
							__( 'Not updated for over 2 years. Last update: %s', 'admin-plugins-description' ),
							wp_date( _x( 'F Y', 'last update date format', 'admin-plugins-description' ), $status['last_updated'] )
						),
						$status['slug']
					);
				}
				return $this->get_listed_html( $status );

			case Admin_Plugins_Description_Directory::CLOSED:
				return $this->get_badge(
					'security-issue' === $status['reason'] ? 'closed-security' : 'closed',
					$this->get_closed_text( $status ),
					$status['slug']
				);

			case Admin_Plugins_Description_Directory::EXTERNAL:
				return '<span class="apd-status-info">' . esc_html__( 'Not on WordPress.org', 'admin-plugins-description' ) . '</span>';
		}

		return '';
	}

	/**
	 * Get a short summary of a plugin that is fine.
	 *
	 * @since    2.0.0
	 * @param    array     $status    Plugin status.
	 * @return   string
	 */
	private function get_listed_html( $status ) {
		$parts = array();

		if ( $status['last_updated'] ) {
			$parts[] = sprintf(
				/* translators: %s: Time since the last update, e.g. 3 months. */
				__( 'Updated %s ago', 'admin-plugins-description' ),
				human_time_diff( $status['last_updated'] )
			);
		}

		if ( '' !== $status['tested'] ) {
			$parts[] = sprintf(
				/* translators: %s: WordPress version. */
				__( 'Tested up to WordPress %s', 'admin-plugins-description' ),
				$status['tested']
			);
		}

		if ( ! $parts ) {
			return '';
		}

		return '<a class="apd-status-info" href="' . esc_url( $this->get_directory_url( $status['slug'] ) ) . '" target="_blank" rel="noopener noreferrer">'
			. esc_html( implode( ' · ', $parts ) )
			. '</a>';
	}

	/**
	 * Get the description of a closed plugin.
	 *
	 * @since    2.0.0
	 * @param    array     $status    Plugin status.
	 * @return   string
	 */
	private function get_closed_text( $status ) {
		// Reasons seen in the directory API. Any other is shown as sent by the API, in English.
		$reasons = array(
			'security-issue'      => __( 'security issue', 'admin-plugins-description' ),
			'author-request'      => __( 'author request', 'admin-plugins-description' ),
			'guideline-violation' => __( 'guideline violation', 'admin-plugins-description' ),
		);
		$reason  = isset( $reasons[ $status['reason'] ] ) ? $reasons[ $status['reason'] ] : $status['reason_text'];
		$date    = $status['closed_date'] ? wp_date( get_option( 'date_format' ), strtotime( $status['closed_date'] . ' 12:00:00 UTC' ) ) : '';

		if ( $date && $reason ) {
			/* translators: 1: Date, 2: Reason, e.g. security issue. */
			return sprintf( __( 'Closed on WordPress.org on %1$s. Reason: %2$s', 'admin-plugins-description' ), $date, $reason );
		}

		if ( $date ) {
			/* translators: %s: Date. */
			return sprintf( __( 'Closed on WordPress.org on %s', 'admin-plugins-description' ), $date );
		}

		if ( $reason ) {
			/* translators: %s: Reason, e.g. security issue. */
			return sprintf( __( 'Closed on WordPress.org. Reason: %s', 'admin-plugins-description' ), $reason );
		}

		return __( 'Closed on WordPress.org', 'admin-plugins-description' );
	}

	/**
	 * Get a warning badge linking to the plugin page in the directory.
	 *
	 * @since    2.0.0
	 * @param    string    $type    Badge type, used in the class name.
	 * @param    string    $text    Badge text.
	 * @param    string    $slug    The plugin slug.
	 * @return   string
	 */
	private function get_badge( $type, $text, $slug ) {
		return '<a class="apd-status-badge apd-status-badge--' . esc_attr( $type ) . '" href="' . esc_url( $this->get_directory_url( $slug ) ) . '" target="_blank" rel="noopener noreferrer">'
			. '<span class="dashicons dashicons-warning" aria-hidden="true"></span>'
			. esc_html( $text )
			. '</a>';
	}

	/**
	 * Get the plugin page in the directory.
	 *
	 * @since    2.0.0
	 * @param    string    $slug    The plugin slug.
	 * @return   string
	 */
	private function get_directory_url( $slug ) {
		return 'https://wordpress.org/plugins/' . rawurlencode( $slug ) . '/';
	}
}
