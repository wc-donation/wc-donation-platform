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

if (!defined('ARRAY_A')) {
	define('ARRAY_A', 'ARRAY_A');
}

if (!defined('WP_MEMORY_LIMIT')) {
	define('WP_MEMORY_LIMIT', '256M');
}

if (!defined('WP_PLUGIN_DIR')) {
	define('WP_PLUGIN_DIR', '/tmp/wp-content/plugins');
}

/**
 * Thrown when plugin code terminates a request with wp_die()/wp_send_json().
 */
class WCDP_Test_Terminated_Request extends \RuntimeException
{
	public $payload;

	public function __construct($payload = null)
	{
		$this->payload = $payload;
		parent::__construct('Request terminated by WordPress');
	}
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
	$GLOBALS['wcdp_test_is_cart']         = false;
	$GLOBALS['wcdp_test_orders']          = array();
	$GLOBALS['wcdp_test_has_block']       = false;
	$GLOBALS['wcdp_test_has_shortcode']   = false;
	$GLOBALS['wcdp_test_rand']            = 0;
	$GLOBALS['wcdp_test_unique_id']       = 0;
	$GLOBALS['wcdp_test_doing_it_wrong']  = array();
	$GLOBALS['wcdp_test_deprecations']    = array();
	$GLOBALS['wcdp_test_json_responses']  = array();
	$GLOBALS['wcdp_test_remote_posts']    = array();
	$GLOBALS['wcdp_test_privacy_policy']  = array();
	$GLOBALS['wcdp_test_admin_fields']    = null;
	$GLOBALS['wcdp_test_updated_options'] = null;
	$GLOBALS['wcdp_test_user_meta']       = array();
	$GLOBALS['wcdp_test_current_user']    = null;
	$GLOBALS['wcdp_test_registered_activation_hooks'] = array();
	$GLOBALS['shortcode_tags']            = array();
	$GLOBALS['post']                      = null;

	$_GET    = array();
	$_POST   = array();
	$_REQUEST = array();
	$_COOKIE = array();

	$GLOBALS['wcdp_test_wc']  = new WCDP_Test_WC();
	$GLOBALS['wpdb']          = new WCDP_Test_WPDB();

	if (class_exists('WCDP_Settings_Navigation', false)) {
		WCDP_Settings_Navigation::reset();
	}

	if (class_exists('WCDP_Hooks', false)) {
		WCDP_Hooks::$using_wcdp_review_order = false;
	}

	if (class_exists('WC_Admin_Notices', false)) {
		WC_Admin_Notices::$notices = array();
	}

