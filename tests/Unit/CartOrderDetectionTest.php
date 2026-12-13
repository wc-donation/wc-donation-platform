<?php
/**
 * Tests for cart and order donation detection.
 *
 * @package WC_Donation_Platform\Tests
 */

class CartOrderDetectionTest extends WCDP_TestCase
{
	private function mark_donable(int $product_id): void
	{
		wcdp_test_set_post_meta($product_id, '_donable', 'yes');
	}

	public function test_cart_contains_donation_detects_donable_product(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(
			array('product_id' => 10),
			array('product_id' => 11),
		));

		$this->assertTrue(WCDP_Form::cart_contains_donation());
	}

	public function test_cart_without_donable_product_is_not_donation(): void
	{
		wcdp_test_set_cart(array(
			array('product_id' => 11),
		));

		$this->assertFalse(WCDP_Form::cart_contains_donation());
	}

	public function test_empty_cart_does_not_contain_donation(): void
	{
		wcdp_test_set_cart(array());

		$this->assertFalse(WCDP_Form::cart_contains_donation());
	}

	public function test_cart_contains_only_donations(): void
	{
		$this->mark_donable(10);
		$this->mark_donable(11);
		wcdp_test_set_cart(array(
			array('product_id' => 10),
			array('product_id' => 11),
		));

		$this->assertTrue(WCDP_Form::cart_contains_only_donations());
	}

	public function test_cart_mixing_products_is_not_only_donations(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(
			array('product_id' => 10),
			array('product_id' => 11),
		));

		$this->assertFalse(WCDP_Form::cart_contains_only_donations());
	}

	public function test_empty_cart_counts_as_only_donations(): void
	{
		wcdp_test_set_cart(array());

		$this->assertTrue(WCDP_Form::cart_contains_only_donations());
	}

	public function test_order_contains_donation_detects_donable_product(): void
	{
		$this->mark_donable(10);
		$order          = new WC_Order();
		$order->items   = array(array('product_id' => 10));

		$this->assertTrue(WCDP_Form::order_contains_donation($order));
	}

	public function test_order_without_donable_product_is_not_donation(): void
	{
		$order        = new WC_Order();
		$order->items = array(array('product_id' => 11));

		$this->assertFalse(WCDP_Form::order_contains_donation($order));
	}

	public function test_order_contains_only_donations(): void
	{
		$this->mark_donable(10);
		$this->mark_donable(11);
		$order        = new WC_Order();
		$order->items = array(
			array('product_id' => 10),
			array('product_id' => 11),
		);

		$this->assertTrue(WCDP_Form::order_contains_only_donations($order));
	}

	public function test_order_mixing_products_is_not_only_donations(): void
	{
		$this->mark_donable(10);
		$order        = new WC_Order();
		$order->items = array(
			array('product_id' => 10),
			array('product_id' => 11),
		);

		$this->assertFalse(WCDP_Form::order_contains_only_donations($order));
	}
}
