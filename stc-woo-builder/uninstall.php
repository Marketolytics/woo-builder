<?php
/**
 * Uninstall routine — removes plugin data when the plugin is deleted.
 *
 * Only runs when the user deletes the plugin from the WordPress admin.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

// If uninstall is not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * By default we KEEP enquiry data on uninstall to avoid accidental data loss.
 * Set the option 'stcwb_delete_data_on_uninstall' to 'yes' (in Settings, or
 * via code) to fully remove the table and options.
 */
$delete_data = get_option( 'stcwb_delete_data_on_uninstall', 'no' );

if ( 'yes' !== $delete_data ) {
	return;
}

global $wpdb;

// Drop the enquiries table.
$table = $wpdb->prefix . 'stc_enquiries';
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DROP TABLE IF EXISTS {$table}" );

// Remove options.
$options = array(
	'stcwb_settings',
	'stcwb_version',
	'stcwb_db_version',
	'stcwb_installed_at',
	'stcwb_delete_data_on_uninstall',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

// Clear any cached product query data.
wp_cache_flush();
