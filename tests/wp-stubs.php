<?php
/**
 * Minimal WordPress / WooCommerce stubs for the WCDP unit test suite.
 *
 * The tests run without a WordPress installation or database. These stubs
 * provide just enough of the WordPress and WooCommerce APIs for the plugin's
 * pure and near-pure code paths to be exercised. Every stub is guarded with
 * function_exists()/class_exists() so this file can be loaded alongside a real
 * WordPress bootstrap if one is ever present.
 *
 * @package WC_Donation_Platform\Tests
 */

if (!defined('ABSPATH')) {
	define('ABSPATH', dirname(__DIR__) . '/');
}

if (!defined('MINUTE_IN_SECONDS')) {
	define('MINUTE_IN_SECONDS', 60);
	define('HOUR_IN_SECONDS', 3600);
	define('DAY_IN_SECONDS', 86400);
	define('WEEK_IN_SECONDS', 604800);
	define('MONTH_IN_SECONDS', 2592000);
	define('YEAR_IN_SECONDS', 31536000);
}

if (!defined('OBJECT')) {
	define('OBJECT', 'OBJECT');
}

/**
 * Reset every test-scoped global back to a clean state.
 */
function wcdp_test_reset(): void {
	$GLOBALS['wcdp_test_options']         = array();
	$GLOBALS['wcdp_test_post_meta']       = array();
	$GLOBALS['wcdp_test_filters']         = array();
	$GLOBALS['wcdp_test_actions']         = array();
	$GLOBALS['wcdp_test_transients']      = array();
	$GLOBALS['wcdp_test_products']        = array();
	$GLOBALS['wcdp_test_posts']           = array();
	$GLOBALS['wcdp_test_theme_templates'] = array();
	$GLOBALS['wcdp_test_price_decimals']  = 2;
	$GLOBALS['wcdp_test_is_admin']        = false;
	$GLOBALS['wcdp_test_doing_ajax']      = false;
	$GLOBALS['wcdp_test_human_diff']      = '3 weeks';
	$GLOBALS['wcdp_test_current_user_can'] = true;
	$GLOBALS['wcdp_test_nonce_valid'] = true;
	$GLOBALS['wcdp_test_is_product']      = false;
	$GLOBALS['wcdp_test_is_singular']     = false;
	$GLOBALS['wcdp_test_queried_object_id'] = 0;
	$GLOBALS['wcdp_test_is_checkout']     = false;
	$GLOBALS['wcdp_test_has_block']       = false;
	$GLOBALS['wcdp_test_has_shortcode']   = false;
	$GLOBALS['wcdp_test_rand']            = 0;
	$GLOBALS['wcdp_test_unique_id']       = 0;
	$GLOBALS['post']                      = null;

	$_GET    = array();
	$_POST   = array();
	$_REQUEST = array();
	$_COOKIE = array();

	$GLOBALS['wcdp_test_wc'] = new WCDP_Test_WC();

	if (class_exists('WCDP_Settings_Navigation', false)) {
		WCDP_Settings_Navigation::reset();
	}

	if (class_exists('WCDP_Hooks', false)) {
		WCDP_Hooks::$using_wcdp_review_order = false;
	}

	if (class_exists('WC_Admin_Notices', false)) {
		WC_Admin_Notices::$notices = array();
	}
}

/**
 * Convenience setter for stored options.
 *
 * @param string $key   Option name.
 * @param mixed  $value Option value.
 */
function wcdp_test_set_option(string $key, $value): void {
	$GLOBALS['wcdp_test_options'][$key] = $value;
}

/**
 * Convenience setter for post meta.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key.
 * @param mixed  $value   Meta value.
 */
function wcdp_test_set_post_meta(int $post_id, string $key, $value): void {
	$GLOBALS['wcdp_test_post_meta'][$post_id][$key] = $value;
}

/**
 * Replace the WooCommerce cart contents used by the WC() stub.
 *
 * @param array $items Cart items.
 */
function wcdp_test_set_cart(array $items): void {
	$GLOBALS['wcdp_test_wc']->cart->contents = $items;
}

/**
 * Build a fake WooCommerce product.
 *
 * @param array $props Product properties.
 * @return WC_Product
 */
function wcdp_test_make_product(array $props = array()): WC_Product {
	$product = new WC_Product();
	foreach ($props as $key => $value) {
		$product->$key = $value;
	}
	return $product;
}

