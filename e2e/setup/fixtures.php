<?php
/**
 * Deterministic fixtures for the WCDP Playwright suite.
 *
 * Run with:
 *   wp eval-file wp-content/plugins/wc-donation-platform/e2e/setup/fixtures.php
 *
 * The script is idempotent: products/pages are looked up by slug, seeded orders
 * are deleted and recreated, and all base WCDP options are reset to defaults.
 */

if (!defined('ABSPATH')) {
	fwrite(STDERR, "This fixture file must be executed through WP-CLI.\n");
	exit(1);
}

if (!function_exists('wc_get_product')) {
	fwrite(STDERR, "WooCommerce is not active.\n");
	exit(1);
}

/**
 * Log progress without polluting the machine-readable output.
 */
function wcdp_e2e_log(string $message): void
{
	if (class_exists('WP_CLI') && WP_CLI) {
		WP_CLI::log($message);
	}
}

/**
 * Create or update a page by slug.
 */
function wcdp_e2e_page(string $slug, string $title, string $content): int
{
	$existing = get_page_by_path($slug, OBJECT, 'page');
	$data = array(
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_status'  => 'publish',
		'post_type'    => 'page',
	);

	if ($existing instanceof WP_Post) {
		$data['ID'] = $existing->ID;
		$id = wp_update_post($data, true);
	} else {
		$id = wp_insert_post($data, true);
	}

	if (is_wp_error($id)) {
		throw new RuntimeException('Could not create page ' . $slug . ': ' . $id->get_error_message());
	}

	return (int) $id;
}

/**
 * Create or update a simple donation/regular product.
 */
function wcdp_e2e_simple_product(string $slug, string $name, float $price, bool $donable, int $layout = 0, array $suggestions = array()): int
{
	$existing = get_page_by_path($slug, OBJECT, 'product');
	$product = $existing instanceof WP_Post ? new WC_Product_Simple($existing->ID) : new WC_Product_Simple();

	$product->set_name($name);
	$product->set_slug($slug);
	$product->set_status('publish');
	$product->set_catalog_visibility('visible');
	$product->set_virtual(true);
	$product->set_regular_price((string) $price);
	$product->set_price((string) $price);

	$id = $product->save();

	update_post_meta($id, '_donable', $donable ? 'yes' : 'no');
	update_post_meta($id, 'wcdp-settings[0]', (string) $layout);
	update_post_meta($id, 'wcdp-settings[1]', $suggestions ? wp_json_encode($suggestions) : '');
	update_post_meta($id, 'wcdp-settings[wcdp_fundraising_goal]', '0');
	update_post_meta($id, 'wcdp-settings[wcdp_fundraising_end_date]', '');

	return (int) $id;
}

/**
 * Create or update a variable donation product with Size variations.
 */
function wcdp_e2e_variable_product(string $slug, string $name): int
{
	$existing = get_page_by_path($slug, OBJECT, 'product');
	$product = $existing instanceof WP_Post ? new WC_Product_Variable($existing->ID) : new WC_Product_Variable();

	$product->set_name($name);
	$product->set_slug($slug);
	$product->set_status('publish');
	$product->set_catalog_visibility('visible');
	$product->set_virtual(true);

	$attribute = new WC_Product_Attribute();
	$attribute->set_id(0);
	$attribute->set_name('Size');
	$attribute->set_options(array('S', 'M'));
	$attribute->set_position(0);
	$attribute->set_visible(true);
	$attribute->set_variation(true);
	$product->set_attributes(array($attribute));

	$id = $product->save();

	foreach ($product->get_children() as $variation_id) {
		wp_delete_post($variation_id, true);
	}

	foreach (array('S', 'M') as $size) {
		$variation = new WC_Product_Variation();
		$variation->set_parent_id($id);
		$variation->set_status('publish');
		$variation->set_virtual(true);
		$variation->set_regular_price('0');
		$variation->set_attributes(array('size' => $size));
		$variation->save();
	}

	update_post_meta($id, '_donable', 'yes');
	update_post_meta($id, 'wcdp-settings[0]', '0');
	update_post_meta($id, 'wcdp-settings[1]', '');
	update_post_meta($id, 'wcdp-settings[wcdp-attr-size]', '0');

	return (int) $id;
}

/**
 * Create or update a grouped donation product.
 */
function wcdp_e2e_grouped_product(string $slug, string $name, array $child_ids): int
{
	$existing = get_page_by_path($slug, OBJECT, 'product');
	$product = $existing instanceof WP_Post ? new WC_Product_Grouped($existing->ID) : new WC_Product_Grouped();

	$product->set_name($name);
	$product->set_slug($slug);
	$product->set_status('publish');
	$product->set_catalog_visibility('visible');
	$product->set_children($child_ids);

	$id = $product->save();
	update_post_meta($id, '_donable', 'yes');

	return (int) $id;
}

