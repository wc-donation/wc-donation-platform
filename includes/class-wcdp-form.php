<?php

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Class WCDP_Form
 */
class WCDP_Form
{

	public function __construct()
	{
		// Donation Form Shortcode
		add_shortcode('wcdp_donation_form', 'WCDP_Form::wcdp_donation_form_shortcode');

		// Register & Enqueue CSS & JS files
		add_action('wp_enqueue_scripts', array($this, 'wcdp_register_scripts'), 15);

		// Register Gutenberg Block
		add_action('init', array($this, 'wcdp_block_init'));

		// Handle AJAx requests to put Donation Product in cart
		add_action('wp_ajax_wcdp_ajax_donation_calculation', array($this, 'wcdp_ajax_donation_calculation'));
		add_action('wp_ajax_nopriv_wcdp_ajax_donation_calculation', array($this, 'wcdp_ajax_donation_calculation'));

		// Handle checkout request in style 4
		add_action('wp_loaded', array($this, 'wcdp_checkout_donation_calculation'), 10);
	}

	/**
	 * Return html of Donation Form
	 *
	 * @param string $atts
	 * @return string
	 */
	public static function wcdp_donation_form_shortcode($atts = array()): string
	{
		// Do not allow executing this Shortcode via AJAX
		if (wp_doing_ajax()) {
			if (isset($_REQUEST['action']) && $_REQUEST['action'] === 'elementor_ajax' && current_user_can('edit_posts')) {
				return esc_html__('Your donation form will be displayed here.', 'wc-donation-platform');
			}
			return esc_html__('This shortcode does not support AJAX calls.', 'wc-donation-platform');
		}

		if (!is_array($atts)) {
			$atts = array();
		}

		return self::wcdp_donation_form($atts);
	}

	/**
	 * Render callback for the Donation Form block
	 *
	 * WordPress renders dynamic blocks in do_blocks() on the_content at
	 * priority 9, before do_shortcode() runs at priority 11. Every
	 * shortcode-looking string in the HTML returned by a block render
	 * callback is therefore executed, including shortcodes in
	 * visitor-submitted text echoed back in WooCommerce notices. This
	 * dedicated callback neutralizes shortcodes in the block output before
	 * it is returned to WordPress.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block($attributes = array()): string
	{
		return self::neutralize_shortcodes(self::wcdp_donation_form_shortcode($attributes));
	}

	/**
	 * Neutralize registered shortcodes in a string
	 *
	 * Replaces the square brackets of every registered shortcode pattern in
	 * the given string with their HTML entities (&#91; and &#93;), so that
	 * WordPress prints the text as-is when the string is passed through
	 * do_shortcode() instead of executing the shortcodes.
	 *
	 * @param mixed $html String to neutralize.
	 * @return mixed
	 */
	public static function neutralize_shortcodes($html)
	{
		global $shortcode_tags;

		if (!is_string($html) || '' === $html || false === strpos($html, '[')) {
			return $html;
		}

		if (empty($shortcode_tags) || !is_array($shortcode_tags)) {
			return $html;
		}

		// Find all registered tag names in $html, mirroring do_shortcode().
		preg_match_all('@\[([^<>&/\[\]\x00-\x20=]++)@', $html, $matches);
		$tagnames = array_intersect(array_keys($shortcode_tags), $matches[1]);
		if (empty($tagnames)) {
			return $html;
		}

		$result = preg_replace_callback(
			'/' . get_shortcode_regex($tagnames) . '/',
			static function ($m) {
				return str_replace(array('[', ']'), array('&#91;', '&#93;'), $m[0]);
			},
			$html
		);

		return null === $result ? $html : $result;
	}

	/**
	 * Run a WordPress action and print its output with shortcodes neutralized
	 *
	 * WooCommerce hooks its notices output and the checkout login form to
	 * woocommerce_before_checkout_form. Their output can contain
	 * visitor-submitted text (e.g. the username of a failed login attempt
	 * echoed back in the error notice), so shortcode brackets are neutralized
	 * before the output is printed inside the donation form markup.
	 *
	 * @param string $tag Action name.
	 * @param mixed  ...$args Arguments passed to the action.
	 * @return void
	 */
	public static function do_action_neutralized(string $tag, ...$args): void
	{
		ob_start();
		do_action($tag, ...$args);
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode brackets were neutralized above
		echo self::neutralize_shortcodes(ob_get_clean());
	}