/* -------------------------------------------------------------------------
 * Hooks
 * ---------------------------------------------------------------------- */

if (!function_exists('add_filter')) {
	function add_filter($tag, $callback, $priority = 10, $accepted_args = 1) {
		$GLOBALS['wcdp_test_filters'][$tag][] = array(
			'callback'      => $callback,
			'priority'      => (int) $priority,
			'accepted_args' => (int) $accepted_args,
		);
		return true;
	}
}

if (!function_exists('add_action')) {
	function add_action($tag, $callback, $priority = 10, $accepted_args = 1) {
		return add_filter($tag, $callback, $priority, $accepted_args);
	}
}

if (!function_exists('remove_filter')) {
	function remove_filter($tag, $callback, $priority = 10) {
		if (empty($GLOBALS['wcdp_test_filters'][$tag])) {
			return false;
		}
		foreach ($GLOBALS['wcdp_test_filters'][$tag] as $index => $entry) {
			if ($entry['callback'] === $callback && (int) $priority === $entry['priority']) {
				unset($GLOBALS['wcdp_test_filters'][$tag][$index]);
				return true;
			}
		}
		return false;
	}
}

if (!function_exists('remove_action')) {
	function remove_action($tag, $callback, $priority = 10) {
		return remove_filter($tag, $callback, $priority);
	}
}

if (!function_exists('has_filter')) {
	function has_filter($tag, $callback = false) {
		if (empty($GLOBALS['wcdp_test_filters'][$tag])) {
			return false;
		}
		foreach ($GLOBALS['wcdp_test_filters'][$tag] as $entry) {
			if (false === $callback || $entry['callback'] === $callback) {
				return $entry['priority'];
			}
		}
		return false;
	}
}

if (!function_exists('has_action')) {
	function has_action($tag, $callback = false) {
		return has_filter($tag, $callback);
	}
}

if (!function_exists('apply_filters')) {
	function apply_filters($tag, $value, ...$args) {
		if (empty($GLOBALS['wcdp_test_filters'][$tag])) {
			return $value;
		}
		$entries = $GLOBALS['wcdp_test_filters'][$tag];
		usort($entries, function ($a, $b) {
			return $a['priority'] <=> $b['priority'];
		});
		foreach ($entries as $entry) {
			$passed = array_slice(array_merge(array($value), $args), 0, max(1, $entry['accepted_args']));
			$value  = call_user_func_array($entry['callback'], $passed);
		}
		return $value;
	}
}

if (!function_exists('do_action')) {
	function do_action($tag, ...$args) {
		if (empty($GLOBALS['wcdp_test_filters'][$tag])) {
			return;
		}
		$entries = $GLOBALS['wcdp_test_filters'][$tag];
		usort($entries, function ($a, $b) {
			return $a['priority'] <=> $b['priority'];
		});
		foreach ($entries as $entry) {
			$passed = array_slice($args, 0, max(1, $entry['accepted_args']));
			call_user_func_array($entry['callback'], $passed);
		}
	}
}

if (!function_exists('did_action')) {
	function did_action($tag) {
		return 0;
	}
}

/* -------------------------------------------------------------------------
 * Options and metadata
 * ---------------------------------------------------------------------- */

if (!function_exists('get_option')) {
	function get_option($option, $default = false) {
		return array_key_exists($option, $GLOBALS['wcdp_test_options'])
			? $GLOBALS['wcdp_test_options'][$option]
			: $default;
	}
}

if (!function_exists('update_option')) {
	function update_option($option, $value, $autoload = null) {
		$GLOBALS['wcdp_test_options'][$option] = $value;
		return true;
	}
}

if (!function_exists('add_option')) {
	function add_option($option, $value = '', $deprecated = '', $autoload = 'yes') {
		if (!array_key_exists($option, $GLOBALS['wcdp_test_options'])) {
			$GLOBALS['wcdp_test_options'][$option] = $value;
			return true;
		}
		return false;
	}
}

if (!function_exists('delete_option')) {
	function delete_option($option) {
		unset($GLOBALS['wcdp_test_options'][$option]);
		return true;
	}
}

