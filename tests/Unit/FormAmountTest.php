<?php
/**
 * Tests for donation amount validation.
 *
 * @package WC_Donation_Platform\Tests
 */

class FormAmountTest extends WCDP_TestCase
{
	public function test_default_range_accepts_values_within_bounds(): void
	{
		$this->assertTrue(WCDP_Form::check_donation_amount('10'));
	}

	public function test_minimum_boundary_is_accepted(): void
	{
		$this->assertTrue(WCDP_Form::check_donation_amount('3'));
	}

	public function test_maximum_boundary_is_accepted(): void
	{
		$this->assertTrue(WCDP_Form::check_donation_amount('50000'));
	}

	public function test_below_minimum_is_rejected(): void
	{
		$this->assertFalse(WCDP_Form::check_donation_amount('2.99'));
	}

	public function test_above_maximum_is_rejected(): void
	{
		$this->assertFalse(WCDP_Form::check_donation_amount('50000.01'));
	}

	public function test_non_numeric_value_is_rejected(): void
	{
		$this->assertFalse(WCDP_Form::check_donation_amount('abc'));
	}

	public function test_scientific_notation_is_rejected(): void
	{
		$this->assertFalse(WCDP_Form::check_donation_amount('1e3'));
	}

	public function test_negative_value_is_rejected(): void
	{
		$this->assertFalse(WCDP_Form::check_donation_amount('-10'));
	}

	public function test_empty_value_is_rejected(): void
	{
		$this->assertFalse(WCDP_Form::check_donation_amount(''));
	}

	public function test_array_value_is_rejected(): void
	{
		$this->assertFalse(WCDP_Form::check_donation_amount(array('10')));
	}

	public function test_null_value_is_rejected(): void
	{
		$this->assertFalse(WCDP_Form::check_donation_amount(null));
	}

	public function test_amount_is_rounded_to_configured_price_decimals(): void
	{
		$GLOBALS['wcdp_test_price_decimals'] = 0;

		// 2.4 rounds to 2 (below min), 2.6 rounds to 3 (at min).
		$this->assertFalse(WCDP_Form::check_donation_amount('2.4'));
		$this->assertTrue(WCDP_Form::check_donation_amount('2.6'));
	}

	public function test_min_amount_filter_overrides_option(): void
	{
		add_filter('wcdp_min_amount', static function ($amount) {
			return 100;
		}, 10, 2);

		$this->assertFalse(WCDP_Form::check_donation_amount('50'));
		$this->assertTrue(WCDP_Form::check_donation_amount('100'));
	}

	public function test_max_amount_filter_overrides_option(): void
	{
		add_filter('wcdp_max_amount', static function ($amount) {
			return 1000;
		}, 10, 2);

		$this->assertTrue(WCDP_Form::check_donation_amount('1000'));
		$this->assertFalse(WCDP_Form::check_donation_amount('1001'));
	}

	public function test_option_values_define_the_range(): void
	{
		wcdp_test_set_option('wcdp_min_amount', 20);
		wcdp_test_set_option('wcdp_max_amount', 40);

		$this->assertFalse(WCDP_Form::check_donation_amount('19.99'));
		$this->assertTrue(WCDP_Form::check_donation_amount('20'));
		$this->assertTrue(WCDP_Form::check_donation_amount('40'));
		$this->assertFalse(WCDP_Form::check_donation_amount('40.01'));
	}

	public function test_normalize_accepts_leading_decimal_point(): void
	{
		$this->assertSame('0.50', $this->invoke('WCDP_Form', 'normalize_donation_amount', array('.5')));
	}

	public function test_normalize_rejects_trailing_decimal_point(): void
	{
		$this->assertNull($this->invoke('WCDP_Form', 'normalize_donation_amount', array('10.')));
	}

	public function test_normalize_trims_whitespace(): void
	{
		$this->assertSame('10.00', $this->invoke('WCDP_Form', 'normalize_donation_amount', array(' 10 ')));
	}

	public function test_normalize_rejects_negative_and_signs(): void
	{
		$this->assertNull($this->invoke('WCDP_Form', 'normalize_donation_amount', array('+10')));
		$this->assertNull($this->invoke('WCDP_Form', 'normalize_donation_amount', array('-10')));
	}
}
