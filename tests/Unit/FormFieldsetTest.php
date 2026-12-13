<?php
/**
 * Tests for the shared fieldset renderer.
 *
 * @package WC_Donation_Platform\Tests
 */

class FormFieldsetTest extends WCDP_TestCase
{
	public function test_fieldset_markup_contains_options_and_ids(): void
	{
		$html = WCDP_Form::wcdp_generate_fieldset(
			array(
				'name'    => 'size',
				'ul-id'   => 'sizes',
				'options' => array(
					array(
						'input-id'    => 's',
						'input-value' => 's',
						'label-text'  => 'Small',
					),
				),
			),
			null,
			'form_'
		);

		$this->assertStringContainsString('id="form_sizes"', $html);
		$this->assertStringContainsString('data-name="size"', $html);
		$this->assertStringContainsString('value="s"', $html);
		$this->assertStringContainsString('for="form_s"', $html);
		$this->assertStringContainsString('Small', $html);
		$this->assertStringContainsString(' required>', $html);
	}

	public function test_donation_amount_inputs_are_not_required(): void
	{
		$html = WCDP_Form::wcdp_generate_fieldset(
			array(
				'name'    => 'donation-amount',
				'options' => array(
					array(
						'input-id'    => '10',
						'input-value' => '10',
						'label-text'  => '10',
					),
				),
			)
		);

		$this->assertStringNotContainsString(' required>', $html);
	}

	public function test_checked_option_is_rendered(): void
	{
		$html = WCDP_Form::wcdp_generate_fieldset(
			array(
				'name'    => 'size',
				'options' => array(
					array(
						'input-id'      => 'm',
						'input-value'   => 'm',
						'input-checked' => '1',
						'label-text'    => 'Medium',
					),
				),
			)
		);

		$this->assertStringContainsString('checked="checked"', $html);
	}
}