if (!function_exists('get_post_meta')) {
	function get_post_meta($post_id, $key = '', $single = false) {
		$post_id = (int) $post_id;
		$meta    = $GLOBALS['wcdp_test_post_meta'][$post_id] ?? array();
		if ('' === $key) {
			return $meta;
		}
		if (!array_key_exists($key, $meta)) {
			return $single ? '' : array();
		}
		return $single ? $meta[$key] : array($meta[$key]);
	}
}

if (!function_exists('update_post_meta')) {
	function update_post_meta($post_id, $key, $value) {
		$GLOBALS['wcdp_test_post_meta'][(int) $post_id][$key] = $value;
		return true;
	}
}

if (!function_exists('add_post_meta')) {
	function add_post_meta($post_id, $key, $value, $unique = false) {
		return update_post_meta($post_id, $key, $value);
	}
}

if (!function_exists('delete_post_meta')) {
	function delete_post_meta($post_id, $key, $value = '') {
		unset($GLOBALS['wcdp_test_post_meta'][(int) $post_id][$key]);
		return true;
	}
}

if (!function_exists('get_transient')) {
	function get_transient($key) {
		return $GLOBALS['wcdp_test_transients'][$key] ?? false;
	}
}

if (!function_exists('set_transient')) {
	function set_transient($key, $value, $expiration = 0) {
		$GLOBALS['wcdp_test_transients'][$key] = $value;
		return true;
	}
}

if (!function_exists('delete_transient')) {
	function delete_transient($key) {
		unset($GLOBALS['wcdp_test_transients'][$key]);
		return true;
	}
}

/* -------------------------------------------------------------------------
 * Escaping, sanitizing and formatting
 * ---------------------------------------------------------------------- */

if (!function_exists('wp_unslash')) {
	function wp_unslash($value) {
		if (is_array($value)) {
			return array_map('wp_unslash', $value);
		}
		return is_string($value) ? stripslashes($value) : $value;
	}
}

if (!function_exists('sanitize_key')) {
	function sanitize_key($key) {
		return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key));
	}
}

if (!function_exists('sanitize_text_field')) {
	function sanitize_text_field($str) {
		$str = strip_tags((string) $str);
		return trim(preg_replace('/[\r\n\t ]+/', ' ', $str));
	}
}

if (!function_exists('sanitize_textarea_field')) {
	function sanitize_textarea_field($str) {
		return trim(strip_tags((string) $str));
	}
}

if (!function_exists('sanitize_hex_color')) {
	function sanitize_hex_color($color) {
		$color = (string) $color;
		return preg_match('/^#([A-Fa-f0-9]{3}){1,2}$/', $color) ? $color : null;
	}
}

if (!function_exists('sanitize_html_class')) {
	function sanitize_html_class($class, $fallback = '') {
		$class = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $class);
		return '' === $class ? $fallback : $class;
	}
}

if (!function_exists('sanitize_email')) {
	function sanitize_email($email) {
		return (string) filter_var((string) $email, FILTER_SANITIZE_EMAIL);
	}
}

if (!function_exists('is_email')) {
	function is_email($email) {
		return (bool) filter_var((string) $email, FILTER_VALIDATE_EMAIL);
	}
}

if (!function_exists('esc_html')) {
	function esc_html($text) {
		return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
	}
}

if (!function_exists('esc_attr')) {
	function esc_attr($text) {
		return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
	}
}

if (!function_exists('checked')) {
	function checked($checked, $current = true, $display = true) {
		$result = ((string) $checked === (string) $current) ? " checked='checked'" : '';
		if ($display) {
			echo $result;
		}
		return $result;
	}
}

if (!function_exists('esc_url')) {
	function esc_url($url) {
		return (string) $url;
	}
}

if (!function_exists('esc_url_raw')) {
	function esc_url_raw($url) {
		return (string) $url;
	}
}

if (!function_exists('esc_js')) {
	function esc_js($text) {
		return addslashes((string) $text);
	}
}

if (!function_exists('wp_kses')) {
	function wp_kses($string, $allowed_html = array(), $allowed_protocols = array()) {
		return strip_tags((string) $string, '<a><br><em><i><li><ol><p><strong><b><ul>');
	}
}

if (!function_exists('wp_kses_post')) {
	function wp_kses_post($data) {
		return strip_tags((string) $data, '<a><br><em><i><li><ol><p><strong><b><ul><blockquote><h1><h2><h3>');
	}
}

