<?php
/**
 * Tests for the checkout donation calculation request.
 *
 * @package WC_Donation_Platform\Tests
 */

class WCDP_Form_CheckoutCalculation_Test_Double extends WCDP_Form
{
	public $added_to_cart = false;

	public function wcdp_add_to_cart(): array
	{
		$this->added_to_cart = true;
		return array();
	}
}

class FormCheckoutCalculationTest extends WCDP_TestCase
{
	private function form(): WCDP_Form_CheckoutCalculation_Test_Double
	{
		return new WCDP_Form_CheckoutCalculation_Test_Double();
	}

	private function request(): void
	{
		$_REQUEST = array(
			'postid' => '42',
			'wcdp-donation-amount' => '10',
			'action' => 'wcdp_ajax_donation_calculation',
			'security' => 'nonce',
		);
	}

	public function test_valid_nonce_adds_donation_to_cart(): void
	{
		$this->request();
		$form = $this->form();

		$form->wcdp_checkout_donation_calculation();

		$this->assertTrue($form->added_to_cart);
	}

	public function test_skip_nonce_filter_bypasses_invalid_nonce(): void
	{
		$this->request();
		$GLOBALS['wcdp_test_nonce_valid'] = false;
		add_filter('wcdp_skip_nonce_validation', static function () {
			return true;
		});
		$form = $this->form();

		$form->wcdp_checkout_donation_calculation();

		$this->assertTrue($form->added_to_cart);
	}

	public function test_invalid_nonce_blocks_request_without_bypass(): void
	{
		$this->request();
		$GLOBALS['wcdp_test_nonce_valid'] = false;
		$form = $this->form();

		$form->wcdp_checkout_donation_calculation();

		$this->assertFalse($form->added_to_cart);
	}

	public function test_non_scalar_product_id_is_ignored_without_warning(): void
	{
		$this->request();
		$_REQUEST['postid'] = array('42');
		$form = $this->form();
		set_error_handler(static function ($errno, $errstr) {
			throw new RuntimeException($errstr);
		});

		try {
			$form->wcdp_checkout_donation_calculation();
		} finally {
			restore_error_handler();
		}

		$this->assertFalse($form->added_to_cart);
	}

	public function test_test_reset_clears_request_superglobal(): void
	{
		$_REQUEST['postid'] = '42';

		wcdp_test_reset();

		$this->assertSame(array(), $_REQUEST);
	}
}
