<?php

/**
 * Checks the installed plugins in the WordPress.org plugin directory.
 *
 * @link       https://michalrobak.pl
 * @since      2.0.0
 *
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/includes
 */

/**
 * Checks the installed plugins in the WordPress.org plugin directory.
 *
 * Only refresh() connects to WordPress.org and nothing calls it automatically, so
 * the caller decides when it is allowed. The other methods use saved data.
 *
 * @since      2.0.0
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/includes
 */
class Admin_Plugins_Description_Directory {

	const API_URL = 'https://api.wordpress.org/plugins/info/1.2/';

	/**
	 * Site transient with the results of the last successful check.
	 */
	const STATUS_TRANSIENT = 'apd_plugin_status';

	/**
	 * Site transient that delays the next attempt after a failed check.
	 */
	const RETRY_TRANSIENT = 'apd_plugin_status_retry';

	/**
	 * Number of plugins checked with one request.
	 */
	const BATCH_SIZE = 25;

	/**
	 * Plugin statuses. Unknown means there is nothing certain to show.
	 */
	const LISTED   = 'listed';
	const CLOSED   = 'closed';
	const EXTERNAL = 'external';
	const UNKNOWN  = 'unknown';

	/**
	 * Get the saved results.
	 *
	 * @since    2.0.0
	 * @return   array    {
	 *     @type int   $checked_at Time of the last successful check, 0 if there was none.
	 *     @type array $plugins    Statuses indexed by plugin file, see get_status_from_response().
	 * }
	 */
	public function get_results() {
		$results = get_site_transient( self::STATUS_TRANSIENT );

		if ( ! is_array( $results ) || ! isset( $results['checked_at'], $results['plugins'] ) || ! is_array( $results['plugins'] ) ) {
			return array(
				'checked_at' => 0,
				'plugins'    => array(),
			);
		}

		return $results;
	}

	/**
	 * Check if the saved results are missing, older than a day or incomplete.
	 *
	 * @since    2.0.0
	 * @return   bool
	 */
	public function needs_refresh() {
		if ( get_site_transient( self::RETRY_TRANSIENT ) ) {
			return false;
		}

		$results = $this->get_results();
		if ( $results['checked_at'] < time() - DAY_IN_SECONDS ) {
			return true;
		}

		return (bool) array_diff_key( $this->get_installed_plugins(), $results['plugins'] );
	}

	/**
	 * Check all installed plugins and save the results.
	 *
	 * If anything goes wrong, the previous results stay untouched.
	 *
	 * @since    2.0.0
	 * @return   bool    Whether the check was successful.
	 */
	public function refresh() {
		$plugins  = $this->get_installed_plugins();
		$sources  = $this->get_sources( $plugins );
		$slugs    = array_filter( wp_list_pluck( $sources, 'slug' ), 'strlen' );
		$response = $this->fetch( array_values( array_unique( $slugs ) ) );

		if ( null === $response ) {
			set_site_transient( self::RETRY_TRANSIENT, 1, HOUR_IN_SECONDS );
			return false;
		}

		$statuses = array();
		foreach ( $sources as $plugin_file => $source ) {
			if ( '' === $source['slug'] ) {
				$statuses[ $plugin_file ] = array( 'status' => self::EXTERNAL );
				continue;
			}

			$statuses[ $plugin_file ] = $this->get_status_from_response(
				$response[ $source['slug'] ],
				$source['slug'],
				$source['is_certain'],
				$plugins[ $plugin_file ]['Name']
			);
		}

		set_site_transient(
			self::STATUS_TRANSIENT,
			array(
				'checked_at' => time(),
				'plugins'    => $statuses,
			),
			MONTH_IN_SECONDS
		);
		delete_site_transient( self::RETRY_TRANSIENT );

		return true;
	}

	/**
	 * Check if a plugin in the directory has not been updated for over 2 years.
	 *
	 * @since    2.0.0
	 * @param    array    $status    Plugin status from get_results().
	 * @return   bool
	 */
	public function is_abandoned( $status ) {
		return self::LISTED === $status['status']
			&& ! empty( $status['last_updated'] )
			&& $status['last_updated'] < time() - 2 * YEAR_IN_SECONDS;
	}