if (!function_exists('wp_strip_all_tags')) {
	function wp_strip_all_tags($string) {
		return strip_tags((string) $string);
	}
}

if (!function_exists('__')) {
	function __($text, $domain = 'default') {
		return $text;
	}
}

if (!function_exists('_e')) {
	function _e($text, $domain = 'default') {
		echo $text;
	}
}

if (!function_exists('esc_html__')) {
	function esc_html__($text, $domain = 'default') {
		return $text;
	}
}

if (!function_exists('esc_attr__')) {
	function esc_attr__($text, $domain = 'default') {
		return $text;
	}
}

if (!function_exists('esc_html_e')) {
	function esc_html_e($text, $domain = 'default') {
		echo $text;
	}
}

if (!function_exists('esc_attr_e')) {
	function esc_attr_e($text, $domain = 'default') {
		echo $text;
	}
}

if (!function_exists('_x')) {
	function _x($text, $context, $domain = 'default') {
		return $text;
	}
}

if (!function_exists('wp_json_encode')) {
	function wp_json_encode($data, $options = 0, $depth = 512) {
		return json_encode($data, $options, $depth);
	}
}

if (!function_exists('wp_parse_args')) {
	function wp_parse_args($args, $defaults = array()) {
		if (is_object($args)) {
			$args = get_object_vars($args);
		} elseif (is_string($args)) {
			parse_str($args, $parsed);
			$args = $parsed;
		}
		if (!is_array($args)) {
			$args = array();
		}
		return array_merge($defaults, $args);
	}
}

if (!function_exists('shortcode_atts')) {
	function shortcode_atts($pairs, $atts, $shortcode = '') {
		$atts = is_array($atts) ? $atts : array();
		$out  = array();
		foreach ($pairs as $name => $default) {
			$out[$name] = array_key_exists($name, $atts) ? $atts[$name] : $default;
		}
		return $out;
	}
}

if (!function_exists('absint')) {
	function absint($maybeint) {
		return abs((int) $maybeint);
	}
}

if (!function_exists('wp_generate_password')) {
	function wp_generate_password($length = 12, $special_chars = true, $extra_special_chars = false) {
		$GLOBALS['wcdp_test_rand']++;
		return substr(md5('wcdp-test-' . $GLOBALS['wcdp_test_rand']), 0, (int) $length);
	}
}

if (!function_exists('wp_hash')) {
	function wp_hash($data, $scheme = 'auth') {
		return md5('wcdp-salt|' . $scheme . '|' . $data);
	}
}

if (!function_exists('number_format_i18n')) {
	function number_format_i18n($number, $decimals = 0) {
		return number_format((float) $number, (int) $decimals);
	}
}

if (!function_exists('human_time_diff')) {
	function human_time_diff($from, $to = 0) {
		return $GLOBALS['wcdp_test_human_diff'];
	}
}

if (!function_exists('wp_rand')) {
	function wp_rand($min = 0, $max = 0) {
		return mt_rand((int) $min, (int) $max);
	}
}

if (!function_exists('wp_unique_id')) {
	function wp_unique_id($prefix = '') {
		$GLOBALS['wcdp_test_unique_id']++;
		return $prefix . $GLOBALS['wcdp_test_unique_id'];
	}
}

if (!function_exists('wc_price')) {
	function wc_price($price, $args = array()) {
		$currency = is_array($args) && isset($args['currency']) ? $args['currency'] : 'USD';
		$decimals = is_array($args) && isset($args['decimals']) ? (int) $args['decimals'] : 2;
		return '<span class="woocommerce-Price-amount amount">' . number_format((float) $price, $decimals) . '&nbsp;' . esc_html($currency) . '</span>';
	}
}

/* -------------------------------------------------------------------------
 * Environment / request helpers
 * ---------------------------------------------------------------------- */

if (!function_exists('is_admin')) {
	function is_admin() {
		return (bool) $GLOBALS['wcdp_test_is_admin'];
	}
}

if (!function_exists('wp_doing_ajax')) {
	function wp_doing_ajax() {
		return (bool) $GLOBALS['wcdp_test_doing_ajax'];
	}
}

if (!function_exists('is_user_logged_in')) {
	function is_user_logged_in() {
		return false;
	}
}

