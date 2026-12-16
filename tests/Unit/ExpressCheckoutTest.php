<?php
/**
 * Tests for Stripe and express checkout donation handling.
 *
 * @package WC_Donation_Platform\Tests
 */

class ExpressCheckoutTest extends WCDP_TestCase
{
	private function express_checkout(): WCDP_Express_Checkout
	{
		return $this->instance_without_constructor('WCDP_Express_Checkout');
	}

	private function mark_donable(int $product_id): void
	{
		wcdp_test_set_post_meta($product_id, '_donable', 'yes');
	}

	public function test_stripe_add_to_cart_uses_valid_donation_amount(): void
	{
		$this->mark_donable(12);
		$_REQUEST['attributes'] = array('attribute_wcdp_donation_amount' => '25.00');

		$result = $this->express_checkout()->stripe_modify_add_cart_data(array(), 12, 0, 1);

		$this->assertSame(array('wcdp_donation_amount' => '25.00'), $result);
	}

	public function test_stripe_add_to_cart_rejects_malformed_amount(): void
	{
		$this->mark_donable(12);
		$_REQUEST['attributes'] = array('attribute_wcdp_donation_amount' => '25.00invalid');
		$cart_item_data = array('existing' => 'value');

		$result = $this->express_checkout()->stripe_modify_add_cart_data($cart_item_data, 12, 0, 1);

		$this->assertSame($cart_item_data, $result);
	}

	public function test_stripe_add_to_cart_leaves_regular_product_unchanged(): void
	{
		$_REQUEST['attributes'] = array('attribute_wcdp_donation_amount' => '25.00');
		$cart_item_data = array('existing' => 'value');

		$result = $this->express_checkout()->stripe_modify_add_cart_data($cart_item_data, 12, 0, 1);

		$this->assertSame($cart_item_data, $result);
	}

	public function test_stripe_selected_price_is_unchanged_for_regular_product(): void
	{
		$_REQUEST['attributes'] = array('attribute_wcdp_donation_amount' => '25.00');
		$product = wcdp_test_make_product(array('id' => 12));

		$this->assertSame(
			'15.00',
			$this->express_checkout()->stripe_modify_get_selected_product_data('15.00', $product)
		);
	}

	public function test_stripe_selected_price_uses_donation_amount_for_donable_product(): void
	{
		$this->mark_donable(12);
		$_REQUEST['attributes'] = array('attribute_wcdp_donation_amount' => '25.00');
		$product = wcdp_test_make_product(array('id' => 12));

		$this->assertSame(
			'25.00',
			$this->express_checkout()->stripe_modify_get_selected_product_data('15.00', $product)
		);
	}

	public function test_stripe_selected_price_rejects_scientific_notation(): void
	{
		$this->mark_donable(12);
		$_REQUEST['attributes'] = array('attribute_wcdp_donation_amount' => '2.5e1');
		$product = wcdp_test_make_product(array('id' => 12));

		$this->assertSame(
			'15.00',
			$this->express_checkout()->stripe_modify_get_selected_product_data('15.00', $product)
		);
	}

	public function test_stripe_selected_variation_uses_donable_parent_product(): void
	{
		$this->mark_donable(12);
		$_REQUEST['attributes'] = array('attribute_wcdp_donation_amount' => '25.00');
		$variation = wcdp_test_make_product(array('id' => 15, 'parent_id' => 12));

		$this->assertSame(
			'25.00',
			$this->express_checkout()->stripe_modify_get_selected_product_data('15.00', $variation)
		);
	}

	public function test_variation_amount_validation_uses_parent_product_id(): void
	{
		$this->mark_donable(12);
		add_filter('wcdp_min_amount', static function ($amount, $product_id) {
			return 12 === $product_id ? 30 : $amount;
		}, 10, 2);
		$_REQUEST['attributes'] = array('attribute_wcdp_donation_amount' => '25.00');
		$variation = wcdp_test_make_product(array('id' => 15, 'parent_id' => 12));

		$this->assertSame(
			'15.00',
			$this->express_checkout()->stripe_modify_get_selected_product_data('15.00', $variation)
		);
	}
}
