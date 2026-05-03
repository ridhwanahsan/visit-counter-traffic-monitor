<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * The admin-specific functionality of the plugin.
 */
class VCTM_Admin {

	private $plugin_name;
	private $version;

	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;
	}

	/**
	 * Register the admin menu.
	 */
	public function add_plugin_admin_menu() {
		add_menu_page(
			'Traffic Monitor', 
			'Traffic Monitor', 
			'manage_options', 
			$this->plugin_name, 
			array( $this, 'display_plugin_admin_page' ), 
			'dashicons-chart-area', 
			26 
		);
		add_submenu_page(
			$this->plugin_name,
			'Overview',
			'Overview',
			'manage_options',
			$this->plugin_name,
			array( $this, 'display_plugin_admin_page' )
		);
		add_submenu_page(
			$this->plugin_name,
			'Visitor Logs',
			'Visitor Logs',
			'manage_options',
			$this->plugin_name . '&tab=logs',
			array( $this, 'display_plugin_admin_page' )
		);
		add_submenu_page(
			$this->plugin_name,
			'Settings',
			'Settings',
			'manage_options',
			$this->plugin_name . '&tab=settings',
			array( $this, 'display_plugin_admin_page' )
		);
	}

	/**
	 * Enqueue styles for the admin area.
	 */
	public function enqueue_styles( $hook ) {
		if ( 'toplevel_page_' . $this->plugin_name !== $hook ) {
			return;
		}
		
		// Enqueue compiled React CSS
		if ( file_exists( VCTM_PLUGIN_DIR . 'admin/app/dist/assets/index.css' ) ) {
			// Find the actual file name if it has a hash
			$files = glob( VCTM_PLUGIN_DIR . 'admin/app/dist/assets/*.css' );
			if ( ! empty( $files ) ) {
				$file_url = VCTM_PLUGIN_URL . 'admin/app/dist/assets/' . basename( $files[0] );
				wp_enqueue_style( $this->plugin_name, $file_url, array(), $this->version, 'all' );
			}
		}
	}

	/**
	 * Enqueue scripts for the admin area.
	 */
	public function enqueue_scripts( $hook ) {
		if ( 'toplevel_page_' . $this->plugin_name !== $hook ) {
			return;
		}

		// Load React App from dist folder
		$script_url = '';
		$files = glob( VCTM_PLUGIN_DIR . 'admin/app/dist/assets/*.js' );
		if ( ! empty( $files ) ) {
			$script_url = VCTM_PLUGIN_URL . 'admin/app/dist/assets/' . basename( $files[0] );
			wp_enqueue_script( $this->plugin_name, $script_url, array( 'wp-element' ), $this->version, true );

			wp_localize_script( $this->plugin_name, 'vctmSettings', array(
				'apiUrl' => esc_url_raw( rest_url( 'vctm/v1' ) ),
				'nonce'  => wp_create_nonce( 'wp_rest' ),
				'assetsUrl' => esc_url_raw( VCTM_PLUGIN_URL . 'admin/app/dist/assets/' )
			) );
		}
	}

	/**
	 * Display the React mount point.
	 */
	public function display_plugin_admin_page() {
		?>
		<div class="wrap">
			<div id="vctm-admin-app">
				<p>Loading Traffic Monitor Dashboard...</p>
			</div>
		</div>
		<?php
	}
}
