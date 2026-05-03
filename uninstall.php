<?php
/**
 * Fired when the plugin is uninstalled.
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Check settings if user wants to delete data on uninstall.
// For now, let's keep it safe and ONLY delete if explicitly permitted (optional setting later).
// However, standard WP plugin practice is to clean up if setting is enabled.
// Assuming we have an option 'vctm_delete_data_on_uninstall'.
$vctm_delete_data = get_option( 'vctm_delete_data_on_uninstall', false );

if ( $vctm_delete_data ) {
	global $wpdb;
	
	// Drop custom table
	$vctm_table_name = esc_sql( $wpdb->prefix . 'vctm_visits' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS {$vctm_table_name}" );
	
	// Delete options
	delete_option( 'vctm_settings' );
	delete_option( 'vctm_version' );
	delete_option( 'vctm_delete_data_on_uninstall' );
}