	/**
	 * Get the installed plugins, without must-use plugins and drop-ins.
	 *
	 * @since    2.0.0
	 * @return   array
	 */
	private function get_installed_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return get_plugins();
	}

	/**
	 * Find the directory slug of each plugin.
	 *
	 * @since    2.0.0
	 * @param    array    $plugins    Installed plugins.
	 * @return   array    Indexed by plugin file. The slug is empty if the plugin declares
	 *                    another source. If is_certain is false, the slug is only a guess
	 *                    and it may belong to a different plugin.
	 */
	private function get_sources( $plugins ) {
		$updates = get_site_transient( 'update_plugins' );
		$sources = array();

		foreach ( $plugins as $plugin_file => $plugin_data ) {
			// WordPress has already matched this plugin. Its slug can differ from the folder name.
			$slug = $this->get_slug_from_updates( $updates, $plugin_file );
			if ( '' !== $slug ) {
				$sources[ $plugin_file ] = array(
					'slug'       => $slug,
					'is_certain' => true,
				);
				continue;
			}

			if ( ! empty( $plugin_data['UpdateURI'] ) ) {
				$is_directory = preg_match( '#^(?:https?://)?(?:wordpress\.org|w\.org)/plugins?/([^/]+)/?$#i', $plugin_data['UpdateURI'], $matches );

				$sources[ $plugin_file ] = array(
					'slug'       => $is_directory ? $matches[1] : '',
					'is_certain' => true,
				);
				continue;
			}

			$sources[ $plugin_file ] = array(
				'slug'       => false === strpos( $plugin_file, '/' ) ? basename( $plugin_file, '.php' ) : dirname( $plugin_file ),
				'is_certain' => false,
			);
		}

		return $sources;
	}

	/**
	 * Get the plugin slug from the data WordPress saves when it checks for updates.
	 *
	 * @since    2.0.0
	 * @param    mixed     $updates        The update_plugins site transient.
	 * @param    string    $plugin_file    The plugin file.
	 * @return   string    Empty if WordPress has not found the plugin in the directory.
	 */
	private function get_slug_from_updates( $updates, $plugin_file ) {
		foreach ( array( 'response', 'no_update' ) as $group ) {
			if ( ! isset( $updates->{$group}[ $plugin_file ] ) ) {
				continue;
			}

			$update = (object) $updates->{$group}[ $plugin_file ];
			if ( isset( $update->id ) && preg_match( '#^w\.org/plugins/([^/]+)$#', (string) $update->id, $matches ) ) {
				return $matches[1];
			}
		}

		return '';
	}

	/**
	 * Get plugin information from the directory.
	 *
	 * @since    2.0.0
	 * @param    array    $slugs    Plugin slugs.
	 * @return   array|null    Responses indexed by slug, null if the directory cannot be checked.
	 */
	private function fetch( $slugs ) {
		$plugins = array();

		foreach ( array_chunk( $slugs, self::BATCH_SIZE ) as $batch ) {
			$response = $this->request( array( 'slugs' => $batch ) );
			if ( null === $response ) {
				return null;
			}

			foreach ( $batch as $slug ) {
				// WordPress itself does not use batch requests, so do not rely on them.
				$plugin = isset( $response[ $slug ] ) ? $response[ $slug ] : $this->request( array( 'slug' => $slug ) );

				if ( ! is_array( $plugin ) || ( ! isset( $plugin['error'] ) && ! isset( $plugin['slug'] ) ) ) {
					return null;
				}

				$plugins[ $slug ] = $plugin;
			}
		}

		return $plugins;
	}

	/**
	 * Send a request to the directory API.
	 *
	 * The plugins_api() function is not used, because it drops the date and the reason
	 * of closing a plugin.
	 *
	 * @since    2.0.0
	 * @param    array    $args    The slug or slugs to check.
	 * @return   array|null    Decoded response, empty if it is not valid. Null if the
	 *                         directory is not available.
	 */
	private function request( $args ) {
		// Skip long texts and lists that are not needed.
		$args['fields'] = array_fill_keys(
			array( 'sections', 'versions', 'reviews', 'ratings', 'contributors', 'banners', 'icons', 'screenshots', 'tags', 'compatibility' ),
			0
		);

		$query = http_build_query(
			array(
				'action'  => 'plugin_information',
				'request' => $args,
			),
			'',
			'&'
		);

		$response = wp_remote_get(
			self::API_URL . '?' . $query,
			array(
				'timeout'    => 10,
				// The default value contains the site address.
				'user-agent' => 'admin-plugins-description/' . ADMIN_PLUGINS_DESCRIPTION_VERSION,
			)
		);

		// No connection, a server error or too many requests. There is no point in asking again now.
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 0 === $code || 429 === $code || $code >= 500 ) {
			return null;
		}

		// Other codes are fine, e.g. a closed or missing plugin returns 404 with a valid body.
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		return is_array( $body ) ? $body : array();
	}

	/**
	 * Convert a directory response to a plugin status.
	 *
	 * @since    2.0.0
	 * @param    array     $response      Directory response for the plugin.
	 * @param    string    $slug          The plugin slug.
	 * @param    bool      $is_certain    Whether the slug certainly belongs to the plugin.
	 * @param    string    $name          Name of the installed plugin.
	 * @return   array     {
	 *     @type string $status       One of the status constants.
	 *     @type string $slug         Listed and closed plugins only.
	 *     @type string $version      Listed plugins only.
	 *     @type string $tested       Listed plugins only. The highest tested WordPress version.
	 *     @type int    $last_updated Listed plugins only. Timestamp, 0 if unknown.
	 *     @type string $closed_date  Closed plugins only. Y-m-d, empty if unknown.
	 *     @type string $reason       Closed plugins only. Reason code, empty if unknown.
	 *     @type string $reason_text  Closed plugins only. Reason in English, empty if unknown.
	 * }
	 */
	private function get_status_from_response( $response, $slug, $is_certain, $name ) {
		$error = isset( $response['error'] ) ? $response['error'] : '';

		if ( 'Plugin not found.' === $error ) {
			return array( 'status' => $is_certain ? self::UNKNOWN : self::EXTERNAL );
		}

		if ( '' !== $error && 'closed' !== $error ) {
			return array( 'status' => self::UNKNOWN );
		}

		// A different plugin can use the same slug. Do not show its status.
		if ( ! $is_certain && ! $this->is_same_name( $name, $this->get_text( $response, 'name' ) ) ) {
			return array( 'status' => self::UNKNOWN );
		}

		if ( 'closed' === $error ) {
			$closed_date = $this->get_text( $response, 'closed_date' );

			return array(
				'status'      => self::CLOSED,
				'slug'        => $slug,
				'closed_date' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $closed_date ) ? $closed_date : '',
				'reason'      => sanitize_key( $this->get_text( $response, 'reason' ) ),
				'reason_text' => $this->get_text( $response, 'reason_text' ),
			);
		}

		return array(
			'status'       => self::LISTED,
			'slug'         => $slug,
			'version'      => $this->get_text( $response, 'version' ),
			'tested'       => $this->get_text( $response, 'tested' ),
			'last_updated' => (int) strtotime( $this->get_text( $response, 'last_updated' ) ),
		);
	}

	/**
	 * Get a text field from a directory response.
	 *
	 * @since    2.0.0
	 * @param    array     $response    Directory response for the plugin.
	 * @param    string    $field       Field name.
	 * @return   string    Empty if the field is missing. The API uses false for empty fields.
	 */
	private function get_text( $response, $field ) {
		return isset( $response[ $field ] ) && is_string( $response[ $field ] ) ? sanitize_text_field( $response[ $field ] ) : '';
	}

	/**
	 * Compare the name of the installed plugin with the name in the directory.
	 *
	 * One of them often has an additional tagline, e.g. "Yoast SEO" and
	 * "Yoast SEO - Advanced SEO", so it is enough if one starts with the other.
	 *
	 * @since    2.0.0
	 * @param    string    $installed    Name of the installed plugin.
	 * @param    string    $listed       Name in the directory.
	 * @return   bool
	 */
	private function is_same_name( $installed, $listed ) {
		$installed = sanitize_title( $installed );
		$listed    = sanitize_title( $listed );

		if ( '' === $installed || '' === $listed ) {
			return false;
		}

		return 0 === strpos( $installed . '-', $listed . '-' ) || 0 === strpos( $listed . '-', $installed . '-' );
	}
}
