<?php

/**
 * Fired when the plugin is uninstalled.
 *
 * Deletes the notes, the backup of the notes migrated from version 1.0 and the
 * settings, unless the site chose to keep them. The saved WordPress.org statuses
 * are always deleted.
 *
 * @link       https://michalrobak.pl
 * @since      1.0.0
 *
 * @package    Admin_Plugins_Description
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete the data of the current site, unless the site chose to keep it.
 *
 * @since    2.0.0
 */
function apd_uninstall_site() {
	$settings = get_option( 'apd-settings', array() );

	if ( is_array( $settings ) && ! empty( $settings['keep_notes'] ) ) {
		return;
	}

	delete_option( 'apd-descriptions' );
	delete_option( 'apd-descriptions-backup' );
	delete_option( 'apd-settings' );
}

if ( is_multisite() ) {
	$apd_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $apd_site_ids as $apd_site_id ) {
		switch_to_blog( $apd_site_id );
		apd_uninstall_site();
		restore_current_blog();
	}
} else {
	apd_uninstall_site();
}

// Shared by all sites of a network. Easy to download again.
delete_site_transient( 'apd_plugin_status' );
delete_site_transient( 'apd_plugin_status_retry' );
