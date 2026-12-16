<?php
/**
 * Tests for donation upsell amount calculations.
 *
 * @package WC_Donation_Platform\Tests
 */

class DonationUpsellsCalcTest extends WCDP_TestCase
{
	private function upsells()
	{
		return $this->instance_without_constructor('WCDP_Donation_Upsells');
	}

	private function cart(float $total): WC_Cart
	{
		$cart        = new WC_Cart();
		$cart->total = $total;
		return $cart;
	}

	public function test_round_up_amount_rounds_to_next_whole_unit(): void
	{
		$this->assertEqualsWithDelta(
			0.7,
			$this->invoke($this->upsells(), 'calculate_round_up_amount', array($this->cart(12.3), array())),
			0.0001
		);
	}

	public function test_round_up_amount_is_zero_for_whole_totals(): void
	{
		$this->assertSame(
			0.0,
			$this->invoke($this->upsells(), 'calculate_round_up_amount', array($this->cart(20.0), array()))
		);
	}

	public function test_round_up_amount_is_zero_for_non_positive_totals(): void
	{
		$this->assertSame(
			0.0,
			$this->invoke($this->upsells(), 'calculate_round_up_amount', array($this->cart(0.0), array()))
		);
	}

	public function test_fixed_percentage_amount_combines_fixed_and_percentage(): void
	{
		$settings = array(
			'fixed_amount' => 1,
			'percentage'   => 5,
		);

		$this->assertEqualsWithDelta(
			6.0,
			$this->invoke($this->upsells(), 'calculate_fixed_percentage_amount', array($this->cart(100.0), $settings)),
			0.0001
		);
	}

	public function test_fixed_percentage_amount_clamps_settings(): void
	{
		$settings = array(
			'fixed_amount' => -5,
			'percentage'   => 150,
		);

		$this->assertEqualsWithDelta(
			100.0,
			$this->invoke($this->upsells(), 'calculate_fixed_percentage_amount', array($this->cart(100.0), $settings)),
			0.0001
		);
	}

	public function test_fixed_percentage_amount_is_zero_when_nothing_configured(): void
	{
		$settings = array(
			'fixed_amount' => 0,
			'percentage'   => 0,
		);

		$this->assertSame(
			0.0,
			$this->invoke($this->upsells(), 'calculate_fixed_percentage_amount', array($this->cart(100.0), $settings))
		);
	}

	public function test_get_amount_for_type_uses_calculator_and_rounds(): void
	{
		wcdp_test_set_option('wcdp_donation_upsell_values', wp_json_encode(array(
			'fixed_percentage' => array(
				'enabled'      => 'yes',
				'fixed_amount' => '1',
				'percentage'   => '5',
			),
		)));

		$this->assertEqualsWithDelta(
			6.0,
			$this->invoke($this->upsells(), 'get_amount_for_type', array('fixed_percentage', $this->cart(100.0))),
			0.0001
		);
	}

	public function test_replace_label_placeholders_replaces_amount(): void
	{
		$label = $this->invoke($this->upsells(), 'replace_label_placeholders', array('Add {amount} today', 5.0));

		$this->assertStringNotContainsString('{amount}', $label);
	}
}
