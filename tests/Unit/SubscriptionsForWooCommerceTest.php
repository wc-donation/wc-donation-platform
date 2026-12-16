<?php
/**
 * Tests for the Subscriptions for WooCommerce integration.
 *
 * @package WC_Donation_Platform\Tests
 */

class SubscriptionsForWooCommerceTest extends WCDP_TestCase
{
	public function test_valid_donation_amount_sets_recurring_total(): void
	{
		$result = WCDP_Subscriptions_For_WooCommerce::price_subscription(
			array('other' => 'value'),
			array('product_id' => 12, 'wcdp_donation_amount' => '25.00')
		);

		$this->assertSame('25.00', $result['wps_recurring_total']);
		$this->assertSame('value', $result['other']);
	}

	public function test_invalid_donation_amount_preserves_recurring_data(): void
	{
		$recurring_data = array('wps_recurring_total' => '15.00');

		$result = WCDP_Subscriptions_For_WooCommerce::price_subscription(
			$recurring_data,
			array('product_id' => 12, 'wcdp_donation_amount' => '1.00')
		);

		$this->assertSame($recurring_data, $result);
	}

	public function test_valid_donation_amount_replaces_cart_price(): void
	{
		$this->assertSame(
			'<span class="woocommerce-Price-amount amount">25.00&nbsp;USD</span>',
			WCDP_Subscriptions_For_WooCommerce::cart_price(
				'USD15.00',
				array('product_id' => 12, 'wcdp_donation_amount' => '25.00')
			)
		);
	}

	public function test_invalid_donation_amount_preserves_cart_price(): void
	{
		$this->assertSame(
			'USD15.00',
			WCDP_Subscriptions_For_WooCommerce::cart_price(
				'USD15.00',
				array('product_id' => 12, 'wcdp_donation_amount' => '1.00')
			)
		);
	}

	public function test_unrelated_template_path_is_unchanged(): void
	{
		$template = '/plugins/other/templates/myaccount/mwb-show-subscription-details.php';

		$this->assertSame(
			$template,
			WCDP_Subscriptions_For_WooCommerce::modify_template(
				$template,
				'myaccount/mwb-show-subscription-details.php',
				array(),
				'',
				'/plugins/other/'
			)
		);
	}

	public function test_subscription_template_is_selected_for_empty_template_path(): void
	{
		$template_name = 'myaccount/mwb-show-subscription-details.php';

		$this->assertSame(
			WCDP_DIR . 'includes/integrations/subscriptions-for-woocommerce/templates/' . $template_name,
			WCDP_Subscriptions_For_WooCommerce::modify_template(
				'',
				$template_name,
				array(),
				'',
				'/plugins/subscriptions-for-woocommerce/'
			)
		);
	}

	public function test_theme_woocommerce_override_is_preserved(): void
	{
		$template_name = 'myaccount/mwb-show-subscription-details.php';
		$template = '/themes/example/woocommerce/' . $template_name;

		$this->assertSame(
			$template,
			WCDP_Subscriptions_For_WooCommerce::modify_template(
				$template,
				$template_name,
				array(),
				'',
				'/plugins/subscriptions-for-woocommerce/'
			)
		);
	}

	public function test_non_matching_subscription_template_is_unchanged(): void
	{
		$template_name = 'myaccount/orders.php';
		$template = '/plugins/subscriptions-for-woocommerce/templates/' . $template_name;

		$this->assertSame(
			$template,
			WCDP_Subscriptions_For_WooCommerce::modify_template(
				$template,
				$template_name,
				array(),
				'',
				'/plugins/subscriptions-for-woocommerce/'
			)
		);
	}
}