/**
 * Set the WCDP options to a clean baseline so every run starts from the same state.
 */
function wcdp_e2e_reset_options(): void
{
	$options = array(
		'wcdp_min_amount'             => '3',
		'wcdp_max_amount'             => '50000',
		'wcdp_max_range'              => '500',
		'wcdp_multiple_in_cart'       => 'no',
		'wcdp_redirect_to_cart'       => 'no',
		'wcdp_contribution_title'     => 'Your Contribution',
		'wcdp_choose_amount_title'    => 'Choose an amount',
		'wcdp_disable_order_notes'    => 'no',
		'wcdp_compatibility_mode'     => 'no',
		'wcdp_branding'               => 'no',
		'wcdp_fee_recovery'           => 'no',
		'wcdp_donation_upsells'       => 'no',
		'wcdp_enable_checkout_checkbox' => 'no',
		'wcdp_anon_checkbox_location' => 'above_submit',
		'wcdp_checkout_checkbox_text' => 'Do not show my name in the leaderboard',
		'wcdp_lb_title'               => '{firstname} donated {amount}',
		'wcdp_lb_subtitle'            => '{timediff}',
		'wcdp_lb_title_checked'       => 'Anonymous donor donated {amount}',
		'wcdp_lb_title_unchecked'     => '{firstname} donated {amount}',
		'wcdp_lb_subtitle_checked'    => '{timediff}',
		'wcdp_lb_subtitle_unchecked'  => '{timediff}',
		'wcdp_main_color'             => '#006633',
		'wcdp_secondary_color'        => '#30bf76',
		'wcdp_error_color'            => '#B30000',
	);

	foreach ($options as $name => $value) {
		update_option($name, $value);
	}

	update_option('wcdp_fee_recovery_values', wp_json_encode(array(
		'cod' => array('fixed' => 2, 'variable' => 10),
	)), 'yes');

	update_option('wcdp_donation_upsell_values', wp_json_encode(array(
		'round_up' => array(
			'enabled'  => 'no',
			'label'    => 'Yes, round up my order and add {amount} as a donation.',
			'fee_name' => 'Round up donation',
		),
		'fixed_percentage' => array(
			'enabled'      => 'no',
			'label'        => 'Yes, add {amount} as a donation.',
			'fee_name'     => 'Donation',
			'fixed_amount' => '1',
			'percentage'   => '5',
		),
	)), 'yes');
}

/**
 * Apply store-level WooCommerce settings needed for an automated checkout.
 */
function wcdp_e2e_configure_woocommerce(): void
{
	$options = array(
		'blogname'                              => 'WCDP E2E',
		'permalink_structure'                   => '/%postname%/',
		'woocommerce_currency'                  => 'USD',
		'woocommerce_currency_pos'              => 'left',
		'woocommerce_price_num_decimals'        => '2',
		'woocommerce_price_decimal_sep'         => '.',
		'woocommerce_price_thousand_sep'        => ',',
		'woocommerce_calc_taxes'                => 'no',
		'woocommerce_enable_guest_checkout'     => 'yes',
		'woocommerce_enable_checkout_login_reminder' => 'no',
		'woocommerce_enable_signup_and_login_from_checkout' => 'no',
		'woocommerce_default_country'           => 'US:CA',
		'woocommerce_store_address'             => '1 E2E Street',
		'woocommerce_store_city'                => 'Testville',
		'woocommerce_store_postcode'            => '90210',
		'woocommerce_coming_soon'               => 'no',
		'woocommerce_allow_tracking'            => 'no',
		'woocommerce_analytics_enabled'         => 'yes',
		'woocommerce_cart_redirect_after_add'   => 'no',
		'woocommerce_enable_ajax_add_to_cart'   => 'no',
		'woocommerce_manage_stock'              => 'no',
		'woocommerce_cod_settings'              => array(
			'enabled'      => 'yes',
			'title'        => 'Cash on delivery',
			'description'  => 'Pay with cash upon delivery.',
			'instructions' => '',
		),
		'woocommerce_bacs_settings'             => array('enabled' => 'no'),
		'woocommerce_cheque_settings'           => array('enabled' => 'no'),
		'woocommerce_paypal_settings'           => array('enabled' => 'no'),
		'woocommerce_onboarding_profile'        => array('completed' => true, 'skipped' => true),
		'woocommerce_task_list_hidden'          => 'yes',
	);

	foreach ($options as $name => $value) {
		update_option($name, $value);
	}

	foreach (array('cart', 'checkout', 'myaccount') as $page_key) {
		$page_id = wc_get_page_id($page_key);
		if ($page_id <= 0) {
			continue;
		}

		$shortcode = '[woocommerce_' . $page_key . ']';
		if ('myaccount' === $page_key) {
			$shortcode = '[woocommerce_my_account]';
		}

		wp_update_post(array(
			'ID'           => $page_id,
			'post_content' => $shortcode,
			'post_status'  => 'publish',
		));
	}

	flush_rewrite_rules();
}

