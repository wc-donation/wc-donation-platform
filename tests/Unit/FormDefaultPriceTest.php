<?php
/**
 * Tests for default donation price resolution.
 *
 * @package WC_Donation_Platform\Tests
 */

class FormDefaultPriceTest extends WCDP_TestCase
{
	public function test_simple_product_uses_regular_price(): void
	{
		$product = wcdp_test_make_product(array(
			'type'  => 'simple',
			'price' => '12.50',
		));

		$this->assertSame('12.50', WCDP_Form::get_default_price($product));
	}

	public function test_variable_product_uses_minimum_variation_price(): void
	{
		$product = wcdp_test_make_product(array(
			'type'                => 'variable',
			'variation_min_price' => '5.00',
		));

		$this->assertSame('5.00', WCDP_Form::get_default_price($product));
	}
}