if (!function_exists('current_user_can')) {
	function current_user_can($capability, ...$args) {
		return (bool) $GLOBALS['wcdp_test_current_user_can'];
	}
}

if (!function_exists('is_multisite')) {
	function is_multisite() {
		return false;
	}
}

if (!function_exists('is_product')) {
	function is_product() {
		return (bool) $GLOBALS['wcdp_test_is_product'];
	}
}

if (!function_exists('is_singular')) {
	function is_singular($post_types = '') {
		return (bool) $GLOBALS['wcdp_test_is_singular'];
	}
}

if (!function_exists('get_queried_object_id')) {
	function get_queried_object_id() {
		return (int) $GLOBALS['wcdp_test_queried_object_id'];
	}
}

if (!function_exists('is_checkout')) {
	function is_checkout() {
		return (bool) $GLOBALS['wcdp_test_is_checkout'];
	}
}

if (!function_exists('has_block')) {
	function has_block($block_name, $post = null) {
		return (bool) $GLOBALS['wcdp_test_has_block'];
	}
}

if (!function_exists('has_shortcode')) {
	function has_shortcode($content, $tag) {
		return (bool) $GLOBALS['wcdp_test_has_shortcode'];
	}
}

if (!function_exists('is_wp_error')) {
	function is_wp_error($thing) {
		return false;
	}
}

if (!function_exists('check_ajax_referer')) {
	function check_ajax_referer($action, $query_arg = false, $stop = true) {
		return $GLOBALS['wcdp_test_nonce_valid'] ? 1 : false;
	}
}

if (!function_exists('wp_verify_nonce')) {
	function wp_verify_nonce($nonce, $action = -1) {
		return $GLOBALS['wcdp_test_nonce_valid'] ? 1 : false;
	}
}

if (!function_exists('wp_create_nonce')) {
	function wp_create_nonce($action = -1) {
		return 'test-nonce';
	}
}

/* -------------------------------------------------------------------------
 * URLs and theme helpers
 * ---------------------------------------------------------------------- */

if (!function_exists('home_url')) {
	function home_url($path = '') {
		return 'https://example.test' . ($path ? '/' . ltrim($path, '/') : '');
	}
}

if (!function_exists('site_url')) {
	function site_url($path = '') {
		return home_url($path);
	}
}

if (!function_exists('admin_url')) {
	function admin_url($path = '') {
		return 'https://example.test/wp-admin/' . ltrim($path, '/');
	}
}

if (!function_exists('get_permalink')) {
	function get_permalink($post = 0) {
		$id = is_object($post) ? ($post->ID ?? 0) : (int) $post;
		return 'https://example.test/?p=' . $id;
	}
}

if (!function_exists('add_query_arg')) {
	function add_query_arg(...$args) {
		$count = count($args);
		if ($count < 2) {
			return '';
		}
		if (is_array($args[0]) && 2 === $count) {
			$params = $args[0];
			$url    = (string) $args[1];
		} elseif (2 === $count) {
			$url    = (string) $args[1];
			$params = array((string) $args[0] => null);
		} else {
			$url    = (string) $args[2];
			$params = array((string) $args[0] => $args[1]);
		}

		$parts = parse_url($url);
		$base  = $parts['scheme'] . '://' . $parts['host'] . ($parts['path'] ?? '');
		$query = array();
		if (!empty($parts['query'])) {
			parse_str($parts['query'], $query);
		}
		foreach ($params as $key => $value) {
			if (null === $value) {
				unset($query[$key]);
			} else {
				$query[$key] = $value;
			}
		}
		$query_string = http_build_query($query);
		return $base . ($query_string ? '?' . $query_string : '');
	}
}

if (!function_exists('remove_query_arg')) {
	function remove_query_arg($key, $url = '') {
		$parts = parse_url((string) $url);
		$query = array();
		if (!empty($parts['query'])) {
			parse_str($parts['query'], $query);
		}
		foreach ((array) $key as $item) {
			unset($query[$item]);
		}
		$base = $parts['scheme'] . '://' . $parts['host'] . ($parts['path'] ?? '');
		$qs   = http_build_query($query);
		return $base . ($qs ? '?' . $qs : '');
	}
}

if (!function_exists('get_template_directory')) {
	function get_template_directory() {
		return $GLOBALS['wcdp_test_template_dir'] ?? '/tmp/theme';
	}
}

