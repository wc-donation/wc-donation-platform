<?php
/**
 * Tests for donation form rendering guards and fieldset request handling.
 *
 * @package WC_Donation_Platform\Tests
 */

class FormRenderTest extends WCDP_TestCase
{
	public function test_missing_id_returns_invalid_message_without_warning(): void
	{
		set_error_handler(static function ($errno, $errstr) {
			throw new RuntimeException($errstr);
		});

		try {
			$html = WCDP_Form::wcdp_donation_form(array());
		} finally {
			restore_error_handler();
		}

		$this->assertStringContainsString('Invalid shortcode attribute', $html);
	}

	public function test_zero_id_returns_invalid_message(): void
	{
		$html = WCDP_Form::wcdp_donation_form(array('id' => 0));

		$this->assertStringContainsString('Invalid shortcode attribute', $html);
	}

	public function test_shortcode_callback_handles_non_array_attributes(): void
	{
		$html = WCDP_Form::wcdp_donation_form_shortcode('invalid attributes');

		$this->assertStringContainsString('Invalid shortcode attribute', $html);
	}

	public function test_fieldset_checks_matching_scalar_request_value(): void
	{
		$_REQUEST['wcdp_products'] = '5';

		$html = WCDP_Form::wcdp_generate_fieldset(array(
			'name'    => 'donation-amount',
			'options' => array(
				array('input-id' => 'amount_5', 'input-value' => '5'),
			),
		));

		$this->assertStringContainsString('checked="checked"', $html);
	}

	public function test_fieldset_ignores_non_scalar_request_value(): void
	{
		$_REQUEST['wcdp_products'] = array('5');

		$html = WCDP_Form::wcdp_generate_fieldset(array(
			'name'    => 'donation-amount',
			'options' => array(
				array('input-id' => 'amount_5', 'input-value' => '5'),
			),
		));

		$this->assertStringNotContainsString('checked="checked"', $html);
	}
}
