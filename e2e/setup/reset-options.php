<?php
/**
 * Reset only the WCDP options used by the e2e suite. Fixtures/pages/products
 * and seeded orders are preserved.
 *
 * Run with:
 *   wp eval-file wp-content/plugins/wc-donation-platform/e2e/setup/reset-options.php
 */

if (!defined('ABSPATH')) {
	fwrite(STDERR, "This file must be executed through WP-CLI.\n");
	exit(1);
}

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

if (class_exists('WCDP_General_Settings')) {
	WCDP_General_Settings::clear_cached_data();
}