	/**
	 * Return html of Donation Form
	 *
	 * @param $value array form attributes
	 * @param $context string
	 * @return string html of donation form
	 */
	public static function wcdp_donation_form(array $value, string $context = 'shortcode'): string
	{
		$value['id'] = isset($value['id']) ? (int) $value['id'] : 0;
		if ($value['id'] <= 0) {
			return esc_html__('Invalid shortcode attribute:', 'wc-donation-platform') . ' "id"';
		}
		if (!self::is_donable($value['id'])) {
			return '<p class="wcdp-error-message" data-invalidid="' . esc_attr($value['id']) . '">' . esc_html__('Donations are not activated for this project.', 'wc-donation-platform') . '</p>';
		}
		static $no_donation_form_yet = true;

		// Only one donation form per page
		if ((!$no_donation_form_yet || ($context !== 'product-page' && $context !== 'embed' && is_product())) && apply_filters('wcdp_only_one_form_allowed', true)) {
			return '<p class="wcdp-error-message">' . esc_html__('Only one donation form per page allowed', 'wc-donation-platform') . '</p>';
		}
		$no_donation_form_yet = false;
		if (!defined('WCDP_FORM')) {
			define('WCDP_FORM', true);
		}

		return WCDP_FORM::render_donation_form($value, $context);
	}

	static function render_donation_form(array $value, $context = 'shortcode'): string
	{
		$value = shortcode_atts(
			array(
				'id' => 0,
				'style' => 1,
				'theme' => 1,
				'popup' => 0,
				'button' => 1,
				'title' => 0,
				'description' => 0,
				'short_description' => 0,
				'image' => 0,
				'className' => '',
				'label' => __('Donate now!', 'wc-donation-platform'),
				'source' => '',
			),
			$value
		);

		$value['source'] = self::sanitize_source($value['source']);
		// Allow links to carry a tracking source via URL.
		if ('' === $value['source'] && !empty($_GET['wcdp_source'])) {
			$value['source'] = self::sanitize_source(wp_unslash($_GET['wcdp_source']));
		}
		$value['theme'] = absint($value['theme']);
		if (!in_array($value['theme'], array(1, 2), true) || !function_exists('wcdpp_is_active') || !wcdpp_is_active()) {
			$value['theme'] = 1;
		}

		$product_id = (int) $value['id'];
		$checkout = WC()->checkout();

		ob_start();

		// If checkout registration is disabled and user id not logged in, the user cannot donate.
		if (!$checkout->is_registration_enabled() && $checkout->is_registration_required() && !is_user_logged_in()) {
			echo '<ul class="woocommerce-info" role="info"><li>';
			esc_html_e('Please log in to donate.', 'wc-donation-platform');
			echo '</li></ul>';
			wc_get_template('myaccount/form-login.php');
		} else {
			global $product;

			$product = wc_get_product($product_id);
			if (!isset(WC()->cart)) {
				self::form_error_message(__('In the current view, the donation form is not available.', 'wc-donation-platform'));
			} elseif (!$product || !is_a($product, 'WC_Product')) {
				self::form_error_message(__('Invalid project ID: This project is unknown.', 'wc-donation-platform'));
			} elseif (!is_a($product, 'WC_Product_Grouped') && !$product->is_purchasable()) {
				self::form_error_message(__('Currently you can not donate to this project.', 'wc-donation-platform'));
			} elseif (!$product->is_in_stock()) {
				self::form_error_message(__('This project is currently not available.', 'wc-donation-platform'));
			} elseif (!self::check_grouped_product($product)) {
				self::form_error_message(__('This grouped product has no available child products.', 'wc-donation-platform'));
			} else {
				$has_child = is_a($product, 'WC_Product_Variable') && $product->has_child();

				// enqueue woocommerce variation js
				if ($has_child) {
					wp_enqueue_script('wc-add-to-cart-variation');
				}

				self::wcdp_enqueue_scripts($value['style'] !== 4, true);
				wc_get_template(
					'wcdp_form.php',
					array(
						'value' => $value,
						'product' => $product,
						'context' => $context,
						'product_id' => $product_id,
						'has_child' => $has_child,
						'checkout' => $checkout,
					),
					'',
					WCDP_DIR . 'includes/templates/'
				);
			}
		}

		$r = ob_get_contents();
		ob_end_clean();

		if (!$value['popup']) {
			return $r;
		}

		// Case: Popup Donation Form
		add_action(
			'wp_footer',
			function () use ($r) {
				echo $r;
			}
		);
		if (!$value['button']) {
			return '';
		}

		$popup_button_theme_class = $value['theme'] === 2 ? ' wcdp-theme-2-button' : '';

		return '<p>
            <a href="#wcdp-form">
                <button type="button" class="button wcdp-modal-open wcdp-button' . esc_attr($popup_button_theme_class) . '">'
			. esc_html($value['label']) .
			'</button>
            </a>
        </p>';
	}

