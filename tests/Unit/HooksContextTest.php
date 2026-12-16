<?php
/**
 * Tests for context sensitivity of wording hooks.
 *
 * @package WC_Donation_Platform\Tests
 */

class HooksContextTest extends WCDP_TestCase
{
	private function hooks()
	{
		return $this->instance_without_constructor('WCDP_Hooks');
	}

	private function mark_donable(int $product_id): void
	{
		wcdp_test_set_post_meta($product_id, '_donable', 'yes');
	}

	public function test_order_item_quantity_hidden_for_donation_product(): void
	{
		$this->mark_donable(10);

		$html = $this->hooks()->wcdp_order_item_quantity_html(' <strong class="product-quantity">&times; 1</strong>', new WC_Order_Item_Product(10));

		$this->assertSame('', $html);
	}

	public function test_order_item_quantity_hidden_for_donation_variation(): void
	{
		$this->mark_donable(20);

		$html = $this->hooks()->wcdp_order_item_quantity_html(' <strong class="product-quantity">&times; 1</strong>', new WC_Order_Item_Product(10, 20));

		$this->assertSame('', $html);
	}

	public function test_order_item_quantity_kept_for_regular_product(): void
	{
		$original = ' <strong class="product-quantity">&times; 2</strong>';

		$html = $this->hooks()->wcdp_order_item_quantity_html($original, new WC_Order_Item_Product(11));

		$this->assertSame($original, $html);
	}

	public function test_order_item_quantity_kept_for_non_product_item(): void
	{
		$original = ' <strong class="product-quantity">&times; 1</strong>';

		$html = $this->hooks()->wcdp_order_item_quantity_html($original, null);

		$this->assertSame($original, $html);
	}

	public function test_related_heading_renamed_on_donation_product_page(): void
	{
		$this->mark_donable(10);
		$GLOBALS['wcdp_test_is_singular']      = true;
		$GLOBALS['wcdp_test_queried_object_id'] = 10;

		$heading = $this->hooks()->wcdp_product_related_products_heading('Related products');

		$this->assertSame('Related projects', $heading);
	}

	public function test_related_heading_kept_on_regular_product_page(): void
	{
		$GLOBALS['wcdp_test_is_singular']      = true;
		$GLOBALS['wcdp_test_queried_object_id'] = 11;

		$heading = $this->hooks()->wcdp_product_related_products_heading('Related products');

		$this->assertSame('Related products', $heading);
	}

	public function test_related_heading_kept_outside_product_page(): void
	{
		$this->mark_donable(10);
		$GLOBALS['wcdp_test_is_singular']      = false;
		$GLOBALS['wcdp_test_queried_object_id'] = 10;

		$heading = $this->hooks()->wcdp_product_related_products_heading('Related products');

		$this->assertSame('Related products', $heading);
	}

	public function test_review_order_flag_true_for_donation_only_cart(): void
	{
		wcdp_test_set_option('wcdp_compatibility_mode', 'no');
		$this->mark_donable(10);
		wcdp_test_set_cart(array(array('product_id' => 10)));

		$resolved = $this->hooks()->wcdp_modify_template('/tmp/theme/woocommerce/checkout/review-order.php', 'checkout/review-order.php');

		$this->assertTrue(WCDP_Hooks::$using_wcdp_review_order);
		$this->assertStringEndsWith('includes/wc-templates/checkout/review-order.php', $resolved);
	}

	public function test_review_order_flag_false_for_mixed_cart(): void
	{
		wcdp_test_set_option('wcdp_compatibility_mode', 'no');
		$this->mark_donable(10);
		wcdp_test_set_cart(array(
			array('product_id' => 10),
			array('product_id' => 11),
		));

		$resolved = $this->hooks()->wcdp_modify_template('/tmp/theme/woocommerce/checkout/review-order.php', 'checkout/review-order.php');

		$this->assertFalse(WCDP_Hooks::$using_wcdp_review_order);
		$this->assertSame('/tmp/theme/woocommerce/checkout/review-order.php', $resolved);
	}

	public function test_review_order_flag_false_with_compatibility_mode(): void
	{
		wcdp_test_set_option('wcdp_compatibility_mode', 'yes');
		$this->mark_donable(10);
		wcdp_test_set_cart(array(array('product_id' => 10)));

		$this->hooks()->wcdp_modify_template('/tmp/theme/woocommerce/checkout/review-order.php', 'checkout/review-order.php');

		$this->assertFalse(WCDP_Hooks::$using_wcdp_review_order);
	}
}
