<?php
/**
 * Tests for the WooCommerce Subscriptions integration.
 *
 * @package WC_Donation_Platform\Tests
 */

class WCDP_Test_Subscription_Product extends WC_Product
{
	public $meta = array();

	public function get_meta($key, $single = false)
	{
		return $this->meta[$key] ?? '';
	}
}

class SubscriptionsTest extends WCDP_TestCase
{
	private function donation_product(int $product_id, int $parent_id = 0): WCDP_Test_Subscription_Product
	{
		$product = new WCDP_Test_Subscription_Product();
		$product->id = $product_id;
		$product->parent_id = $parent_id;
		$product->meta['_subscription_length'] = 1;
		wcdp_test_set_post_meta($parent_id ?: $product_id, '_donable', 'yes');

		return $product;
	}

	public function test_one_time_donation_subscription_is_treated_as_not_recurring_on_frontend(): void
	{
		$product = $this->donation_product(12);

		$this->assertFalse(WCDP_Subscriptions::is_subscription(true, 12, $product));
	}

	public function test_recurring_donation_subscription_remains_a_subscription_when_length_is_not_one(): void
	{
		$product = $this->donation_product(12);
		$product->meta['_subscription_length'] = 12;

		$this->assertTrue(WCDP_Subscriptions::is_subscription(true, 12, $product));
	}

	public function test_regular_subscription_remains_a_subscription(): void
	{
		$product = new WCDP_Test_Subscription_Product();
		$product->id = 12;
		$product->meta['_subscription_length'] = 1;

		$this->assertTrue(WCDP_Subscriptions::is_subscription(true, 12, $product));
	}

	public function test_subscription_status_is_preserved_in_admin(): void
	{
		$GLOBALS['wcdp_test_is_admin'] = true;
		$product = $this->donation_product(12);

		$this->assertTrue(WCDP_Subscriptions::is_subscription(true, 12, $product));
	}

	public function test_parent_donation_product_is_recognized_for_variations(): void
	{
		$product = $this->donation_product(15, 12);

		$this->assertFalse(WCDP_Subscriptions::is_subscription(true, 15, $product));
	}

	public function test_switching_is_disabled_for_donation_only_orders(): void
	{
		wcdp_test_set_post_meta(12, '_donable', 'yes');
		$order = new WC_Order();
		$order->items = array(array('product_id' => 12));

		$this->assertFalse(WCDP_Subscriptions::can_item_be_switched_by_user(true, null, $order));
	}

	public function test_switching_is_preserved_for_mixed_orders(): void
	{
		wcdp_test_set_post_meta(12, '_donable', 'yes');
		$order = new WC_Order();
		$order->items = array(
			array('product_id' => 12),
			array('product_id' => 13),
		);

		$this->assertTrue(WCDP_Subscriptions::can_item_be_switched_by_user(true, null, $order));
	}

	public function test_subscription_menu_is_renamed_when_subscription_endpoint_exists(): void
	{
		$menu_items = array('subscriptions' => 'Subscriptions');

		$result = WCDP_Subscriptions::rename_menu_item($menu_items);

		$this->assertSame('Recurring Donations', $result['subscriptions']);
	}

	public function test_one_time_price_note_is_hidden(): void
	{
		$result = WCDP_Subscriptions::product_price_string('<span class="subscription-details"> for 1 month</span>');

		$this->assertStringContainsString('style="display:none"', $result);
	}

	public function test_price_without_one_time_term_is_unchanged(): void
	{
		$price = '<span class="subscription-details"> every month</span>';

		$this->assertSame($price, WCDP_Subscriptions::product_price_string($price));
	}
}
