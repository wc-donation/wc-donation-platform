<?php
/**
 * Tests for the shared settings navigation module.
 *
 * @package WC_Donation_Platform\Tests
 */

class SettingsNavigationTest extends WCDP_TestCase
{
	public function test_tabs_keep_registration_order(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('general', 'General');
		$navigation->register_tab('fee-recovery', 'Fee Recovery');
		$navigation->register_tab('design', 'Design');

		$this->assertSame(
			array(
				'general' => 'General',
				'fee-recovery' => 'Fee Recovery',
				'design' => 'Design',
			),
			$navigation->get_sections()
		);
	}

	public function test_priority_changes_order_before_registration_order(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('general', 'General');
		$navigation->register_tab('priority', 'Priority', null, array('priority' => 5));

		$this->assertSame(array('priority', 'general'), array_keys($navigation->get_sections()));
	}

	public function test_register_tab_sanitizes_and_ignores_empty_identifiers(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('My Tab', 'My Tab');
		$navigation->register_tab('', 'Empty');

		$this->assertSame(array('mytab' => 'My Tab'), $navigation->get_sections());
	}

	public function test_current_tab_defaults_to_first_registered_tab(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('general', 'General');
		$navigation->register_tab('design', 'Design');

		$this->assertSame('general', $navigation->get_current_tab());
	}

	public function test_current_tab_uses_requested_section(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('general', 'General');
		$navigation->register_tab('design', 'Design');
		$_GET['section'] = 'design';

		$this->assertSame('design', $navigation->get_current_tab());
	}

	public function test_current_tab_falls_back_for_unknown_section(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('general', 'General');
		$_GET['section'] = 'missing';

		$this->assertSame('general', $navigation->get_current_tab());
	}

	public function test_get_tab_settings_invokes_callback(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('general', 'General', static function (array $settings) {
			return array_merge($settings, array(array('id' => 'example')));
		});

		$this->assertSame(array(array('id' => 'example')), $navigation->get_tab_settings('general'));
	}

	public function test_get_tab_settings_returns_empty_array_for_unknown_or_null_callback(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('general', 'General');

		$this->assertSame(array(), $navigation->get_tab_settings('general'));
		$this->assertSame(array(), $navigation->get_tab_settings('missing'));
	}

	public function test_get_url_contains_section(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('fee-recovery', 'Fee Recovery');

		$url = $navigation->get_url('fee-recovery');

		$this->assertStringContainsString('page=wc-settings', $url);
		$this->assertStringContainsString('tab=wc-donation-platform', $url);
		$this->assertStringContainsString('section=fee-recovery', $url);
	}

	public function test_render_outputs_navigation_and_active_tab(): void
	{
		$navigation = WCDP_Settings_Navigation::instance();
		$navigation->register_tab('general', 'General');
		$navigation->register_tab('design', 'Design');

		ob_start();
		$navigation->render('design');
		$navigation->close();
		$output = ob_get_clean();

		$this->assertStringContainsString('wcdp-settings-layout', $output);
		$this->assertStringContainsString('wcdp-settings-navigation', $output);
		$this->assertStringContainsString('wcdp-settings-navigation__link is-active', $output);
		$this->assertStringContainsString('section=design', $output);
		$this->assertStringContainsString('wcdp-settings-content', $output);
	}
}