/**
 * Delete previously seeded orders.
 */
function wcdp_e2e_delete_seeded_orders(): void
{
	$orders = wc_get_orders(array(
		'limit'      => -1,
		'meta_key'   => '_wcdp_e2e_seed',
		'meta_value' => '1',
		'return'     => 'objects',
	));

	foreach ($orders as $order) {
		if ($order instanceof WC_Order) {
			$order->delete(true);
		}
	}
}

/**
 * Ensure WooCommerce analytics lookup rows exist for a seeded order.
 */
function wcdp_e2e_import_order_stats(int $order_id): void
{
	$classes = array(
		'\Automattic\WooCommerce\Internal\Admin\Schedulers\OrdersScheduler',
		'\Automattic\WooCommerce\Admin\Schedulers\OrdersScheduler',
	);

	foreach ($classes as $class) {
		if (class_exists($class) && method_exists($class, 'import')) {
			try {
				$class::import($order_id);
			} catch (Throwable $e) {
				wcdp_e2e_log('Analytics import failed for order ' . $order_id . ': ' . $e->getMessage());
			}
			return;
		}
	}
}

/**
 * Ensure an analytics lookup row exists for a seeded order item.
 *
 * WooCommerce normally creates this row asynchronously. Writing it directly
 * makes progress/leaderboard assertions deterministic in CI.
 */
function wcdp_e2e_seed_lookup_row(WC_Order $order, WC_Order_Item_Product $item, float $amount): void
{
	global $wpdb;

	$order_date = $order->get_date_created();
	$wpdb->replace(
		$wpdb->prefix . 'wc_order_product_lookup',
		array(
			'order_item_id'        => $item->get_id(),
			'order_id'             => $order->get_id(),
			'product_id'           => $item->get_product_id(),
			'variation_id'         => $item->get_variation_id(),
			'customer_id'          => $order->get_customer_id(),
			'date_created'         => $order_date ? $order_date->date('Y-m-d H:i:s') : current_time('mysql'),
			'product_qty'          => 1,
			'product_net_revenue'  => $amount,
			'product_gross_revenue' => $amount,
			'coupon_amount'        => 0,
			'tax_amount'           => 0,
			'shipping_amount'      => 0,
			'shipping_tax_amount'  => 0,
		)
	);
}

/**
 * Seed completed donation orders for progress bars, counters and leaderboards.
 */
function wcdp_e2e_seed_orders(int $product_id, int $goal_product_id): void
{
	$product = wc_get_product($product_id);
	$goal_product = wc_get_product($goal_product_id);
	$seed = array(
		array('first' => 'Alice', 'last' => 'Anderson', 'amount' => 10, 'anon' => false),
		array('first' => 'Bob', 'last' => 'Brown', 'amount' => 20, 'anon' => false),
		array('first' => 'Carla', 'last' => 'Clark', 'amount' => 50, 'anon' => false),
		array('first' => 'Dave', 'last' => 'Davis', 'amount' => 5, 'anon' => false),
		array('first' => 'Eve', 'last' => 'Evans', 'amount' => 100, 'anon' => true),
	);

	foreach ($seed as $index => $row) {
		$order = wc_create_order(array('customer_id' => 0));
		if (is_wp_error($order)) {
			throw new RuntimeException('Could not create order: ' . $order->get_error_message());
		}

		$item = new WC_Order_Item_Product();
		$item->set_product($product);
		$item->set_quantity(1);
		$item->set_subtotal((float) $row['amount']);
		$item->set_total((float) $row['amount']);
		$item->add_meta_data('wcdp_donation_amount', (float) $row['amount']);
		$item->add_meta_data('_wcdp_source', 'e2e-seed');
		$order->add_item($item);

		$address = array(
			'first_name' => $row['first'],
			'last_name'  => $row['last'],
			'company'    => '',
			'address_1'  => ($index + 1) . ' Test Street',
			'address_2'  => '',
			'city'       => 'Testville',
			'state'      => 'CA',
			'postcode'   => '90210',
			'country'    => 'US',
			'email'      => strtolower($row['first']) . '@example.com',
			'phone'      => '555-010' . $index,
		);

		$order->set_address($address, 'billing');
		$order->set_address($address, 'shipping');
		$order->set_payment_method('cod');
		$order->set_payment_method_title('Cash on delivery');
		$order->calculate_totals();
		$order->update_meta_data('_wcdp_e2e_seed', '1');
		$order->update_meta_data('_wcdp_source', 'e2e-seed');
		$order->update_meta_data('_wcdp_sources', array('e2e-seed'));
		$order->update_meta_data('wcdp_checkout_checkbox', $row['anon'] ? 'yes' : 'no');
		$order->save();

		$order->update_status('completed', 'WCDP e2e seed');
		wcdp_e2e_import_order_stats($order->get_id());

		foreach ($order->get_items() as $order_item) {
			if ($order_item instanceof WC_Order_Item_Product) {
				wcdp_e2e_seed_lookup_row($order, $order_item, (float) $row['amount']);
				break;
			}
		}
	}

	// A second product with no donations, used for leaderboard fallback checks.
	$goal_product->save();
}

