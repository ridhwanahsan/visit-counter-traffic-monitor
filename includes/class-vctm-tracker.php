<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles the actual tracking logic for visitors.
 */
class VCTM_Tracker {

	public function __construct() {}

	/**
	 * Track visitor on wp_footer hook.
	 * We inject a lightweight AJAX script for robust tracking that works with caching.
	 */
	public function track_visitor() {
		// Only track on the frontend
		if ( is_admin() ) {
			return;
		}

		// Don't track logged-in users if their role is excluded
		$settings = get_option( 'vctm_settings', array( 'exclude_roles' => array('administrator') ) );
		$exclude_roles = isset( $settings['exclude_roles'] ) && is_array($settings['exclude_roles']) ? $settings['exclude_roles'] : array('administrator');

		if ( is_user_logged_in() ) {
			$current_user = wp_get_current_user();
			$user_roles = $current_user->roles;
			$intersect = array_intersect($exclude_roles, $user_roles);
			if ( ! empty($intersect) ) {
				return;
			}
		}

		// Enqueue the inline script to call our REST API endpoint for tracking
		// This bypasses full page caching mechanisms (like WP Rocket, W3 Total Cache)
		
		$api_url = esc_url_raw( rest_url( 'vctm/v1/track' ) );
		$nonce = wp_create_nonce( 'wp_rest' );
		$host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
		$request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
		$current_url = esc_url_raw( "http" . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "s" : "") . "://" . $host . $request_uri );
		$referrer = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])) : '';

		?>
		<script type="text/javascript">
			(function() {
				// Simple tracking beacon
				var data = {
					url: '<?php echo esc_js($current_url); ?>',
					referrer: '<?php echo esc_js($referrer); ?>',
					resolution: window.screen.width + 'x' + window.screen.height
				};
				
				if (navigator.sendBeacon) {
					var blob = new Blob([JSON.stringify(data)], {type: 'application/json'});
					navigator.sendBeacon('<?php echo esc_url($api_url); ?>', blob);
				} else {
					var xhr = new XMLHttpRequest();
					xhr.open('POST', '<?php echo esc_url($api_url); ?>', true);
					xhr.setRequestHeader('Content-Type', 'application/json');
					xhr.setRequestHeader('X-WP-Nonce', '<?php echo esc_js($nonce); ?>');
					xhr.send(JSON.stringify(data));
				}
			})();
		</script>
		<?php
	}
}
