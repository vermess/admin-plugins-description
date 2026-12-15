<?php

/**
 * Fired when the plugin is uninstalled.
 *
 * Deletes all notes and the backup of the notes migrated from version 1.x.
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

if ( is_multisite() ) {
	$apd_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $apd_site_ids as $apd_site_id ) {
		switch_to_blog( $apd_site_id );
		delete_option( 'apd-descriptions' );
		delete_option( 'apd-descriptions-backup' );
		restore_current_blog();
	}
} else {
	delete_option( 'apd-descriptions' );
	delete_option( 'apd-descriptions-backup' );
}