if (!function_exists('get_stylesheet_directory')) {
	function get_stylesheet_directory() {
		return $GLOBALS['wcdp_test_template_dir'] ?? '/tmp/theme';
	}
}

if (!function_exists('locate_template')) {
	function locate_template($template_names, $load = false, $require_once = true) {
		foreach ((array) $template_names as $name) {
			if (isset($GLOBALS['wcdp_test_theme_templates'][$name])) {
				return $GLOBALS['wcdp_test_theme_templates'][$name];
			}
		}
		return '';
	}
}

if (!function_exists('get_bloginfo')) {
	function get_bloginfo($show = '') {
		return '6.4';
	}
}

if (!function_exists('current_time')) {
	function current_time($type, $gmt = 0) {
		return 'timestamp' === $type || 'U' === $type ? time() : date('Y-m-d H:i:s');
	}
}

if (!function_exists('wp_timezone')) {
	function wp_timezone() {
		return new DateTimeZone('UTC');
	}
}

if (!function_exists('wp_date')) {
	function wp_date($format, $timestamp = null, $timezone = null) {
		return date($format, $timestamp ?? time());
	}
}

if (!function_exists('get_post_types')) {
	function get_post_types($args = array(), $output = 'names', $operator = 'and') {
		return array();
	}
}

if (!function_exists('get_posts')) {
	function get_posts($args = array()) {
		return $GLOBALS['wcdp_test_posts'];
	}
}

if (!function_exists('get_page_by_path')) {
	function get_page_by_path($page_path, $output = OBJECT, $post_type = 'page') {
		return null;
	}
}

if (!function_exists('get_post_status_object')) {
	function get_post_status_object($post_status) {
		return null;
	}
}

/* -------------------------------------------------------------------------
 * Asset / script registration (no-ops)
 * ---------------------------------------------------------------------- */

if (!function_exists('wp_enqueue_style')) {
	function wp_enqueue_style(...$args) {}
}
if (!function_exists('wp_enqueue_script')) {
	function wp_enqueue_script(...$args) {}
}
if (!function_exists('wp_register_style')) {
	function wp_register_style(...$args) {}
}
if (!function_exists('wp_register_script')) {
	function wp_register_script(...$args) {}
}
if (!function_exists('wp_set_script_translations')) {
	function wp_set_script_translations(...$args) {}
}
if (!function_exists('add_shortcode')) {
	function add_shortcode(...$args) {}
}
if (!function_exists('register_block_type_from_metadata')) {
	function register_block_type_from_metadata(...$args) {}
}
if (!function_exists('wc_get_template')) {
	function wc_get_template(...$args) {}
}
if (!function_exists('wp_send_json')) {
	function wp_send_json(...$args) {}
}
if (!function_exists('wp_send_json_error')) {
	function wp_send_json_error(...$args) {}
}
if (!function_exists('wp_send_json_success')) {
	function wp_send_json_success(...$args) {}
}
if (!function_exists('plugin_dir_url')) {
	function plugin_dir_url($file) {
		return 'https://example.test/wp-content/plugins/wc-donation-platform/';
	}
}
if (!function_exists('plugin_basename')) {
	function plugin_basename($file) {
		return basename($file);
	}
}
if (!function_exists('wc_setcookie')) {
	function wc_setcookie(...$args) {}
}

/* -------------------------------------------------------------------------
 * WooCommerce helpers and minimal object stubs
 * ---------------------------------------------------------------------- */

if (!function_exists('wc_get_price_decimals')) {
	function wc_get_price_decimals() {
		return (int) $GLOBALS['wcdp_test_price_decimals'];
	}
}

if (!function_exists('wc_get_price_decimal_separator')) {
	function wc_get_price_decimal_separator() {
		return '.';
	}
}

if (!function_exists('wc_get_price_thousand_separator')) {
	function wc_get_price_thousand_separator() {
		return ',';
	}
}

if (!function_exists('woocommerce_price_format')) {
	function woocommerce_price_format() {
		return '%1$s%2$s';
	}
}

if (!function_exists('get_woocommerce_currency')) {
	function get_woocommerce_currency() {
		return get_option('woocommerce_currency', 'USD');
	}
}

