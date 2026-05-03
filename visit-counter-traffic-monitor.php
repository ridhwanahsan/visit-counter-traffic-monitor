<?php
/**
 * Plugin Name:       Visit Counter - Traffic Monitor
 * Plugin URI:        https://wordpress.org/plugins/visit-counter-traffic-monitor
 * Description:       A modern, real-time website visitor tracking and live analytics dashboard.
 * Version:           1.0.0
 * Author:            ridhwanahsann
 * Author URI:        https://profiles.wordpress.org/ridhwanahsann/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       visit-counter-traffic-monitor
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die( 'Direct access is not allowed.' );
}

define( 'VCTM_VERSION', '1.0.0' );
define( 'VCTM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'VCTM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function vctm_activate() {
	require_once VCTM_PLUGIN_DIR . 'includes/class-vctm-activator.php';
	VCTM_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function vctm_deactivate() {
	require_once VCTM_PLUGIN_DIR . 'includes/class-vctm-deactivator.php';
	VCTM_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'vctm_activate' );
register_deactivation_hook( __FILE__, 'vctm_deactivate' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require VCTM_PLUGIN_DIR . 'includes/class-vctm.php';

/**
 * Begins execution of the plugin.
 */
function vctm_run() {
	$plugin = new VCTM();
	$plugin->run();
}
vctm_run();
