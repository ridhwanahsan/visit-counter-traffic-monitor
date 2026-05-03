<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 */
class VCTM {

	/**
	 * The unique identifier of this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 */
	public function __construct() {
		if ( defined( 'VCTM_VERSION' ) ) {
			$this->version = VCTM_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'visit-counter-traffic-monitor';

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->define_api_hooks();
		$this->define_cron_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 */
	private function load_dependencies() {
		require_once VCTM_PLUGIN_DIR . 'includes/class-vctm-tracker.php';
		require_once VCTM_PLUGIN_DIR . 'includes/class-vctm-api.php';
		require_once VCTM_PLUGIN_DIR . 'includes/class-vctm-cron.php';
		require_once VCTM_PLUGIN_DIR . 'admin/class-vctm-admin.php';
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 */
	private function define_admin_hooks() {
		$plugin_admin = new VCTM_Admin( $this->get_plugin_name(), $this->get_version() );

		add_action( 'admin_menu', array( $plugin_admin, 'add_plugin_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $plugin_admin, 'enqueue_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $plugin_admin, 'enqueue_scripts' ) );
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 */
	private function define_public_hooks() {
		$plugin_public = new VCTM_Tracker();

		// We use wp_footer to track frontend visitors via AJAX or direct hook
		add_action( 'wp_footer', array( $plugin_public, 'track_visitor' ) );
	}

	/**
	 * Register API hooks.
	 */
	private function define_api_hooks() {
		$plugin_api = new VCTM_API();
		add_action( 'rest_api_init', array( $plugin_api, 'register_routes' ) );
	}

	/**
	 * Register cron hooks.
	 */
	private function define_cron_hooks() {
		$plugin_cron = new VCTM_Cron();
		$plugin_cron->register_cron();
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 */
	public function run() {
		// Loader execution logic if using a loader class, else hooks are added directly
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 */
	public function get_version() {
		return $this->version;
	}
}
