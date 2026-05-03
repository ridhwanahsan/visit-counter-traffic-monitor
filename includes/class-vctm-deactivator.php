<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Fired during plugin deactivation.
 */
class VCTM_Deactivator {

	/**
	 * Deactivate the plugin.
	 */
	public static function deactivate() {
		// Code to run on plugin deactivation, like clearing transients if any
		delete_transient( 'vctm_active_users_cache' );
		wp_clear_scheduled_hook( 'vctm_daily_cleanup' );
	}

}