	/**
	 * Checks if a grouped product has at least one purchasable donation child product
	 *
	 * @param mixed $product
	 * @return bool
	 */
	private static function check_grouped_product($product)
	{
		if (!is_a($product, 'WC_Product_Grouped')) {
			return true;
		}
		$ids = $product->get_children('view');
		foreach ($ids as $id) {
			$productChild = wc_get_product($id);
			if ($productChild && $productChild->is_purchasable() && self::is_donable($id) && (is_a($productChild, 'WC_Product_Simple') || is_a($productChild, 'WC_Product_Subscription'))) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Checks if a product is marked as a donation product
	 *
	 * @param $id
	 * @return mixed|null
	 */
	public static function is_donable($id)
	{
		return apply_filters('wcdp_is_donable', get_post_meta($id, '_donable', true) == 'yes');
	}

	/**
	 * Output a styled error message HTML
	 *
	 * @param string $message
	 */
	public static function form_error_message($message)
	{
		echo '<ul class="woocommerce-error wcdp-error-message" id="wcdp-ajax-error" role="alert"><li>';
		echo esc_html($message);
		echo '</li></ul>';
	}

	/**
	 * Enqueue CSS & JS Files
	 *
	 * @return void
	 */
	private static function wcdp_enqueue_scripts($is_checkout = true, $needs_wc_cart = false)
	{
		// Dependencies
		$cssdeps = array(
			'select2',
			'wc-donation-platform',
		);
		foreach ($cssdeps as $cssdep) {
			wp_enqueue_style($cssdep);
		}

		$jsdeps = array(
			'wc-donation-platform',
			'selectWoo',
			'select2',
			'wp-hooks',
		);

		// Only enqueue wc-cart when a WCDP form is actually rendered on the page.
		// Enqueuing wc-cart on standard checkout pages (without an embedded WCDP
		// form) causes WC's cart-page shipping handler to fire on checkout's
		// shipping radios, triggering a cart AJAX update that navigates away.
		if ($needs_wc_cart) {
			$jsdeps[] = 'wc-cart';
		}

		// style 4 only renders an add2cart form
		if ($is_checkout) {
			$jsdeps[] = 'wc-checkout';
		}

		// Require wc-password-strength-meter when necessary
		if ('yes' === get_option('woocommerce_enable_signup_and_login_from_checkout') && 'no' === get_option('woocommerce_registration_generate_password') && !is_user_logged_in()) {
			$jsdeps[] = 'wc-password-strength-meter';
		}
		foreach ($jsdeps as $jsdep) {
			wp_enqueue_script($jsdep);
		}

		do_action('wcdp_enqueue_scripts');
	}

	/**
	 * Return true if the cart contains a donation product
	 *
	 * @return bool
	 */
	public static function cart_contains_donation(): bool
	{
		if (!empty(WC()->cart->get_cart_contents())) {
			foreach (WC()->cart->get_cart_contents() as $cart_item) {
				if (isset($cart_item['product_id']) && self::is_donable($cart_item['product_id'])) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Return true if the cart only contains donation products
	 *
	 * @return bool
	 */
	public static function cart_contains_only_donations(): bool
	{
		if (WC()->cart && !empty(WC()->cart->get_cart_contents())) {
			foreach (WC()->cart->get_cart_contents() as $cart_item) {
				if (isset($cart_item['product_id']) && !self::is_donable($cart_item['product_id'])) {
					return false;
				}
			}
		}
		return true;
	}

	/**
	 * Return true if the order contains a donation product
	 *
	 * @param WC_Order $order
	 * @return bool
	 */
	public static function order_contains_donation(WC_Order $order): bool
	{
		foreach ($order->get_items() as $item) {
			if (isset($item['product_id']) && self::is_donable($item['product_id'])) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Return true if the order contains only donation products
	 *
	 * @param WC_Order $order
	 * @return bool
	 */
	public static function order_contains_only_donations(WC_Order $order): bool
	{
		foreach ($order->get_items() as $item) {
			if (isset($item['product_id']) && !self::is_donable($item['product_id'])) {
				return false;
			}
		}
		return true;
	}

	/**
	 * returns the HTML markup of a fieldset
	 *
	 * @param array  $args
	 * @param null   $product
	 * @param string $form_id
	 * @return mixed|null
	 */
	public static function wcdp_generate_fieldset(array $args = array(), $product = null, string $form_id = '')
	{
		$args = wp_parse_args(
			apply_filters('wcdp_generate_fieldset_args', $args),
			array(
				'ul-id' => '',
				'ul-class' => 'wcdp_options',
				'name' => '',
				'options' => array(
					'field' => array(
						'input-id' => '',
						'input-class' => '',
						'input-name' => '',
						'input-value' => '',
						'input-checked' => '',
						'label-class' => 'wcdp-button-label',
						'label-id' => '',
						'label-text' => '',
					),
				),
			)
		);

		$allowed_html = array(
			'span' => array(
				'class' => array(),
				'id' => array(),
			),
			'div' => array(
				'id' => array(),
				'class' => array(),
			),
			'input' => array(
				'id' => array(),
				'class' => array(),
				'type' => array(),
				'name' => array(),
				'step' => array(),
				'min' => array(),
				'max' => array(),
				'required' => array(),
				'value' => array(),
			),
		);

		$options = array();
		foreach ($args['options'] as $option) {
			$options[] = wp_parse_args(
				$option,
				array(
					'input-id' => '',
					'input-class' => '',
					'input-value' => '',
					'input-checked' => '0',
					'label-class' => 'wcdp-button-label',
					'label-id' => '',
					'label-text' => '',
				)
			);
		}

		$input_name = esc_attr($args['name']);

		// Sanitize the request values once instead of comparing raw $_REQUEST data.
		$request_attribute = isset($_REQUEST['attribute_' . $args['name']]) && is_scalar($_REQUEST['attribute_' . $args['name']])
			? sanitize_text_field(wp_unslash((string) $_REQUEST['attribute_' . $args['name']]))
			: null;
		$request_value = isset($_REQUEST[$args['name']]) && is_scalar($_REQUEST[$args['name']])
			? sanitize_text_field(wp_unslash((string) $_REQUEST[$args['name']]))
			: null;
		$request_products = isset($_REQUEST['wcdp_products']) && is_scalar($_REQUEST['wcdp_products'])
			? sanitize_text_field(wp_unslash((string) $_REQUEST['wcdp_products']))
			: null;

		$ul_id = $args['ul-id'] !== '' ? esc_attr($form_id . $args['ul-id']) : '';
		$html = '<ul id="' . $ul_id . '" class="' . esc_attr($args['ul-class']) . '" data-name="' . $input_name . '"> ';
		foreach ($options as $option) {
			$option_value = (string) $option['input-value'];
			$html .= '<li><input type="radio" id="' . $form_id . esc_attr($option['input-id']) . '" name="' . $input_name . '" class="' . esc_attr($option['input-class']) . '" value="' . esc_attr($option['input-value']) . '"';
			if (
				$option['input-checked']
				|| (null !== $request_attribute && $request_attribute === $option_value)
				|| (null === $request_value && !is_null($product) && (string) $product->get_variation_default_attribute($args['name']) === $option_value)
				|| (null !== $request_products && $request_products === $option_value)
			) {
				$html .= ' checked="checked"';
			}
			if ($input_name === 'donation-amount') {
				$html .= '>';
			} else {
				$html .= ' required>';
			}
			$label_id = $option['label-id'] !== '' ? esc_attr($form_id . $option['label-id']) : '';
			$html .= '<label id="' . $label_id . '" class="' . esc_attr($option['label-class']) . '" for="' . $form_id . esc_attr($option['input-id']) . '">';
			$html .= wp_kses(apply_filters('wcdp_label_' . esc_attr($option['input-value']), $option['label-text'], $args), $allowed_html);
			$html .= '</label></li>';
		}
		$html .= '</ul>';
		return apply_filters('wcdp_generate_fieldset_args_html', $html, $args);
	}

	/**
	 * echo css block with wcdp color variables
	 *
	 * @return void
	 */
	public static function define_ccs_variables()
	{
		$wcdp_main_color = get_option('wcdp_secondary_color', '#30bf76');
		$wcdp_main_color_2 = get_option('wcdp_main_color', '#006633');
		$wcdp_main_color_3 = get_option('wcdp_error_color', '#B30000');
		?>
		<style id="wcdp-css">
			:root {
				--wcdp-main:
					<?php echo sanitize_hex_color($wcdp_main_color); ?>
				;
				--wcdp-main-2:
					<?php echo sanitize_hex_color($wcdp_main_color_2); ?>
				;
				--wcdp-main-3:
					<?php echo sanitize_hex_color($wcdp_main_color_3); ?>
				;
				--wcdp-step-2:
					<?php echo sanitize_hex_color($wcdp_main_color); ?>
				;
				--wcdp-step-3:
					<?php echo sanitize_hex_color($wcdp_main_color); ?>
				;
				--wcdp-label-inactive: LightGray;
				--wcdp-label-inactive-hover: #b5b5b5;
				--wcdp-label-text: black;
				--wcdp-label-text-checked: white;
				--wcdp-background-color: white;
				--wcdp-overlay-color: rgba(0, 0, 0, 0.8);
				--wcdp-controls: black;
			}
		</style>
		<?php
	}

	/**
	 * Register CSS & JS Files
	 */
	public function wcdp_register_scripts()
	{
		$script_file = (defined('WCDP_DEV') && WCDP_DEV) ? 'assets/js/wcdp.js' : 'assets/js/wcdp.min.js';
		$css_file = (defined('WCDP_DEV') && WCDP_DEV) ? 'assets/css/wcdp.css' : 'assets/css/wcdp.min.css';

		wp_register_style(
			'wc-donation-platform',
			WCDP_DIR_URL . $css_file,
			array(),
			WCDP_VERSION
		);
		wp_register_script(
			'wc-donation-platform',
			WCDP_DIR_URL . $script_file,
			array('wp-i18n'),
			WCDP_VERSION,
			array(
				'strategy' => 'defer',
			)
		);
		wp_set_script_translations('wc-donation-platform', 'wc-donation-platform', WCDP_DIR . 'languages');

		// Only enqueue if needed
		if ($this->wcdp_has_donation_form()) {
			$this->wcdp_enqueue_scripts();
		}
	}

	/**
	 * return true if there is a donation form context on the current page.
	 * Covers: WooCommerce product/checkout pages, Gutenberg block, shortcodes,
	 * and AJAX requests that pass a postid parameter.
	 *
	 * @return bool
	 */
	public static function wcdp_has_donation_form(): bool
	{
		if (defined('WCDP_FORM')) {
			return WCDP_FORM;
		}

		global $post;
		if (
			(is_product() && !is_null($post) && self::is_donable($post->ID)) || is_checkout()
			|| has_block('wc-donation-platform/wcdp')
			|| (!is_null($post)
				&& (has_shortcode($post->post_content, 'wcdp_donation_form') || has_shortcode($post->post_content, 'product_page'))
			)
			|| (wp_doing_ajax() && isset($_REQUEST['postid']) && self::is_donable((int) $_REQUEST['postid']))
		) {
			if (!defined('WCDP_FORM')) {
				define('WCDP_FORM', true);
			}
			return true;
		}
		if (!is_null($post)) {
			if (!defined('WCDP_FORM')) {
				define('WCDP_FORM', false);
			}
		}
		return false;
	}

	/**
	 * Return true if the current context is a donation checkout:
	 * either the cart contains only donations, or the page has a donation form.
	 *
	 * @return bool
	 */
	public static function is_donation_checkout_context(): bool
	{
		if (WC()->cart && !empty(WC()->cart->get_cart_contents())) {
			return self::cart_contains_only_donations();
		}

		return self::wcdp_has_donation_form();
	}

	/**
	 * Registers the block using the metadata loaded from the `block.json` file.
	 *
	 * The block uses a dedicated render callback (WCDP_Form::render_block)
	 * that neutralizes shortcodes in the block output, because WordPress
	 * passes the HTML returned by block render callbacks through
	 * do_shortcode() after do_blocks() has run.
	 */
	public function wcdp_block_init()
	{
		register_block_type_from_metadata(
			WCDP_DIR,
			array(
				'render_callback' => 'WCDP_Form::render_block',
				'attributes' => array(
					'id' => array(
						'type' => 'number',
						'default' => 0,
					),
					'style' => array(
						'type' => 'number',
						'default' => 1,
						'enum' => array(1, 2, 3, 4, 5, 6, 7, 8),
					),
					'theme' => array(
						'type' => 'number',
						'default' => 1,
						'enum' => array(1, 2),
					),
					'popup' => array(
						'type' => 'boolean',
						'default' => false,
					),
					'button' => array(
						'type' => 'boolean',
						'default' => true,
					),
					'title' => array(
						'type' => 'boolean',
						'default' => false,
					),
					'description' => array(
						'type' => 'boolean',
						'default' => false,
					),
					'short_description' => array(
						'type' => 'boolean',
						'default' => false,
					),
					'image' => array(
						'type' => 'boolean',
						'default' => false,
					),
				),
			)
		);
	}

	/**
	 * Try to add the donation to the cart before the checkout is loaded
	 *
	 * @since 1.0.0
	 * @see https://developer.wordpress.org/reference/functions/wp_doing_ajax/
	 * @see https://developer.wordpress.org/reference/functions/wp_verify_nonce/
	 * @see https://developer.wordpress.org/reference/functions/apply_filters/
	 * @uses wcdp_skip_nonce_validation filter: Set to true to skip nonce validation. Adding an item to cart is not a sensitive action, so this is safe to do if you want to avoid nonce errors on cached pages.
	 * @return void
	 */
	public function wcdp_checkout_donation_calculation()
	{
		if (!isset($_REQUEST['postid']) || !is_scalar($_REQUEST['postid']) || !isset($_REQUEST['wcdp-donation-amount']) || !isset($_REQUEST['action']) || $_REQUEST['action'] !== 'wcdp_ajax_donation_calculation' || wp_doing_ajax()) {
			return;
		}

		$post_id = sanitize_key((string) wp_unslash($_REQUEST['postid']));
		$nonce = isset($_REQUEST['security']) && is_scalar($_REQUEST['security'])
			? wp_unslash((string) $_REQUEST['security'])
			: '';

		if (
			wp_verify_nonce($nonce, 'wcdp_ajax_nonce' . $post_id)
			|| apply_filters('wcdp_skip_nonce_validation', false)
		) {
			$this->wcdp_add_to_cart();
		}
	}

	/**
	 * Put Donation in Cart and return JSON response
	 */
	public function wcdp_add_to_cart(): array
	{
		$response = array(
			'success' => false,
			'message' => '',
			'recurring' => false,
			'reload' => true,
		);

		if (!isset($_REQUEST['postid']) || !isset($_REQUEST['wcdp-donation-amount']) || !isset($_REQUEST['wcdp_form_id'])) {
			$response['message'] = esc_html__('Invalid request. Please reload the page and try again. If the problem persists, please contact our support team.', 'wc-donation-platform');
			return $response;
		}
		$product_id = absint($_REQUEST['postid']);
		$product = wc_get_product($product_id);

		if (!$product) {
			$response['message'] = esc_html__('Invalid postid. Please reload the page and try again. If the problem persists, please contact our support team.', 'wc-donation-platform');
			return $response;
		}

		// Grouped Product
		$product_choices = $product->get_children();
		if (isset($_REQUEST['wcdp_products']) && is_a($product, 'WC_Product_Grouped')) {
			$product_choice = absint($_REQUEST['wcdp_products']);
			if (in_array($product_choice, $product_choices)) {
				$product_id = $product_choice;
			}
		}

		if (!self::is_donable($product_id)) {
			$response['message'] = esc_html__('Invalid donation product status. Please contact our support team.', 'wc-donation-platform');
			return $response;
		}

		// Variable Product
		$variation_id = 0;
		$variation = array();
		if (isset($_REQUEST['variation_id'])) {
			$variation_id = absint($_REQUEST['variation_id']);
			$variation_product = wc_get_product($product_id);
			if ($variation_id > 0 && is_a($variation_product, 'WC_Product_Variable')) {
				$variation_attribute_keys = array();
				foreach ($variation_product->get_attributes() as $attribute) {
					if (!empty($attribute['is_variation'])) {
						$variation_attribute_keys['attribute_' . sanitize_title($attribute['name'])] = true;
					}
				}
				foreach ($_REQUEST as $key => $value) {
					if (isset($variation_attribute_keys[$key]) && is_scalar($value)) {
						$variation[sanitize_text_field($key)] = sanitize_text_field($value);
					}
				}
			}
		}

		$wcdp_donation_amount = self::normalize_donation_amount($_REQUEST['wcdp-donation-amount']);
		if (is_null($wcdp_donation_amount) || !$this->check_donation_amount($wcdp_donation_amount, $product_id) || !isset(WC()->cart)) {
			$response['message'] = esc_html__('Invalid donation amount. Please enter a different donation amount.', 'wc-donation-platform');
			$response['reload'] = false;
			return $response;
		}

		$request_validation = apply_filters('wcdp_validate_donation_request', true, $product_id);
		if (is_wp_error($request_validation)) {
			$response['message'] = esc_html($request_validation->get_error_message());
			$response['reload'] = false;
			return $response;
		}
		if (false === $request_validation) {
			$response['message'] = esc_html__('The donation details are invalid. Please check the form and try again.', 'wc-donation-platform');
			$response['reload'] = false;
			return $response;
		}

		$this->maybe_empty_cart($product_id, $product_choices);
		$cart_item_data = array('wcdp_donation_amount' => $wcdp_donation_amount);
		if (!empty($_REQUEST['wcdp_source'])) {
			$source = self::sanitize_source(wp_unslash($_REQUEST['wcdp_source']));
			if ($source !== '') {
				$cart_item_data['wcdp_source'] = $source;
			}
		}

		if (false === WC()->cart->add_to_cart($product_id, 1, $variation_id, $variation, $cart_item_data)) {
			$response['message'] = esc_html__('Could not add donation to cart.', 'wc-donation-platform');
			return $response;
		}

		$response['success'] = true;
		$response['recurring'] = WCDP_Integrator::wcdp_contains_subscription($product);
		$response['reload'] = false;
		return $response;
	}

	/**
	 * Normalize a donation amount input to WooCommerce price precision.
	 *
	 * Rejects unsupported numeric formats (for example scientific notation)
	 * so the validated value matches what is later stored and charged.
	 *
	 * @param mixed $donation_amount
	 * @return string|null
	 */
	private static function normalize_donation_amount($donation_amount): ?string
	{
		if (!is_scalar($donation_amount)) {
			return null;
		}

		$donation_amount = trim(wp_unslash((string) $donation_amount));
		if ($donation_amount === '') {
			return null;
		}

		if (!preg_match('/^(?:\d+|\d+\.\d+|\.\d+)$/', $donation_amount)) {
			return null;
		}

		$price_decimals = (int) wc_get_price_decimals();
		if ($price_decimals < 0) {
			$price_decimals = 0;
		}

		return number_format((float) $donation_amount, $price_decimals, '.', '');
	}


	/**
	 * Check if specified donation amount is valid
	 *
	 * @param $donation_amount
	 * @param $product_id int
	 * @return bool
	 */
	public static function check_donation_amount($donation_amount, int $product_id = 0): bool
	{
		$donation_amount = self::normalize_donation_amount($donation_amount);
		if (is_null($donation_amount)) {
			return false;
		}

		$donation_amount = (float) $donation_amount;
		$min_donation_amount = (float) apply_filters('wcdp_min_amount', get_option('wcdp_min_amount', 3), $product_id);
		$max_donation_amount = (float) apply_filters('wcdp_max_amount', get_option('wcdp_max_amount', 50000), $product_id);
		return $donation_amount >= $min_donation_amount && $donation_amount <= $max_donation_amount;
	}

	/**
	 * Sanitize a tracking source used by forms, carts, orders and reporting shortcodes.
	 *
	 * Sources are plain tracking keys, so only lowercase letters, digits, dashes
	 * and underscores are kept. This prevents stored markup from reaching order
	 * item meta, which WooCommerce renders with wp_kses_post().
	 *
	 * @param mixed $source Raw source value.
	 * @return string
	 */
	public static function sanitize_source($source): string
	{
		if (!is_scalar($source)) {
			return '';
		}

		$source = sanitize_key((string) $source);

		if ($source === '') {
			return '';
		}

		return substr($source, 0, 191);
	}

	/**
	 * Remove other cart contents if wcdp_multiple_in_cart is enabled
	 * if the donation product is already in cart, remove it
	 *
	 * @param int   $product_id
	 * @param array $product_choices
	 * @return void
	 */
	private function maybe_empty_cart(int $product_id, array $product_choices)
	{
		if (!WC()->cart->is_empty()) {
			$multiple_in_cart = apply_filters(
				'wcdp_multiple_in_cart',
				get_option('wcdp_multiple_in_cart', 'no'),
				$product_id,
				$product_choices
			);
			if ($multiple_in_cart === 'yes') {
				$cart_contents = WC()->cart->get_cart_contents();
				foreach ($cart_contents as $cart_content) {
					if ($cart_content['product_id'] == $product_id || in_array($cart_content['product_id'], $product_choices)) {
						WC()->cart->remove_cart_item($cart_content['key']);
					}
				}
			} else {
				WC()->cart->empty_cart();
			}
		}
	}

	/**
	 * Handle wcdp_ajax_donation_calculation AJAX request
	 *
	 * @since 1.0.0
	 * @see https://developer.wordpress.org/reference/functions/check_ajax_referer/
	 * @see https://developer.wordpress.org/reference/functions/apply_filters/
	 * @uses wcdp_skip_nonce_validation filter: Set to true to skip nonce validation. Adding an item to cart is not a sensitive action, so this is safe to do if you want to avoid nonce errors on cached pages.
	 */
	public function wcdp_ajax_donation_calculation()
	{
		$newParams = false;
		if (!isset($_REQUEST['postid'])) {
			$message = esc_html__('Invalid Request: postid missing. Please reload the page and try again. If the problem persists, please contact our support team.', 'wc-donation-platform');
		} elseif (false === check_ajax_referer('wcdp_ajax_nonce' . sanitize_key($_REQUEST['postid']), 'security', false) && !apply_filters('wcdp_skip_nonce_validation', false)) {
			$message = esc_html__('Error: invalid nonce. Please reload the page and try again. If the problem persists, please contact our support team.', 'wc-donation-platform');
			$newParams = array(
				'nocache' => 'true',
				'no_cache' => 'true',
				'ignore_cache' => 'true',
				'cache_bypass' => 'true',
				'nowprocket' => 'true',
				'LSCWP_CTRL' => 'NOCACHE',
			);
		} else {
			wp_send_json($this->wcdp_add_to_cart());
			return;
		}

		wp_send_json(
			array(
				'success' => false,
				'message' => $message,
				'recurring' => false,
				'reload' => true,
				'newParams' => $newParams,
			)
		);
	}

	/**
	 * Get default price for variable & simple products
	 *
	 * @param WC_Product $product
	 * @return string|null
	 */
	public static function get_default_price(WC_Product $product): ?string
	{
		if ($product->is_type('variable')) {
			// Variable product: get min variation price
			return $product->get_variation_price('min', true);
		} else {
			// Simple or other product types: get the regular price
			return $product->get_price();
		}
	}
}
