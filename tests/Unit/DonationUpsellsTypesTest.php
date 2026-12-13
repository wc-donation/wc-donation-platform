<?php
/**
 * Tests for donation upsell type definitions.
 *
 * @package WC_Donation_Platform\Tests
 */

class DonationUpsellsTypesTest extends WCDP_TestCase
{
	public function test_supported_types_include_round_up_and_fixed_percentage(): void
	{
		$types = WCDP_Donation_Upsells::get_supported_types();

		$this->assertArrayHasKey('round_up', $types);
		$this->assertArrayHasKey('fixed_percentage', $types);
	}

	public function test_round_up_has_no_extra_fields(): void
	{
		$types = WCDP_Donation_Upsells::get_supported_types();

		$this->assertSame(array(), $types['round_up']['fields']);
	}

	public function test_fixed_percentage_step_matches_price_decimals(): void
	{
		$GLOBALS['wcdp_test_price_decimals'] = 2;
		$types = WCDP_Donation_Upsells::get_supported_types();
		$this->assertEqualsWithDelta(0.01, $types['fixed_percentage']['fields']['fixed_amount']['step'], 0.000001);

		$GLOBALS['wcdp_test_price_decimals'] = 0;
		$types = WCDP_Donation_Upsells::get_supported_types();
		$this->assertEqualsWithDelta(1.0, $types['fixed_percentage']['fields']['fixed_amount']['step'], 0.000001);
	}

	public function test_types_can_be_extended_with_filter(): void
	{
		add_filter('wcdp_donation_upsell_types', static function ($types) {
			$types['custom'] = array('title' => 'Custom');
			return $types;
		});

		$types = WCDP_Donation_Upsells::get_supported_types();

		$this->assertArrayHasKey('custom', $types);
	}
}
