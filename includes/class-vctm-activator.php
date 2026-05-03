<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Fired during plugin activation.
 */
class VCTM_Activator {

	/**
	 * Activate the plugin.
	 */
	public static function activate() {
		self::create_custom_tables();
		
		// Set default options if they don't exist
		if ( false === get_option( 'vctm_delete_data_on_uninstall' ) ) {
			add_option( 'vctm_delete_data_on_uninstall', false );
		}

		add_option( 'vctm_version', VCTM_VERSION );
	}

	/**
	 * Create custom database tables.
	 */
	private static function create_custom_tables() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'vctm_visits';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table_name (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			ip_address varchar(45) NOT NULL,
			user_agent text,
			device_type varchar(20),
			browser varchar(50),
			os varchar(50),
			country varchar(50),
			country_code varchar(10),
			referrer text,
			current_url text,
			visit_time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
			is_unique boolean DEFAULT 1,
			PRIMARY KEY  (id),
			KEY visit_time (visit_time),
			KEY ip_address (ip_address)
		) $charset_collate;";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
		dbDelta( $sql );
	}
}
