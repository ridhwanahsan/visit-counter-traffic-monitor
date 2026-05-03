<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

/**
 * Handles automated database cleanup.
 */
class VCTM_Cron {

	public function __construct() {}

	/**
	 * Register the daily cron job.
	 */
	public function register_cron() {
		if ( ! wp_next_scheduled( 'vctm_daily_cleanup' ) ) {
			wp_schedule_event( time(), 'daily', 'vctm_daily_cleanup' );
		}
		add_action( 'vctm_daily_cleanup', array( $this, 'cleanup_old_data' ) );
	}

	/**
	 * Delete data older than retention days setting.
	 */
	public function cleanup_old_data() {
		$settings = get_option('vctm_settings', array());
		$retention_days = isset($settings['data_retention_days']) ? (int) $settings['data_retention_days'] : 30;

		// If retention is 0, keep forever
		if ( $retention_days <= 0 ) {
			return;
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'vctm_visits';

		$cutoff_date = gmdate('Y-m-d H:i:s', strtotime("-$retention_days days", current_time('timestamp')));

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE visit_time < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$cutoff_date
			)
		);
	}
}