try {
	wcdp_e2e_log('Configuring WooCommerce ...');
	wcdp_e2e_configure_woocommerce();
	wcdp_e2e_reset_options();

	wcdp_e2e_log('Creating products ...');
	$simple_id       = wcdp_e2e_simple_product('e2e-donation-simple', 'E2E Donation Simple', 0, true, 0);
	$suggestions_id  = wcdp_e2e_simple_product('e2e-donation-suggestions', 'E2E Donation Suggestions', 0, true, 1, array(5, 25, 50, 100));
	$range_id        = wcdp_e2e_simple_product('e2e-donation-range', 'E2E Donation Range', 0, true, 2);
	$goal_id         = wcdp_e2e_simple_product('e2e-donation-goal', 'E2E Donation Goal', 0, true, 0);
	$regular_id      = wcdp_e2e_simple_product('e2e-regular-product', 'E2E Regular Product', 10.30, false, 0);
	$variable_id     = wcdp_e2e_variable_product('e2e-donation-variable', 'E2E Donation Variable');
	$child_a_id      = wcdp_e2e_simple_product('e2e-donation-child-a', 'E2E Donation Child A', 0, true, 0);
	$child_b_id      = wcdp_e2e_simple_product('e2e-donation-child-b', 'E2E Donation Child B', 0, true, 0);
	$grouped_id      = wcdp_e2e_grouped_product('e2e-donation-grouped', 'E2E Donation Grouped', array($child_a_id, $child_b_id));

	update_post_meta($goal_id, 'wcdp-settings[wcdp_fundraising_goal]', '1000');
	update_post_meta($goal_id, 'wcdp-settings[wcdp_fundraising_end_date]', gmdate('Y-m-d', time() + (30 * DAY_IN_SECONDS)));

	wcdp_e2e_log('Creating pages ...');
	$pages = array();
	$pages['donation'] = wcdp_e2e_page('e2e-donation-page', 'E2E Donation Page', '[wcdp_donation_form id="' . $simple_id . '" style="1"]');

	for ($style = 1; $style <= 8; $style++) {
		$pages['style' . $style] = wcdp_e2e_page(
			'e2e-style-' . $style,
			'E2E Style ' . $style,
			'[wcdp_donation_form id="' . $simple_id . '" style="' . $style . '"]'
		);
	}

	$pages['popup'] = wcdp_e2e_page(
		'e2e-popup',
		'E2E Popup',
		'[wcdp_donation_form id="' . $simple_id . '" style="1" popup="1" label="Open donation form"]'
	);
	$pages['theme2'] = wcdp_e2e_page(
		'e2e-theme-2',
		'E2E Theme 2',
		'[wcdp_donation_form id="' . $simple_id . '" style="1" theme="2"]'
	);
	$pages['block'] = wcdp_e2e_page(
		'e2e-block',
		'E2E Block',
		'<!-- wp:wc-donation-platform/wcdp {"id":' . $simple_id . ',"style":1} /-->'
	);

	$progress_content = '';
	for ($style = 1; $style <= 10; $style++) {
		$progress_content .= '<div class="e2e-progress-' . $style . '">[wcdp_progress id="' . $simple_id . '" style="' . $style . '" source="e2e-seed" goal="1000" percentage_decimals="1"]</div>';
	}
	$progress_content .= '<div class="e2e-progress-error">[wcdp_progress id="' . $regular_id . '" style="1"]</div>';
	$progress_content .= '<div class="e2e-progress-goal">[wcdp_progress id="' . $goal_id . '" style="2" cheat="100"]</div>';
	$progress_content .= '<div class="e2e-order-counter">[wcdp_order_counter id="' . $simple_id . '" source="e2e-seed"]</div>';
	$pages['progress'] = wcdp_e2e_page('e2e-progress', 'E2E Progress', $progress_content);

	$pages['leaderboard'] = wcdp_e2e_page(
		'e2e-leaderboard',
		'E2E Leaderboard',
		'<div class="e2e-leaderboard-1">[wcdp_leaderboard id="' . $simple_id . '" source="e2e-seed" limit="10"]</div>'
		. '<div class="e2e-leaderboard-2">[wcdp_leaderboard id="' . $simple_id . '" source="e2e-seed" style="2" limit="10"]</div>'
		. '<div class="e2e-leaderboard-fallback">[wcdp_leaderboard id="' . $goal_id . '" source="e2e-seed" fallback="No donations yet"]</div>'
	);

	wcdp_e2e_log('Seeding completed donation orders ...');
	wcdp_e2e_delete_seeded_orders();
	wcdp_e2e_seed_orders($simple_id, $goal_id);

	if (class_exists('WCDP_General_Settings')) {
		WCDP_General_Settings::clear_cached_data();
	}

	$product_url = static function (int $id): string {
		return get_permalink($id);
	};
	$page_url = static function (int $id): string {
		return get_permalink($id);
	};

	$fixtures = array(
		'products' => array(
			'simple'      => array('id' => $simple_id, 'url' => $product_url($simple_id)),
			'suggestions' => array('id' => $suggestions_id, 'url' => $product_url($suggestions_id)),
			'range'       => array('id' => $range_id, 'url' => $product_url($range_id)),
			'goal'        => array('id' => $goal_id, 'url' => $product_url($goal_id)),
			'regular'     => array('id' => $regular_id, 'url' => $product_url($regular_id)),
			'variable'    => array('id' => $variable_id, 'url' => $product_url($variable_id)),
			'grouped'     => array('id' => $grouped_id, 'url' => $product_url($grouped_id)),
			'child_a'     => array('id' => $child_a_id, 'url' => $product_url($child_a_id)),
			'child_b'     => array('id' => $child_b_id, 'url' => $product_url($child_b_id)),
		),
		'pages' => array(
			'donation'    => array('id' => $pages['donation'], 'url' => $page_url($pages['donation'])),
			'style1'      => array('id' => $pages['style1'], 'url' => $page_url($pages['style1'])),
			'style2'      => array('id' => $pages['style2'], 'url' => $page_url($pages['style2'])),
			'style3'      => array('id' => $pages['style3'], 'url' => $page_url($pages['style3'])),
			'style4'      => array('id' => $pages['style4'], 'url' => $page_url($pages['style4'])),
			'style5'      => array('id' => $pages['style5'], 'url' => $page_url($pages['style5'])),
			'style6'      => array('id' => $pages['style6'], 'url' => $page_url($pages['style6'])),
			'style7'      => array('id' => $pages['style7'], 'url' => $page_url($pages['style7'])),
			'style8'      => array('id' => $pages['style8'], 'url' => $page_url($pages['style8'])),
			'popup'       => array('id' => $pages['popup'], 'url' => $page_url($pages['popup'])),
			'theme2'      => array('id' => $pages['theme2'], 'url' => $page_url($pages['theme2'])),
			'block'       => array('id' => $pages['block'], 'url' => $page_url($pages['block'])),
			'progress'    => array('id' => $pages['progress'], 'url' => $page_url($pages['progress'])),
			'leaderboard' => array('id' => $pages['leaderboard'], 'url' => $page_url($pages['leaderboard'])),
		),
		'urls' => array(
			'shop'     => get_permalink(wc_get_page_id('shop')),
			'cart'     => wc_get_cart_url(),
			'checkout' => wc_get_checkout_url(),
		),
		'seed' => array(
			'source'        => 'e2e-seed',
			'orders'        => 5,
			'total_revenue' => 185,
			'goal'          => 1000,
		),
	);

	fwrite(STDOUT, 'WCDP_E2E_FIXTURES=' . wp_json_encode($fixtures) . "\n");
} catch (Throwable $e) {
	fwrite(STDERR, 'Fixture setup failed: ' . $e->getMessage() . "\n");
	if (defined('WP_CLI') && WP_CLI) {
		WP_CLI::error('Fixture setup failed: ' . $e->getMessage());
	}
	exit(1);
}
