<?php
/**
 * Tests for the integration seam that keeps payment gateways loading.
 *
 * @package WC_Donation_Platform\Tests
 */

class IntegratorTest extends WCDP_TestCase
{
	public function test_cart_total_is_untouched_during_ajax(): void
	{
		$GLOBALS['wcdp_test_doing_ajax'] = true;

		$this->assertSame(0, WCDP_Integrator::cart_contents_total(0));
	}

	public function test_non_zero_cart_total_is_untouched(): void
	{
		$this->assertSame(12.5, WCDP_Integrator::cart_contents_total(12.5));
	}

	public function test_zero_cart_total_without_donation_form_is_untouched(): void
	{
		$GLOBALS['wcdp_test_is_product']  = false;
		$GLOBALS['wcdp_test_is_checkout'] = false;

		$this->assertSame(0, WCDP_Integrator::cart_contents_total(0));
	}

	public function test_needs_payment_false_without_donation_form_stays_false(): void
	{
		$this->assertFalse(WCDP_Integrator::set_cart_needs_payment(false));
	}

	public function test_needs_payment_true_is_preserved(): void
	{
		$this->assertTrue(WCDP_Integrator::set_cart_needs_payment(true));
	}
}
