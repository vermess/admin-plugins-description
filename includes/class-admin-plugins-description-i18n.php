<?php

/**
 * Define the internationalization functionality
 *
 * Loads and defines the internationalization files for this plugin
 * so that it is ready for translation.
 *
 * @link       https://michalrobak.pl
 * @since      1.0.0
 *
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/includes
 */

/**
 * Define the internationalization functionality.
 *
 * Loads and defines the internationalization files for this plugin
 * so that it is ready for translation.
 *
 * @since      1.0.0
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/includes
 * @author     Michał Robak <hello@michalrobak.pl>
 */
class Admin_Plugins_Description_i18n {


	/**
	 * Load the translations.
	 *
	 * WordPress uses only the language pack from translate.wordpress.org when
	 * there is one, so strings added in a new version stay in English until they
	 * are translated there. Both are loaded instead: the language pack first, so
	 * its translations win, then the translations shipped with the plugin, which
	 * fill in the strings the language pack does not have yet.
	 *
	 * @since    1.0.0
	 */
	public function load_plugin_textdomain() {
		$domain = 'admin-plugins-description';
		$locale = determine_locale();

		if ( 'en_US' === $locale ) {
			return;
		}

		load_textdomain( $domain, WP_LANG_DIR . '/plugins/' . $domain . '-' . $locale . '.mo', $locale );
		load_textdomain( $domain, plugin_dir_path( __DIR__ ) . 'languages/' . $domain . '-' . $locale . '.mo', $locale );
	}



}
