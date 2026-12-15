<?php

/**
 * Moves notes saved by version 1.0 to the current storage format.
 *
 * @link       https://michalrobak.pl
 * @since      1.1.0
 *
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/includes
 */

/**
 * Moves notes saved by version 1.0 to the current storage format.
 *
 * Version 1.0 used sanitize_title( plugin name ) as the note key, now it is the
 * plugin file (e.g. akismet/akismet.php). The old keys never contain a dot, so
 * both formats can be told apart without storing a data version.
 *
 * @since      1.1.0
 * @package    Admin_Plugins_Description
 * @subpackage Admin_Plugins_Description/includes
 */
class Admin_Plugins_Description_Migration
{

	/**
	 * Migrate the old notes that match an installed plugin.
	 *
	 * Notes without a match (e.g. the plugin is not installed at the moment) stay
	 * in the option and are checked again on the next visit to the plugins page.
	 *
	 * @since    1.1.0
	 */
	public function migrate()
	{
		$notes = get_option('apd-descriptions', array());
		if (! is_array($notes)) {
			return;
		}

		$legacy_notes = array_filter($notes, array($this, 'is_legacy_key'), ARRAY_FILTER_USE_KEY);
		if (empty($legacy_notes)) {
			return;
		}

		$migrated = array();
		foreach ($this->get_legacy_keys() as $plugin_file => $keys) {
			foreach ($keys as $key) {
				if (! isset($legacy_notes[$key])) {
					continue;
				}
				// A note already saved in the new format is newer, so it wins.
				if (! isset($notes[$plugin_file])) {
					$notes[$plugin_file] = $legacy_notes[$key];
				}
				$migrated[$key] = true;
			}
		}

		if (empty($migrated)) {
			return;
		}

		// Does nothing if the backup exists, so it always holds the original 1.0 data.
		add_option('apd-descriptions-backup', $legacy_notes, '', false);

		update_option('apd-descriptions', array_diff_key($notes, $migrated), false);
	}

	/**
	 * Check if a note key comes from version 1.0.
	 *
	 * @since    1.1.0
	 * @param    string|int    $key    The note key.
	 * @return   bool
	 */
	private function is_legacy_key($key)
	{
		return '.php' !== substr((string) $key, -4);
	}

	/**
	 * Get the keys version 1.0 could have used for each installed plugin.
	 *
	 * Version 1.0 used the name shown on the plugins list. It can be translated or
	 * changed by a white label plugin, so all these variants are checked.
	 *
	 * @since    1.1.0
	 * @return   array    Lists of old keys indexed by plugin file.
	 */
	private function get_legacy_keys()
	{
		$legacy_keys = array();

		$plugins = get_plugins();
		// The filter WordPress applies to the plugins list, used to rename plugins.
		$listed_plugins = apply_filters('all_plugins', $plugins);

		foreach ($plugins as $plugin_file => $plugin_data) {
			$translated = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin_file, false, true);

			$names = array($translated['Name'], $plugin_data['Name']);
			if (isset($listed_plugins[$plugin_file]['Name'])) {
				array_unshift($names, $listed_plugins[$plugin_file]['Name']);
			}

			// An empty key would match notes of unrelated plugins.
			$legacy_keys[$plugin_file] = array_filter(array_unique(array_map('sanitize_title', $names)), 'strlen');
		}

		// Must-use plugins and drop-ins are listed on the same page.
		foreach (get_mu_plugins() + get_dropins() as $plugin_file => $plugin_data) {
			if (! isset($legacy_keys[$plugin_file])) {
				$legacy_keys[$plugin_file] = array_filter(array(sanitize_title($plugin_data['Name'])), 'strlen');
			}
		}

		return $legacy_keys;
	}
}
