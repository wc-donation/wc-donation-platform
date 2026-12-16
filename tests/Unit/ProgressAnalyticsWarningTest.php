<?php
/**
 * Tests for the WooCommerce analytics warning shown to administrators.
 *
 * @package WC_Donation_Platform\Tests
 */

class ProgressAnalyticsWarningTest extends WCDP_TestCase
{
	private function progress()
	{
		return $this->instance_without_constructor('WCDP_Progress');
	}

	private function enable_admin_context(): void
	{
		$GLOBALS['wcdp_test_is_admin']         = true;
		$GLOBALS['wcdp_test_current_user_can'] = true;
	}

	public function test_warning_is_added_on_woocommerce_page_when_analytics_disabled(): void
	{
		$this->enable_admin_context();
		wcdp_test_set_option('woocommerce_analytics_enabled', 'no');
		$_GET['page'] = 'wc-settings';

		$this->progress()->maybe_show_analytics_warning();

		$this->assertArrayHasKey('wcdp_analytics_notice', WC_Admin_Notices::$notices);
	}

	public function test_warning_is_not_added_off_woocommerce_pages(): void
	{
		$this->enable_admin_context();
		wcdp_test_set_option('woocommerce_analytics_enabled', 'no');
		$_GET['page'] = 'edit.php';

		$this->progress()->maybe_show_analytics_warning();

		$this->assertArrayNotHasKey('wcdp_analytics_notice', WC_Admin_Notices::$notices);
	}

	public function test_warning_is_not_added_when_analytics_enabled(): void
	{
		$this->enable_admin_context();
		wcdp_test_set_option('woocommerce_analytics_enabled', 'yes');
		$_GET['page'] = 'wc-settings';

		$this->progress()->maybe_show_analytics_warning();

		$this->assertArrayNotHasKey('wcdp_analytics_notice', WC_Admin_Notices::$notices);
	}

	public function test_warning_is_not_added_without_manage_woocommerce_capability(): void
	{
		$this->enable_admin_context();
		$GLOBALS['wcdp_test_current_user_can'] = false;
		wcdp_test_set_option('woocommerce_analytics_enabled', 'no');
		$_GET['page'] = 'wc-settings';

		$this->progress()->maybe_show_analytics_warning();

		$this->assertArrayNotHasKey('wcdp_analytics_notice', WC_Admin_Notices::$notices);
	}

	public function test_warning_is_not_added_outside_admin(): void
	{
		$GLOBALS['wcdp_test_is_admin']         = false;
		$GLOBALS['wcdp_test_current_user_can'] = true;
		wcdp_test_set_option('woocommerce_analytics_enabled', 'no');
		$_GET['page'] = 'wc-settings';

		$this->progress()->maybe_show_analytics_warning();

		$this->assertArrayNotHasKey('wcdp_analytics_notice', WC_Admin_Notices::$notices);
	}
}