	if (class_exists('WCDP_Test_Shortcode_Helpers', false)) {
		WCDP_Test_Shortcode_Helpers::reset();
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

/*
 * WordPress "doing it wrong" and deprecation helpers. The plugin should never
 * call these itself and core only calls them when a plugin misuses an API, so
 * the test suite records them and WCDP_TestCase fails the test afterwards.
 */

if (!function_exists('_doing_it_wrong')) {
	function _doing_it_wrong($function_name, $message, $version) {
		$GLOBALS['wcdp_test_doing_it_wrong'][] = array(
			'function' => (string) $function_name,
			'message'  => (string) $message,
			'version'  => (string) $version,
		);
	}
}

if (!function_exists('doing_it_wrong')) {
	function doing_it_wrong($function_name, $message, $version) {
		_doing_it_wrong($function_name, $message, $version);
	}
}

if (!function_exists('wp_trigger_error')) {
	function wp_trigger_error($function_name, $message, $error_level = E_USER_NOTICE) {
		_doing_it_wrong($function_name, $message, '');
	}
}

if (!function_exists('_deprecated_function')) {
	function _deprecated_function($function_name, $version, $replacement = '') {
		$GLOBALS['wcdp_test_deprecations'][] = array(
			'type'      => 'function',
			'name'      => (string) $function_name,
			'version'   => (string) $version,
			'replacement' => (string) $replacement,
		);
	}
}

if (!function_exists('_deprecated_argument')) {
	function _deprecated_argument($function_name, $version, $message = '') {
		$GLOBALS['wcdp_test_deprecations'][] = array(
			'type'    => 'argument',
			'name'    => (string) $function_name,
			'version' => (string) $version,
			'message' => (string) $message,
		);
	}
}

if (!function_exists('_deprecated_hook')) {
	function _deprecated_hook($hook, $version, $replacement = '', $message = '') {
		$GLOBALS['wcdp_test_deprecations'][] = array(
			'type'    => 'hook',
			'name'    => (string) $hook,
			'version' => (string) $version,
			'message' => (string) $message,
		);
	}
}

if (!function_exists('_deprecated_file')) {
	function _deprecated_file($file, $version, $replacement = '', $message = '') {
		$GLOBALS['wcdp_test_deprecations'][] = array(
			'type'    => 'file',
			'name'    => (string) $file,
			'version' => (string) $version,
			'message' => (string) $message,
		);
	}
}

if (!function_exists('_deprecated_constructor')) {
	function _deprecated_constructor($class_name, $version, $parent_class = '') {
		$GLOBALS['wcdp_test_deprecations'][] = array(
			'type'    => 'constructor',
			'name'    => (string) $class_name,
			'version' => (string) $version,
			'message' => (string) $parent_class,
		);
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

if (!function_exists('get_site_option')) {
	function get_site_option($option, $default = false) {
		return get_option($option, $default);
	}
}

if (!function_exists('get_current_user_id')) {
	function get_current_user_id() {
		return 1;
	}
}

if (!function_exists('get_user_meta')) {
	function get_user_meta($user_id, $key = '', $single = false) {
		$meta = $GLOBALS['wcdp_test_user_meta'][(int) $user_id] ?? array();
		if ('' === $key) {
			return $meta;
		}
		if (!array_key_exists($key, $meta)) {
			return $single ? '' : array();
		}
		return $single ? $meta[$key] : array($meta[$key]);
	}
}

if (!function_exists('update_user_meta')) {
	function update_user_meta($user_id, $key, $value) {
		$GLOBALS['wcdp_test_user_meta'][(int) $user_id][$key] = $value;
		return true;
	}
}

if (!function_exists('wp_get_current_user')) {
	function wp_get_current_user() {
		return $GLOBALS['wcdp_test_current_user'];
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

if (!function_exists('sanitize_title')) {
	function sanitize_title($title, $fallback_title = '', $context = 'save') {
		$title = strtolower(trim(strip_tags((string) $title)));
		$title = preg_replace('/[^a-z0-9]+/', '-', $title);
		$title = trim((string) $title, '-');
		return '' === $title ? (string) $fallback_title : $title;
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

if (!function_exists('get_shortcode_regex')) {
	/**
	 * Mirrors WordPress' get_shortcode_regex() so shortcode handling in the
	 * plugin can be exercised without a WordPress installation.
	 */
	function get_shortcode_regex($tagnames = null) {
		global $shortcode_tags;
		if (empty($tagnames)) {
			$tagnames = array_keys($shortcode_tags);
		}
		$tagregexp = implode('|', array_map('preg_quote', $tagnames));
		if ('' === $tagregexp) {
			return '';
		}
		return '\\[' . '(\\[?)' . "($tagregexp)" . '(?![\\w-])'
			. '(' . '[^\\]\\/]*' . '(?:' . '\\/(?!\\])' . '[^\\]\\/]*' . ')*?' . ')'
			. '(?:' . '(\\/)' . '\\]'
			. '|' . '\\]' . '(?:'
			. '(' . '[^\\[]*+' . '(?:' . '\\[(?!\\/\\2\\])' . '[^\\[]*+' . ')*+' . ')'
			. '\\[\\/\\2\\]' . ')?' . ')'
			. '(\\]?)';
	}
}

if (!function_exists('do_shortcode')) {
	/**
	 * Minimal do_shortcode() replacement that executes registered shortcode
	 * callbacks the way WordPress does (without attribute quoting rules).
	 */
	function do_shortcode($content, $ignore_html = false) {
		global $shortcode_tags;
		if (false === strpos($content, '[') || empty($shortcode_tags) || !is_array($shortcode_tags)) {
			return $content;
		}
		preg_match_all('@\[([^<>&/\[\]\x00-\x20=]++)@', $content, $matches);
		$tagnames = array_intersect(array_keys($shortcode_tags), $matches[1]);
		if (empty($tagnames)) {
			return $content;
		}
		$pattern = get_shortcode_regex($tagnames);
		$result = preg_replace_callback('/' . $pattern . '/', static function ($m) {
			return WCDP_Test_Shortcode_Helpers::do_shortcode_tag($m);
		}, $content);
		return null === $result ? $content : $result;
	}
}

if (!function_exists('shortcode_parse_atts')) {
	function shortcode_parse_atts($text) {
		$atts   = array();
		$pattern = '/([\w-]+)\s*=\s*"([^"]*)"(?:\s|$)|([\w-]+)\s*=\s*\'([^\']*)\'(?:\s|$)|([\w-]+)\s*=\s*([^\s\'"]+)(?:\s|$)|"([^"]*)"(?:\s|$)|(\S+)(?:\s|$)/';
		if (preg_match_all($pattern, preg_replace('/[\x{00a0}\x{200b}]+/u', ' ', $text), $match, PREG_SET_ORDER)) {
			foreach ($match as $m) {
				if (!empty($m[1])) {
					$atts[strtolower($m[1])] = stripcslashes($m[2]);
				} elseif (!empty($m[3])) {
					$atts[strtolower($m[3])] = stripcslashes($m[4]);
				} elseif (!empty($m[5])) {
					$atts[strtolower($m[5])] = stripcslashes($m[6]);
				} elseif (isset($m[7]) && $m[7] !== '') {
					$atts[] = stripcslashes($m[7]);
				} elseif (isset($m[8])) {
					$atts[] = stripcslashes($m[8]);
				}
			}
		} else {
			$atts = ltrim($text);
		}
		return $atts;
	}
}

if (!class_exists('WCDP_Test_Shortcode_Helpers')) {
	class WCDP_Test_Shortcode_Helpers
	{
		public static $executed = array();

		public static function do_shortcode_tag($m)
		{
			global $shortcode_tags;
			if ('[' === $m[1] && ']' === $m[6]) {
				return substr($m[0], 1, -1);
			}
			$tag = $m[2];
			if (isset($shortcode_tags[$tag]) && is_callable($shortcode_tags[$tag])) {
				$atts    = shortcode_parse_atts($m[3]);
				$content = isset($m[5]) ? $m[5] : null;
				self::$executed[] = array('tag' => $tag, 'atts' => $atts, 'content' => $content);
				return (string) call_user_func($shortcode_tags[$tag], $atts, $content, $tag);
			}
			return $m[0];
		}

		public static function reset()
		{
			self::$executed = array();
		}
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

if (!function_exists('is_cart')) {
	function is_cart() {
		return (bool) ($GLOBALS['wcdp_test_is_cart'] ?? false);
	}
}

if (!function_exists('get_the_ID')) {
	function get_the_ID() {
		return (int) $GLOBALS['wcdp_test_queried_object_id'];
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
		switch ($show) {
			case 'name':
				return 'WCDP Test Site';
			case 'version':
				return '7.2';
			case 'charset':
				return 'UTF-8';
			default:
				return '';
		}
	}
}

if (!function_exists('get_locale')) {
	function get_locale() {
		return 'en_US';
	}
}

if (!function_exists('get_stylesheet')) {
	function get_stylesheet() {
		return 'twentytwentyfive';
	}
}

if (!function_exists('wp_nonce_url')) {
	function wp_nonce_url($actionurl, $action = -1, $name = '_wpnonce') {
		return add_query_arg($name, wp_create_nonce($action), $actionurl);
	}
}

if (!function_exists('size_format')) {
	function size_format($bytes, $decimals = 0) {
		return number_format((float) $bytes, (int) $decimals) . ' B';
	}
}

if (!function_exists('wp_max_upload_size')) {
	function wp_max_upload_size() {
		return 64 * 1024 * 1024;
	}
}

if (!function_exists('wp_remote_post')) {
	function wp_remote_post($url, $args = array()) {
		$GLOBALS['wcdp_test_remote_posts'][] = array('url' => $url, 'args' => $args);
		return array('response' => array('code' => 200));
	}
}

if (!function_exists('wp_add_privacy_policy_content')) {
	function wp_add_privacy_policy_content($plugin_name, $policy_text) {
		$GLOBALS['wcdp_test_privacy_policy'][] = array(
			'plugin' => $plugin_name,
			'text'   => $policy_text,
		);
	}
}

if (!function_exists('get_plugins')) {
	function get_plugins() {
		return array(
			'woocommerce/woocommerce.php' => array('Version' => '11.4.1'),
			'wc-donation-platform/wc-donation-platform.php' => array('Version' => '1.5.2'),
			'akismet/akismet.php' => array('Version' => '5.0'),
		);
	}
}

if (!function_exists('wp_get_user_contact_methods')) {
	function wp_get_user_contact_methods($user = null) {
		return array();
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
	function wp_send_json($response = null, $status_code = null, $flags = 0) {
		$GLOBALS['wcdp_test_json_responses'][] = array('type' => 'json', 'payload' => $response);
		throw new WCDP_Test_Terminated_Request($response);
	}
}
if (!function_exists('wp_send_json_error')) {
	function wp_send_json_error($value = null, $status_code = null, $flags = 0) {
		$GLOBALS['wcdp_test_json_responses'][] = array('type' => 'error', 'payload' => $value);
		throw new WCDP_Test_Terminated_Request($value);
	}
}
if (!function_exists('wp_send_json_success')) {
	function wp_send_json_success($value = null, $status_code = null, $flags = 0) {
		$GLOBALS['wcdp_test_json_responses'][] = array('type' => 'success', 'payload' => $value);
		throw new WCDP_Test_Terminated_Request($value);
	}
}
if (!function_exists('wp_die')) {
	function wp_die($message = '', $title = '', $args = array()) {
		$GLOBALS['wcdp_test_json_responses'][] = array('type' => 'die', 'payload' => $message);
		throw new WCDP_Test_Terminated_Request($message);
	}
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

if (!function_exists('wc_get_products')) {
	function wc_get_products($args = array()) {
		$products = array_values($GLOBALS['wcdp_test_products']);
		if (isset($args['limit']) && (int) $args['limit'] > 0) {
			$products = array_slice($products, 0, (int) $args['limit']);
		}
		return $products;
	}
}

if (!function_exists('wc_get_order')) {
	function wc_get_order($order_id = 0) {
		return $GLOBALS['wcdp_test_orders'][(int) $order_id] ?? false;
	}
}

if (!function_exists('wc_implode_html_attributes')) {
	function wc_implode_html_attributes($attributes) {
		$parts = array();
		foreach ((array) $attributes as $key => $value) {
			$parts[] = $key . '="' . esc_attr($value) . '"';
		}
		return implode(' ', $parts);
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

if (!function_exists('woocommerce_admin_fields')) {
	function woocommerce_admin_fields($options) {
		$GLOBALS['wcdp_test_admin_fields'] = $options;
	}
}

if (!function_exists('woocommerce_update_options')) {
	function woocommerce_update_options($options) {
		$GLOBALS['wcdp_test_updated_options'] = $options;
	}
}

if (!function_exists('register_activation_hook')) {
	function register_activation_hook($file, $callback) {
		$GLOBALS['wcdp_test_registered_activation_hooks'][] = array('file' => $file, 'callback' => $callback);
	}
}

/*
 * Mirrors the global helper defined in wc-donation-platform.php. The main
 * plugin file cannot be loaded in every unit-test process because it also
 * registers bootstrap hooks, so the helper is provided here.
 */
if (!function_exists('wcdp_clear_cache')) {
	function wcdp_clear_cache() {
		WCDP_General_Settings::clear_cached_data();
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
		public $virtual = false;
		public $permalink = 'https://example.test/?p=0';
		public $add_to_cart_text = 'Add to cart';

		public function get_price() {
			return $this->price;
		}
		public function set_price($price) {
			$this->price = $price;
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
		public function is_virtual() {
			return (bool) $this->virtual;
		}
		public function get_permalink() {
			return $this->permalink;
		}
		public function add_to_cart_text() {
			return $this->add_to_cart_text;
		}
		public function get_variation_default_attribute($attribute) {
			return '';
		}
	}
}

if (!class_exists('WC_Order')) {
	class WC_Order {
		public $items = array();
		public $id = 0;
		public $meta = array();
		public function get_items() {
			return $this->items;
		}
		public function get_id() {
			return (int) $this->id;
		}
		public function get_meta($key = '', $single = true) {
			if ('' === $key) {
				return $this->meta;
			}
			if (!array_key_exists($key, $this->meta)) {
				return $single ? '' : array();
			}
			return $single ? $this->meta[$key] : array($this->meta[$key]);
		}
		public function update_meta_data($key, $value) {
			$this->meta[$key] = $value;
		}
		public function add_meta_data($key, $value, $unique = false) {
			$this->meta[$key] = $value;
		}
	}
}

if (!class_exists('WC_Order_Item_Product')) {
	class WC_Order_Item_Product implements \ArrayAccess {
		private $product_id;
		private $variation_id;
		private $meta = array();
		private $total = '';
		private $subtotal = '';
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
		public function get_meta($key = '', $single = true) {
			if (!array_key_exists($key, $this->meta)) {
				return $single ? '' : array();
			}
			return $single ? $this->meta[$key] : array($this->meta[$key]);
		}
		public function add_meta_data($key, $value, $unique = false) {
			$this->meta[$key] = $value;
		}
		public function get_total() {
			return $this->total;
		}
		public function set_total($total) {
			$this->total = $total;
		}
		public function set_subtotal($subtotal) {
			$this->subtotal = $subtotal;
		}
		public function set_subtotal_tax($tax) {}
		public function set_total_tax($tax) {}
		public function offsetExists($offset): bool {
			return 'product_id' === $offset;
		}
		public function offsetGet($offset): mixed {
			return 'product_id' === $offset ? $this->product_id : null;
		}
		public function offsetSet($offset, $value): void {}
		public function offsetUnset($offset): void {}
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
		public $added = array();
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
			$this->added[] = $args;
			return true;
		}
	}
}

	if (!class_exists('WCDP_Test_Payment_Gateway')) {
	class WCDP_Test_Payment_Gateway {
		public $id;
		public $title;
		public function __construct($id, $title = '') {
			$this->id    = $id;
			$this->title = $title ?: $id;
		}
	}
}

if (!class_exists('WCDP_Test_Payment_Gateways')) {
	class WCDP_Test_Payment_Gateways {
		public $gateways = array();
		public function get_available_payment_gateways() {
			return $this->gateways;
		}
	}
}

if (!class_exists('WCDP_Test_WPDB')) {
	class WCDP_Test_WPDB {
		public $prefix = 'wp_';
		public function db_version() {
			return '11.4.1';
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
		public $payment_gateways;
		public function __construct() {
			$this->cart      = new WCDP_Test_Cart();
			$this->countries = new WCDP_Test_Countries();
			$this->payment_gateways = new WCDP_Test_Payment_Gateways();
			$this->payment_gateways->gateways = array(
				'cod'    => new WCDP_Test_Payment_Gateway('cod', 'Cash on delivery'),
				'stripe' => new WCDP_Test_Payment_Gateway('stripe', 'Stripe'),
			);
		}
		public function checkout() {
			return $this->checkout;
		}
	}
}

// Initialise the global state once the stubs are defined.
wcdp_test_reset();
