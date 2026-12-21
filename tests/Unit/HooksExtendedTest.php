<?php
/**
 * Tests for wording, pricing and account hooks not covered by HooksContextTest.
 *
 * @package WC_Donation_Platform\Tests
 */

class HooksExtendedTest extends WCDP_TestCase
{
	private function hooks(): WCDP_Hooks
	{
		return $this->instance_without_constructor('WCDP_Hooks');
	}

	private function mark_donable(int $product_id): void
	{
		wcdp_test_set_post_meta($product_id, '_donable', 'yes');
	}

	public function test_cart_price_uses_valid_donation_amount(): void
	{
		$this->mark_donable(10);

		$this->assertSame(
			'<span class="woocommerce-Price-amount amount">25.00&nbsp;USD</span>',
			$this->hooks()->wcdp_set_cart_donation_price('$0.00', array(
				'product_id' => 10,
				'wcdp_donation_amount' => '25.00',
			))
		);
	}

	public function test_cart_price_is_preserved_for_invalid_donation_amount(): void
	{
		$this->mark_donable(10);

		$this->assertSame(
			'$0.00',
			$this->hooks()->wcdp_set_cart_donation_price('$0.00', array(
				'product_id' => 10,
				'wcdp_donation_amount' => '1.00',
			))
		);
	}

	public function test_set_donation_price_updates_cart_product_price(): void
	{
		$product = wcdp_test_make_product(array('id' => 10));
		$cart    = (object) array('cart_contents' => array(
			array('product_id' => 10, 'wcdp_donation_amount' => '25.00', 'data' => $product),
			array('product_id' => 11, 'wcdp_donation_amount' => '1.00', 'data' => wcdp_test_make_product(array('id' => 11))),
		));
		$this->mark_donable(10);

		$this->hooks()->wcdp_set_donation_price($cart);

		$this->assertSame('25.00', $product->get_price());
	}

	public function test_order_button_text_is_renamed_for_donation_only_cart(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(array('product_id' => 10)));

