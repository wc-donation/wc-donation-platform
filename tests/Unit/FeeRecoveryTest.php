<?php
/**
 * Tests for the fee recovery checkbox placement.
 *
 * @package WC_Donation_Platform\Tests
 */

class FeeRecoveryTest extends WCDP_TestCase
{
	private function fee_recovery()
	{
		return $this->instance_without_constructor('WCDP_Fee_Recovery');
	}

	private function mark_donable(int $product_id): void
	{
		wcdp_test_set_post_meta($product_id, '_donable', 'yes');
	}

	public function test_fallback_skipped_when_wcdp_review_order_renders(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(array('product_id' => 10)));
		WCDP_Hooks::$using_wcdp_review_order = true;

		ob_start();
		$this->fee_recovery()->add_fee_recovery_checkbox_fallback();
		$output = ob_get_clean();

		$this->assertSame('', $output);
	}

	public function test_fallback_renders_for_mixed_cart(): void
	{
		$this->mark_donable(10);
		wcdp_test_set_cart(array(
			array('product_id' => 10),
			array('product_id' => 11),
		));
		WCDP_Hooks::$using_wcdp_review_order = false;

		ob_start();
		$this->fee_recovery()->add_fee_recovery_checkbox_fallback();
		$output = ob_get_clean();

		$this->assertStringContainsString('wcdp-fee-recovery-row', $output);
	}

	public function test_fallback_renders_nothing_without_donation(): void
	{
		wcdp_test_set_cart(array(array('product_id' => 11)));
		WCDP_Hooks::$using_wcdp_review_order = false;

		ob_start();
		$this->fee_recovery()->add_fee_recovery_checkbox_fallback();
		$output = ob_get_clean();

		$this->assertSame('', $output);
	}

	public function test_checkbox_detected_in_post_data(): void
	{
		$_POST['post_data'] = 'billing_first_name=Jane&wcdp_fee_recovery=wcdp_fee_recovery&payment_method=stripe';

		$this->assertTrue($this->invoke($this->fee_recovery(), 'is_fee_recovery_checked'));
	}

	public function test_checkbox_not_detected_without_post_data(): void
	{
		$this->assertFalse($this->invoke($this->fee_recovery(), 'is_fee_recovery_checked'));
	}

	public function test_array_post_data_does_not_break_checkbox_detection(): void
	{
		$_POST['post_data'] = array('wcdp_fee_recovery=wcdp_fee_recovery');

		$this->assertFalse($this->invoke($this->fee_recovery(), 'is_fee_recovery_checked'));
	}

	public function test_payment_method_parsed_from_post_data_when_checked(): void
	{
		$_POST['post_data'] = 'wcdp_fee_recovery=wcdp_fee_recovery&payment_method=stripe';

		$this->assertSame('stripe', $this->invoke($this->fee_recovery(), 'get_selected_payment_method'));
	}

	public function test_payment_method_null_for_array_post_data(): void
	{
		$_POST['post_data'] = array('wcdp_fee_recovery=wcdp_fee_recovery');

		$this->assertNull($this->invoke($this->fee_recovery(), 'get_selected_payment_method'));
	}

	public function test_payment_method_requires_checkbox_and_payment_field(): void
	{
		$_POST['payment_method'] = 'stripe';

		$this->assertNull($this->invoke($this->fee_recovery(), 'get_selected_payment_method'));
	}

	public function test_payment_method_is_sanitized_as_key(): void
	{
		$_POST['wcdp_fee_recovery'] = 'wcdp_fee_recovery';
		$_POST['payment_method']    = 'Stripe<script>';

		$this->assertSame('stripescript', $this->invoke($this->fee_recovery(), 'get_selected_payment_method'));
	}

	public function test_transaction_fee_combines_fixed_and_variable_parts(): void
	{
		wcdp_test_set_option('wcdp_fee_recovery_values', wp_json_encode(array(
			'stripe' => array('fixed' => 1.5, 'variable' => 10),
		)));
		$_POST['wcdp_fee_recovery'] = 'wcdp_fee_recovery';
		$_POST['payment_method']    = 'stripe';

		$cart        = new WC_Cart();
		$cart->total = 100;

		$this->fee_recovery()->add_transaction_fee_cart($cart);

		$this->assertCount(1, $cart->fees);
		$this->assertEqualsWithDelta(11.5, $cart->fees[0]['amount'], 0.0001);
	}

	public function test_transaction_fee_skipped_without_matching_payment_method(): void
	{
		wcdp_test_set_option('wcdp_fee_recovery_values', wp_json_encode(array(
			'stripe' => array('fixed' => 1, 'variable' => 0),
		)));
		$_POST['wcdp_fee_recovery'] = 'wcdp_fee_recovery';
		$_POST['payment_method']    = 'paypal';

		$cart        = new WC_Cart();
		$cart->total = 100;

		$this->fee_recovery()->add_transaction_fee_cart($cart);

		$this->assertCount(0, $cart->fees);
	}

	public function test_transaction_fee_clamps_variable_percentage_to_100(): void
	{
		wcdp_test_set_option('wcdp_fee_recovery_values', wp_json_encode(array(
			'stripe' => array('fixed' => 0, 'variable' => 150),
		)));
		$_POST['wcdp_fee_recovery'] = 'wcdp_fee_recovery';
		$_POST['payment_method']    = 'stripe';

		$cart        = new WC_Cart();
		$cart->total = 100;

		$this->fee_recovery()->add_transaction_fee_cart($cart);

		$this->assertCount(1, $cart->fees);
		$this->assertEqualsWithDelta(100.0, $cart->fees[0]['amount'], 0.0001);
	}

	public function test_transaction_fee_not_added_for_unknown_payment_method(): void
	{
		$_POST['wcdp_fee_recovery'] = 'wcdp_fee_recovery';
		$_POST['payment_method']    = 'stripe';

		$cart        = new WC_Cart();
		$cart->total = 100;

		$this->fee_recovery()->add_transaction_fee_cart($cart);

		$this->assertCount(0, $cart->fees);
	}
}
