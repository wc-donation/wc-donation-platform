<?php
/**
 * Tests for product-level donation settings.
 *
 * @package WC_Donation_Platform\Tests
 */

class ProductSettingsTest extends WCDP_TestCase
{
	private function settings(): WCDP_Product_Settings
	{
		return $this->instance_without_constructor('WCDP_Product_Settings');
	}

	public function test_donation_tab_is_added_without_replacing_existing_tabs(): void
	{
		$existing = array('general' => array('label' => 'General'));

		$tabs = $this->settings()->wcdp_product_data_tabs($existing);

		$this->assertSame($existing['general'], $tabs['general']);
		$this->assertSame('wcdp_donation_form_data', $tabs[0]['target']);
		$this->assertSame(65, $tabs[0]['priority']);
	}

	public function test_style_selection_accepts_supported_layouts(): void
	{
		foreach (array('1', '2', '3') as $layout) {
			$_POST['wcdp-amount-layout'] = $layout;

			$result = $this->invoke($this->settings(), 'product_meta_style', array(array()));
			$this->assertSame((int) $layout, $result[0]);
		}
	}

	public function test_invalid_style_selection_falls_back_to_default(): void
	{
		$_POST['wcdp-amount-layout'] = 'invalid';

		$result = $this->invoke($this->settings(), 'product_meta_style', array(array()));
		$this->assertSame(0, $result[0]);
	}

	public function test_amount_selection_validates_deduplicates_and_sorts_amounts(): void
	{
		$_POST['wcdp-settings'] = '10, 2, 5, 10, invalid';

		$result = $this->invoke($this->settings(), 'product_meta_amount_selection', array(array(0 => 1), 8));

		$this->assertSame(array(0 => 1, 1 => wp_json_encode(array(5.0, 10.0))), $result);
	}

	public function test_amount_selection_respects_descending_sort_filter(): void
	{
		$_POST['wcdp-settings'] = '5, 10';
		add_filter('wcdp_sort_order', static function () {
			return 'DESC';
		}, 10, 2);

		$result = $this->invoke($this->settings(), 'product_meta_amount_selection', array(array(0 => 1), 8));

		$this->assertSame(wp_json_encode(array(10.0, 5.0)), $result[1]);
	}

	public function test_missing_amounts_disable_custom_amount_layout(): void
	{
		$result = $this->invoke($this->settings(), 'product_meta_amount_selection', array(array(0 => 1), 8));

		$this->assertSame(array(0 => 0, 1 => ''), $result);
	}

	public function test_fundraising_goal_and_end_date_are_normalized(): void
	{
		$_POST['wcdp_fundraising_goal'] = '125.50';
		$_POST['wcdp_fundraising_end_date'] = '2026-12-31<script>';

		$result = $this->invoke($this->settings(), 'product_meta_fundraising_meta', array(array()));

		$this->assertSame(125.5, $result['wcdp_fundraising_goal']);
		$this->assertSame('2026-12-31', $result['wcdp_fundraising_end_date']);
	}

	public function test_donable_flag_is_not_saved_without_a_nonce(): void
	{
		$_POST['_donable'] = 'yes';

		$this->settings()->wcdp_save_post_product(42, (object) array('ID' => 42), false);

		$this->assertArrayNotHasKey('_donable', $GLOBALS['wcdp_test_post_meta'][42] ?? array());
	}

	public function test_donable_flag_is_not_saved_with_an_invalid_nonce(): void
	{
		$_POST['_wpnonce'] = 'invalid';
		$_POST['_donable'] = 'yes';
		$GLOBALS['wcdp_test_nonce_valid'] = false;

		$this->settings()->wcdp_save_post_product(42, (object) array('ID' => 42), false);

		$this->assertArrayNotHasKey('_donable', $GLOBALS['wcdp_test_post_meta'][42] ?? array());
	}

	public function test_donable_flag_is_not_saved_without_edit_capability(): void
	{
		$_POST['_wpnonce'] = 'valid';
		$_POST['_donable'] = 'yes';
		$GLOBALS['wcdp_test_current_user_can'] = false;

		$this->settings()->wcdp_save_post_product(42, (object) array('ID' => 42), false);

		$this->assertArrayNotHasKey('_donable', $GLOBALS['wcdp_test_post_meta'][42] ?? array());
	}

	public function test_donable_flag_is_not_saved_when_post_id_does_not_match(): void
	{
		$_POST['_wpnonce'] = 'valid';
		$_POST['_donable'] = 'yes';

		$this->settings()->wcdp_save_post_product(42, (object) array('ID' => 999), false);

		$this->assertArrayNotHasKey('_donable', $GLOBALS['wcdp_test_post_meta'][42] ?? array());
	}

	public function test_donable_flag_is_saved_for_valid_product_edit(): void
	{
		$_POST['_wpnonce'] = 'valid';
		$_POST['_donable'] = 'yes';

		$this->settings()->wcdp_save_post_product(42, (object) array('ID' => 42), false);

		$this->assertSame('yes', $GLOBALS['wcdp_test_post_meta'][42]['_donable']);
	}
}
