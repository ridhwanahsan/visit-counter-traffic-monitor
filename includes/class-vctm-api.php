	<?php
	if ( ! defined( 'ABSPATH' ) ) exit;

	/**
	 * Registers REST API endpoints.
	 */
	class VCTM_API
	{

		public function register_routes()
		{
			// Tracking Endpoint
			register_rest_route('vctm/v1', '/track', array(
				'methods' => 'POST',
				'callback' => array($this, 'record_visit'),
				'permission_callback' => '__return_true', // Open for public tracking
			));

			// Stats Overview
			register_rest_route('vctm/v1', '/stats/overview', array(
				'methods' => 'GET',
				'callback' => array($this, 'get_overview_stats'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));

			// Chart Data
			register_rest_route('vctm/v1', '/stats/chart', array(
				'methods' => 'GET',
				'callback' => array($this, 'get_chart_data'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));

			// Realtime Users
			register_rest_route('vctm/v1', '/stats/realtime', array(
				'methods' => 'GET',
				'callback' => array($this, 'get_realtime_users'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));

			// Demographics
			register_rest_route('vctm/v1', '/stats/demographics', array(
				'methods' => 'GET',
				'callback' => array($this, 'get_demographics'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));

			// Settings
			register_rest_route('vctm/v1', '/settings', array(
				'methods' => 'GET',
				'callback' => array($this, 'get_settings'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));
			register_rest_route('vctm/v1', '/settings', array(
				'methods' => 'POST',
				'callback' => array($this, 'save_settings'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));

			// Top Pages
			register_rest_route('vctm/v1', '/stats/top-pages', array(
				'methods' => 'GET',
				'callback' => array($this, 'get_top_pages'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));

			// Top Referrers
			register_rest_route('vctm/v1', '/stats/top-referrers', array(
				'methods' => 'GET',
				'callback' => array($this, 'get_top_referrers'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));

			// Top Countries
			register_rest_route('vctm/v1', '/stats/top-countries', array(
				'methods' => 'GET',
				'callback' => array($this, 'get_top_countries'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));

			// Logs
			register_rest_route('vctm/v1', '/stats/logs', array(
				'methods' => 'GET',
				'callback' => array($this, 'get_visitor_logs'),
				'permission_callback' => array($this, 'check_admin_permissions'),
			));
		}

		public function check_admin_permissions()
		{
			return current_user_can('manage_options');
		}

		public function record_visit(WP_REST_Request $request)
		{
			global $wpdb;
			$table_name = $wpdb->prefix . 'vctm_visits';

			$params = $request->get_json_params();
			$url = isset($params['url']) ? sanitize_url($params['url']) : '';
			$referrer = isset($params['referrer']) ? sanitize_url($params['referrer']) : '';

			// Get visitor info safely
			$ip_address = $this->get_client_ip();

			$settings = get_option('vctm_settings', array());
			$ignored_ips_string = isset($settings['ignore_ips']) ? $settings['ignore_ips'] : '';
			$ignored_ips = array_filter(array_map('trim', explode("\n", $ignored_ips_string)));

			if (in_array($ip_address, $ignored_ips)) {
				return rest_ensure_response(array('success' => true, 'message' => 'IP ignored'));
			}

			$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';

			$device_type = $this->parse_device_type($user_agent);
			$browser = $this->parse_browser($user_agent);
			$os = $this->parse_os($user_agent);

			// Geo-Location Tracking via ip-api.com (Using real IP)
			$country = 'Unknown';
			$country_code = '';
			if ($ip_address !== 'UNKNOWN' && $ip_address !== '127.0.0.1' && $ip_address !== '::1') {
				$geo_cache_key = 'vctm_geo_' . md5($ip_address);
				$cached_country = get_transient($geo_cache_key);

				if ($cached_country !== false && is_array($cached_country)) {
					$country = $cached_country['country'];
					$country_code = $cached_country['country_code'];
				} else {
					$response = wp_remote_get("http://ip-api.com/json/{$ip_address}?fields=country,countryCode");
					if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) == 200) {
						$body = json_decode(wp_remote_retrieve_body($response), true);
						if (isset($body['country'])) {
							$country = sanitize_text_field($body['country']);
							$country_code = sanitize_text_field($body['countryCode']);
							set_transient($geo_cache_key, array('country' => $country, 'country_code' => $country_code), WEEK_IN_SECONDS);
						}
					}
				}
			} else if ($ip_address === '127.0.0.1' || $ip_address === '::1') {
				$country = 'Localhost';
				$country_code = 'local';
			}

			// Anonymize IP for storage (GDPR friendly - mask last octet)
			$ip_parts = explode('.', $ip_address);
			if (count($ip_parts) === 4) {
				$ip_parts[3] = '0';
				$ip_address = implode('.', $ip_parts);
			}

			$visit_time = current_time('mysql');

			// Check if unique (in the last 24 hours)
			$is_unique = 1;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$recent_visit = $wpdb->get_var($wpdb->prepare(
				"SELECT id FROM {$table_name} WHERE ip_address = %s AND visit_time >= %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$ip_address,
				gmdate('Y-m-d H:i:s', strtotime('-24 hours', current_time('timestamp')))
			));

			if ($recent_visit) {
				$is_unique = 0;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->insert(
				$table_name,
				array(
					'ip_address' => $ip_address,
					'user_agent' => $user_agent,
					'device_type' => $device_type,
					'browser' => $browser,
					'os' => $os,
					'country' => $country,
					'country_code' => $country_code,
					'referrer' => $referrer,
					'current_url' => $url,
					'visit_time' => $visit_time,
					'is_unique' => $is_unique,
				),
				array(
					'%s',
					'%s',
					'%s',
					'%s',
					'%s',
					'%s',
					'%s',
					'%s',
					'%s',
					'%s',
					'%d'
				)
			);

			// Clear overview cache
			delete_transient('vctm_overview_stats');

			return rest_ensure_response(array('success' => true));
		}

		private function get_client_ip()
		{
			$ipaddress = '';
			if (isset($_SERVER['HTTP_CLIENT_IP'])) {
				$ipaddress = sanitize_text_field(wp_unslash($_SERVER['HTTP_CLIENT_IP']));
			} else if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
				$ipaddress = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']));
			} else if (isset($_SERVER['HTTP_X_FORWARDED'])) {
				$ipaddress = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED']));
			} else if (isset($_SERVER['HTTP_FORWARDED_FOR'])) {
				$ipaddress = sanitize_text_field(wp_unslash($_SERVER['HTTP_FORWARDED_FOR']));
			} else if (isset($_SERVER['HTTP_FORWARDED'])) {
				$ipaddress = sanitize_text_field(wp_unslash($_SERVER['HTTP_FORWARDED']));
			} else if (isset($_SERVER['REMOTE_ADDR'])) {
				$ipaddress = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
			} else {
				$ipaddress = 'UNKNOWN';
			}

			// Ensure valid IP
			return filter_var($ipaddress, FILTER_VALIDATE_IP) ? $ipaddress : 'UNKNOWN';
		}

		private function parse_device_type($user_agent)
		{
			if (preg_match('/(tablet|ipad|playbook)|(android(?!.*(mobi|opera mini)))/i', strtolower($user_agent))) {
				return 'Tablet';
			}
			if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i', strtolower($user_agent))) {
				return 'Mobile';
			}
			return 'Desktop';
		}

		private function parse_browser($user_agent)
		{
			if (strpos($user_agent, 'Firefox') !== false)
				return 'Firefox';
			if (strpos($user_agent, 'Chrome') !== false)
				return 'Chrome';
			if (strpos($user_agent, 'Safari') !== false)
				return 'Safari';
			if (strpos($user_agent, 'Edge') !== false)
				return 'Edge';
			if (strpos($user_agent, 'MSIE') !== false || strpos($user_agent, 'Trident/') !== false)
				return 'Internet Explorer';
			return 'Other';
		}

		private function parse_os($user_agent)
		{
			if (strpos($user_agent, 'Windows') !== false)
				return 'Windows';
			if (strpos($user_agent, 'Mac') !== false)
				return 'Mac';
			if (strpos($user_agent, 'Linux') !== false)
				return 'Linux';
			if (strpos($user_agent, 'Android') !== false)
				return 'Android';
			if (strpos($user_agent, 'iOS') !== false || strpos($user_agent, 'iPhone') !== false)
				return 'iOS';
			return 'Other';
		}

		// Stats endpoints for Dashboard
		public function get_overview_stats()
		{
			$cached = get_transient('vctm_overview_stats');
			if ($cached !== false) {
				return rest_ensure_response($cached);
			}

			global $wpdb;
			$table_name = $wpdb->prefix . 'vctm_visits';

			$today = current_time('Y-m-d');

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$total_today = $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE DATE(visit_time) = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$today
			));
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$unique_today = $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE DATE(visit_time) = %s AND is_unique = 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$today
			));
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$total_all = $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name}" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			));

			$stats = array(
				'totalToday' => (int) $total_today,
				'uniqueToday' => (int) $unique_today,
				'totalAll' => (int) $total_all,
			);

			set_transient('vctm_overview_stats', $stats, MINUTE_IN_SECONDS * 5);

			return rest_ensure_response($stats);
		}

		public function get_chart_data(WP_REST_Request $request)
		{
			global $wpdb;
			$table_name = $wpdb->prefix . 'vctm_visits';

			$days = (int) $request->get_param('days');
			if ($days <= 0)
				$days = 7;

			$cache_key = 'vctm_chart_stats_' . $days;
			$cached = get_transient($cache_key);
			if ($cached !== false) {
				return rest_ensure_response($cached);
			}

			$data = array();
			for ($i = $days - 1; $i >= 0; $i--) {
				$date = gmdate('Y-m-d', strtotime("-$i days", current_time('timestamp')));

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
				$stats = $wpdb->get_row($wpdb->prepare(
					"SELECT COUNT(*) as total, SUM(is_unique) as unique_visits FROM {$table_name} WHERE DATE(visit_time) = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$date
				));
				$count = $stats->total;
				$unique = $stats->unique_visits;

				$data[] = array(
					'date' => gmdate('M d', strtotime($date)),
					'visits' => (int) $count,
					'unique' => (int) $unique
				);
			}

			set_transient($cache_key, $data, MINUTE_IN_SECONDS * 10);

			return rest_ensure_response($data);
		}

		public function get_realtime_users()
		{
			global $wpdb;
			$table_name = $wpdb->prefix . 'vctm_visits';

			// Users active in last 5 minutes
			$five_mins_ago = gmdate('Y-m-d H:i:s', strtotime('-5 minutes', current_time('timestamp')));

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$active_users = $wpdb->get_var($wpdb->prepare(
				"SELECT COUNT(DISTINCT ip_address) FROM {$table_name} WHERE visit_time >= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$five_mins_ago
			));

			return rest_ensure_response(array(
				'activeUsers' => (int) $active_users
			));
		}

		public function get_demographics(WP_REST_Request $request)
		{
			global $wpdb;
			$table_name = $wpdb->prefix . 'vctm_visits';

			$days = (int) $request->get_param('days');
			$where = "1=1";
			$query_params = array();

			if ($days > 0) {
				$cutoff = gmdate('Y-m-d H:i:s', strtotime("-$days days", current_time('timestamp')));
				$where .= " AND visit_time >= %s";
				$query_params[] = $cutoff;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$devices = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT device_type as name, COUNT(*) as value FROM {$table_name} WHERE $where GROUP BY device_type", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					...$query_params
				),
				ARRAY_A
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$browsers = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT browser as name, COUNT(*) as value FROM {$table_name} WHERE $where GROUP BY browser", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					...$query_params
				),
				ARRAY_A
			);

			foreach ($devices as &$d)
				$d['value'] = (int) $d['value'];
			foreach ($browsers as &$b)
				$b['value'] = (int) $b['value'];

			return rest_ensure_response(array(
				'devices' => $devices,
				'browsers' => $browsers
			));
		}

		public function get_settings()
		{
			$settings = get_option('vctm_settings', array(
				'exclude_roles' => array('administrator'),
				'ignore_ips' => '',
				'data_retention_days' => 30
			));
			return rest_ensure_response($settings);
		}

		public function save_settings(WP_REST_Request $request)
		{
			$params = $request->get_json_params();
			$settings = array(
				'exclude_roles' => isset($params['exclude_roles']) && is_array($params['exclude_roles']) ? array_map('sanitize_text_field', $params['exclude_roles']) : array(),
				'ignore_ips' => isset($params['ignore_ips']) ? sanitize_textarea_field($params['ignore_ips']) : '',
				'data_retention_days' => isset($params['data_retention_days']) ? (int) $params['data_retention_days'] : 30
			);
			update_option('vctm_settings', $settings);
			return rest_ensure_response(array('success' => true, 'settings' => $settings));
		}

		public function get_top_pages(WP_REST_Request $request)
		{
			global $wpdb;
			$table_name = $wpdb->prefix . 'vctm_visits';

			$days = (int) $request->get_param('days');
			$where = "1=1";
			$query_params = array();

			if ($days > 0) {
				$cutoff = gmdate('Y-m-d H:i:s', strtotime("-$days days", current_time('timestamp')));
				$where .= " AND visit_time >= %s";
				$query_params[] = $cutoff;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT current_url as url, COUNT(*) as visits FROM {$table_name} WHERE $where GROUP BY current_url ORDER BY visits DESC LIMIT 10", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					...$query_params
				),
				ARRAY_A
			);

			foreach ($results as &$r)
				$r['visits'] = (int) $r['visits'];
			return rest_ensure_response($results);
		}

		public function get_top_referrers(WP_REST_Request $request)
		{
			global $wpdb;
			$table_name = $wpdb->prefix . 'vctm_visits';

			$days = (int) $request->get_param('days');
			$where = "referrer != ''";
			$query_params = array();

			if ($days > 0) {
				$cutoff = gmdate('Y-m-d H:i:s', strtotime("-$days days", current_time('timestamp')));
				$where .= " AND visit_time >= %s";
				$query_params[] = $cutoff;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT referrer, COUNT(*) as visits FROM {$table_name} WHERE $where GROUP BY referrer ORDER BY visits DESC LIMIT 10", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					...$query_params
				),
				ARRAY_A
			);

			foreach ($results as &$r)
				$r['visits'] = (int) $r['visits'];
			return rest_ensure_response($results);
		}

		public function get_top_countries(WP_REST_Request $request)
		{
			global $wpdb;
			$table_name = $wpdb->prefix . 'vctm_visits';

			$days = (int) $request->get_param('days');
			$where = "1=1";
			$query_params = array();

			if ($days > 0) {
				$cutoff = gmdate('Y-m-d H:i:s', strtotime("-$days days", current_time('timestamp')));
				$where .= " AND visit_time >= %s";
				$query_params[] = $cutoff;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT country, country_code, COUNT(*) as visits FROM {$table_name} WHERE $where GROUP BY country, country_code ORDER BY visits DESC LIMIT 10", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					...$query_params
				),
				ARRAY_A
			);

			foreach ($results as &$r)
				$r['visits'] = (int) $r['visits'];
			return rest_ensure_response($results);
		}

		public function get_visitor_logs(WP_REST_Request $request)
		{
			global $wpdb;
			$table_name = $wpdb->prefix . 'vctm_visits';

			$days = (int) $request->get_param('days');
			$where = "1=1";
			$query_params = array();

			if ($days > 0) {
				$cutoff = gmdate('Y-m-d H:i:s', strtotime("-$days days", current_time('timestamp')));
				$where .= " AND visit_time >= %s";
				$query_params[] = $cutoff;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, ip_address, current_url, referrer, browser, device_type, os, country, country_code, visit_time, is_unique FROM {$table_name} WHERE $where ORDER BY id DESC LIMIT 50", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					...$query_params
				),
				ARRAY_A
			);

			foreach ($results as &$r) {
				$r['id'] = (int) $r['id'];
				$r['is_unique'] = (int) $r['is_unique'];
			}

			return rest_ensure_response($results);
		}
	}

