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
}