		$this->assertSame('Donate now', $this->hooks()->wcdp_order_button_text('Place order'));
	}

	public function test_order_button_text_is_kept_for_mixed_cart(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(array('product_id' => 10), array('product_id' => 11)));

		$this->assertSame('Place order', $this->hooks()->wcdp_order_button_text('Place order'));
	}

	public function test_order_button_html_is_hidden_for_empty_cart(): void
	{
		$html = '<button id="place_order" class="button">Place order</button>';

		$result = $this->hooks()->wcdp_order_button_html($html);

		$this->assertStringContainsString('style="display:none"', $result);
	}

	public function test_order_button_html_is_kept_for_filled_cart(): void
	{
		wcdp_test_set_cart(array(array('product_id' => 10)));
		$html = '<button id="place_order" class="button">Place order</button>';

		$this->assertSame($html, $this->hooks()->wcdp_order_button_html($html));
	}

	public function test_checkout_fields_are_renamed_for_donation_checkout(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(array('product_id' => 10)));
		$fields = array('order' => array('order_comments' => array('label' => 'Order notes')));

		$result = $this->hooks()->woocommerce_checkout_fields($fields);

		$this->assertSame('Donation notes', $result['order']['order_comments']['label']);
		$this->assertSame('Notes about your donation', $result['order']['order_comments']['placeholder']);
	}

	public function test_checkout_fields_are_kept_for_mixed_cart(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(array('product_id' => 10), array('product_id' => 11)));
		$fields = array('order' => array('order_comments' => array('label' => 'Order notes')));

		$result = $this->hooks()->woocommerce_checkout_fields($fields);

		$this->assertSame('Order notes', $result['order']['order_comments']['label']);
	}

	public function test_account_orders_columns_are_renamed(): void
	{
		$columns = array('order-number' => 'Order', 'order-total' => 'Total', 'order-status' => 'Status');

		$result = $this->hooks()->wcdp_account_orders_columns($columns);

		$this->assertSame('Donation', $result['order-number']);
		$this->assertSame('Status', $result['order-status']);
	}

	public function test_account_menu_item_is_renamed(): void
	{
		$result = $this->hooks()->wcdp_account_menu_items(array('orders' => 'Orders', 'edit-account' => 'Account'));

		$this->assertSame('Donations', $result['orders']);
		$this->assertSame('Account', $result['edit-account']);
	}

	public function test_orders_endpoint_title_contains_page_number(): void
	{
		$GLOBALS['wp'] = (object) array('query_vars' => array('orders' => 3));

		$this->assertSame('Donations (page 3)', $this->hooks()->wcdp_endpoint_orders_title('Orders'));
	}

	public function test_orders_endpoint_title_without_page_number(): void
	{
		$GLOBALS['wp'] = (object) array('query_vars' => array());

		$this->assertSame('Donations', $this->hooks()->wcdp_endpoint_orders_title('Orders'));
	}

	public function test_checkout_login_message_is_renamed_for_donation_checkout(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(array('product_id' => 10)));

		$this->assertSame('Returning donor?', $this->hooks()->wcdp_checkout_login_message('Returning customer?'));
	}

	public function test_order_received_title_is_renamed_for_donation_order(): void
	{
		$this->mark_donable(10);
		$order        = new WC_Order();
		$order->id    = 99;
		$order->items = array(new WC_Order_Item_Product(10));
		$GLOBALS['wcdp_test_orders'][99] = $order;
		$GLOBALS['wp'] = (object) array('query_vars' => array('order-received' => 99));

		$this->assertSame('Donation received', $this->hooks()->wcdp_order_received_title('Order received', 'order-received'));
	}

	public function test_product_add_to_cart_text_is_renamed_for_donable_product(): void
	{
		$this->mark_donable(10);
		$product = wcdp_test_make_product(array('id' => 10));

		$this->assertSame('Learn more', $this->hooks()->product_add_to_cart_text('Add to cart', $product));
	}

	public function test_loop_add_to_cart_link_points_to_product_page(): void
	{
		$this->mark_donable(10);
		$product = wcdp_test_make_product(array(
			'id'                => 10,
			'permalink'         => 'https://example.test/product/clean-water/',
			'add_to_cart_text'  => 'Learn more',
		));

		$html = $this->hooks()->wcdp_loop_add_to_cart_link('<a href="#">Add</a>', $product, array(
			'attributes' => array('data-test' => 'value'),
		));

		$this->assertStringContainsString('https://example.test/product/clean-water/', $html);
		$this->assertStringContainsString('data-test="value"', $html);
		$this->assertStringContainsString('Learn more', $html);
	}

	public function test_autocomplete_is_disabled_for_virtual_donation(): void
	{
		$this->mark_donable(10);
		$product = wcdp_test_make_product(array('id' => 10, 'virtual' => true));

		$this->assertFalse($this->hooks()->wcdp_autocomplete_order(true, $product, 99));
	}

	public function test_autocomplete_is_preserved_for_virtual_regular_product(): void
	{
		$product = wcdp_test_make_product(array('id' => 11, 'virtual' => true));

		$this->assertTrue($this->hooks()->wcdp_autocomplete_order(true, $product, 99));
	}

	public function test_source_is_stored_on_item_and_order(): void
	{
		$item  = new WC_Order_Item_Product(10);
		$order = new WC_Order();
		$order->update_meta_data('_wcdp_sources', array('newsletter'));

		$this->hooks()->wcdp_add_source_to_order_item($item, 'key', array('wcdp_source' => 'Newsletter <script>'), $order);

		$this->assertSame('newsletterscript', $item->get_meta('_wcdp_source'));
		$this->assertSame(array('newsletter', 'newsletterscript'), $order->get_meta('_wcdp_sources'));
	}

	public function test_order_product_ids_include_variation_ids_once(): void
	{
		$order        = new WC_Order();
		$order->items = array(
			new WC_Order_Item_Product(10, 20),
			new WC_Order_Item_Product(10, 20),
			new WC_Order_Item_Product(11),
		);

		$this->assertSame(array(10, 20, 11), array_values(WCDP_Hooks::get_order_product_ids($order)));
	}

	public function test_body_classes_include_donation_checkout(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(array('product_id' => 10)));

		$classes = $this->hooks()->wcdp_body_classes(array('single'));

		$this->assertContains('wcdp-donation-checkout', $classes);
	}
}