if (!function_exists('get_woocommerce_currencies')) {
	function get_woocommerce_currencies() {
		return array('USD' => 'US Dollar', 'EUR' => 'Euro', 'GBP' => 'Pound sterling');
	}
}

if (!function_exists('get_woocommerce_currency_symbol')) {
	function get_woocommerce_currency_symbol($currency = '') {
		return $currency ? $currency : 'USD';
	}
}

if (!function_exists('wc_get_product')) {
	function wc_get_product($product_id = 0) {
		return $GLOBALS['wcdp_test_products'][(int) $product_id] ?? false;
	}
}

if (!function_exists('wc_get_account_endpoint_url')) {
	function wc_get_account_endpoint_url($endpoint) {
		return 'https://example.test/my-account/' . $endpoint . '/';
	}
}

if (!function_exists('wc_clean')) {
	function wc_clean($value) {
		return is_array($value) ? array_map('wc_clean', $value) : sanitize_text_field($value);
	}
}

if (!function_exists('WC')) {
	function WC() {
		return $GLOBALS['wcdp_test_wc'];
	}
}

if (!class_exists('WC_Product')) {
	class WC_Product {
		public $id = 0;
		public $price = '';
		public $type = 'simple';
		public $children = array();
		public $variation_min_price = '';
		public $purchasable = true;
		public $in_stock = true;
		public $parent_id = 0;

		public function get_price() {
			return $this->price;
		}
		public function is_type($type) {
			return $this->type === $type;
		}
		public function get_variation_price($min_or_max = 'min', $include_taxes = true) {
			return $this->variation_min_price;
		}
		public function get_children($view = '') {
			return $this->children;
		}
		public function get_id() {
			return (int) $this->id;
		}
		public function get_parent_id() {
			return (int) $this->parent_id;
		}
		public function is_purchasable() {
			return (bool) $this->purchasable;
		}
		public function is_in_stock() {
			return (bool) $this->in_stock;
		}
		public function get_variation_default_attribute($attribute) {
			return '';
		}
	}
}

if (!class_exists('WC_Order')) {
	class WC_Order {
		public $items = array();
		public function get_items() {
			return $this->items;
		}
	}
}

if (!class_exists('WC_Order_Item_Product')) {
	class WC_Order_Item_Product {
		private $product_id;
		private $variation_id;
		public function __construct($product_id = 0, $variation_id = 0) {
			$this->product_id   = (int) $product_id;
			$this->variation_id = (int) $variation_id;
		}
		public function get_product_id() {
			return $this->product_id;
		}
		public function get_variation_id() {
			return $this->variation_id;
		}
	}
}

if (!class_exists('WC_Cart')) {
	class WC_Cart {
		public $total = 0;
		public $fees  = array();

		public function get_cart_contents_total() {
			return $this->total;
		}

		public function add_fee($name, $amount, $taxable = true) {
			$this->fees[] = array(
				'name'    => $name,
				'amount'  => $amount,
				'taxable' => $taxable,
			);
		}
	}
}

if (!class_exists('WCDP_Test_Countries')) {
	class WCDP_Test_Countries {
		public $countries = array(
			'US' => 'United States',
			'DE' => 'Germany',
			'GB' => 'United Kingdom',
			'FR' => 'France',
		);
	}
}

if (!class_exists('WC_Admin_Notices')) {
	class WC_Admin_Notices {
		public static $notices = array();

		public static function add_custom_notice($key, $html) {
			self::$notices[$key] = $html;
			return true;
		}
	}
}

if (!class_exists('WCDP_Test_Cart')) {
	class WCDP_Test_Cart {
		public $contents = array();
		public function get_cart_contents() {
			return $this->contents;
		}
		public function is_empty() {
			return empty($this->contents);
		}
		public function remove_cart_item($key) {}
		public function empty_cart() {
			$this->contents = array();
		}
		public function add_to_cart(...$args) {
			return true;
		}
	}
}

	if (!class_exists('WCDP_Test_WC')) {
	class WCDP_Test_WC {
		public $cart;
		public $checkout = null;
		public $customer = null;
		public $session = null;
		public $countries;
		public function __construct() {
			$this->cart      = new WCDP_Test_Cart();
			$this->countries = new WCDP_Test_Countries();
		}
		public function checkout() {
			return $this->checkout;
		}
	}
}

// Initialise the global state once the stubs are defined.
wcdp_test_reset();
