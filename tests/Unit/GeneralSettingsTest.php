<?php
/**
 * Tests for the WooCommerce settings tab and its section definitions.
 *
 * @package WC_Donation_Platform\Tests
 */

class GeneralSettingsTest extends WCDP_TestCase
{
	private function settings(): WCDP_General_Settings
	{
		return new WCDP_General_Settings();
	}

	private function option_ids(array $settings): array
	{
		return array_values(array_filter(array_map(static function ($setting) {
			return isset($setting['id']) && isset($setting['type']) && !in_array($setting['type'], array('title', 'sectionend'), true)
				? $setting['id']
				: null;
		}, $settings)));
	}

	public function test_settings_tab_is_appended_without_losing_existing_tabs(): void
	{
		$tabs = $this->settings()->add_settings_tab(array('general' => 'General'));

		$this->assertSame('General', $tabs['general']);
		$this->assertSame('Donations', $tabs['wc-donation-platform']);
	}

	public function test_register_settings_tabs_registers_all_sections(): void
	{
		$this->settings()->register_settings_tabs();

		$sections = WCDP_Settings_Navigation::instance()->get_sections();

		$this->assertSame(
			array('general', 'fee-recovery', 'donation-upsells', 'leaderboard', 'design'),
			array_keys($sections)
		);
	}

	public function test_get_sections_applies_both_filter_names(): void
	{
		add_filter('wcdp_settings_sections', static function (array $sections) {
			$sections['custom'] = 'Custom';
			return $sections;
		});
		add_filter('woocommerce_get_sections_wc-donation-platform', static function (array $sections) {
			$sections['woo'] = 'Woo';
			return $sections;
		});

		$sections = $this->settings()->get_sections();

		$this->assertArrayHasKey('custom', $sections);
		$this->assertArrayHasKey('woo', $sections);
	}

	public function test_general_settings_include_expected_options(): void
	{
		$ids = $this->option_ids($this->settings()->get_general_settings());

		foreach (array(
			'wcdp_multiple_in_cart',
			'wcdp_redirect_to_cart',
			'wcdp_contribution_title',
			'wcdp_choose_amount_title',
			'wcdp_min_amount',
			'wcdp_max_amount',
			'wcdp_max_range',
			'wcdp_disable_order_notes',
			'wcdp_compatibility_mode',
			'wcdp_branding',
		) as $id) {
			$this->assertContains($id, $ids, 'Missing general setting ' . $id);
		}
	}

	public function test_amount_field_step_follows_price_decimals(): void
	{
		$GLOBALS['wcdp_test_price_decimals'] = 0;

		$settings = $this->settings()->get_general_settings();
		$byId     = array();
		foreach ($settings as $setting) {
			if (isset($setting['id'])) {
				$byId[$setting['id']] = $setting;
			}
		}

		$this->assertEqualsWithDelta(1.0, $byId['wcdp_min_amount']['custom_attributes']['step'], 0.000001);
		$this->assertEqualsWithDelta(1.0, $byId['wcdp_min_amount']['custom_attributes']['min'], 0.000001);
	}

	public function test_all_section_builders_are_non_empty(): void
	{
		$settings = $this->settings();

		$this->assertNotEmpty($settings->get_fee_recovery_settings());
		$this->assertNotEmpty($settings->get_donation_upsells_settings());
		$this->assertNotEmpty($settings->get_leaderboard_settings());
		$this->assertNotEmpty($settings->get_design_settings());
	}

	public function test_get_settings_applies_section_filters(): void
	{
		$settings = $this->settings();
		$settings->register_settings_tabs();

		add_filter('wcdp-general-settings', static function (array $items) {
			$items[] = array('id' => 'from_specific_filter', 'type' => 'text');
			return $items;
		});
		add_filter('wcdp_section_settings', static function (array $items, $section) {
			if ('general' === $section) {
				$items[] = array('id' => 'from_generic_filter', 'type' => 'text');
			}
			return $items;
		}, 10, 2);

		$ids = $this->option_ids($settings->get_settings('general'));

		$this->assertContains('wcdp_min_amount', $ids);
		$this->assertContains('from_specific_filter', $ids);
		$this->assertContains('from_generic_filter', $ids);
	}

	public function test_settings_tab_renders_navigation_and_fields(): void
	{
		$settings = $this->settings();
		$settings->register_settings_tabs();
		$_GET['section'] = 'general';

		ob_start();
		$settings->settings_tab();
		$html = ob_get_clean();

		$this->assertStringContainsString('wcdp-settings-navigation', $html);
		$this->assertIsArray($GLOBALS['wcdp_test_admin_fields']);
		$this->assertContains('wcdp_min_amount', $this->option_ids($GLOBALS['wcdp_test_admin_fields']));
	}

	public function test_update_settings_parses_and_clamps_fee_recovery_values(): void
	{
		$settings = $this->settings();
		$settings->register_settings_tabs();
		$_GET['section'] = 'fee-recovery';

		$_POST['wcdp_fixed_cod']    = '2.5';
		$_POST['wcdp_variable_cod'] = '150';
		$_POST['wcdp_fixed_stripe'] = '-3';
		$_POST['wcdp_variable_stripe'] = 'abc';
		$_POST['wcdp_fixed_unknown'] = '9';

		$settings->update_settings();

		$values = json_decode(get_option('wcdp_fee_recovery_values'), true);

		$this->assertEqualsWithDelta(2.5, $values['cod']['fixed'], 0.0001);
		$this->assertEqualsWithDelta(100.0, $values['cod']['variable'], 0.0001);
		$this->assertSame(0, $values['stripe']['fixed']);
		$this->assertSame(0, $values['stripe']['variable']);
		$this->assertArrayNotHasKey('unknown', $values);
	}

	public function test_update_settings_disables_product_block_editor(): void
	{
		$settings = $this->settings();
		$settings->register_settings_tabs();
		$_GET['section'] = 'general';

		$settings->update_settings();

		$this->assertSame('no', get_option('woocommerce_feature_product_block_editor_enabled'));
	}

	public function test_ajax_clear_cache_requires_capability(): void
	{
		$GLOBALS['wcdp_test_current_user_can'] = false;

		try {
			$this->settings()->ajax_clear_cache();
			$this->fail('Expected the request to terminate');
		} catch (WCDP_Test_Terminated_Request $e) {
			$this->assertSame(
				array(array('type' => 'error', 'payload' => 'Permission denied.')),
				$GLOBALS['wcdp_test_json_responses']
			);
		}
	}

	public function test_ajax_clear_cache_requires_valid_nonce(): void
	{
		$GLOBALS['wcdp_test_nonce_valid'] = false;
		$_POST['nonce'] = 'invalid';

		try {
			$this->settings()->ajax_clear_cache();
			$this->fail('Expected the request to terminate');
		} catch (WCDP_Test_Terminated_Request $e) {
			$this->assertSame('error', $GLOBALS['wcdp_test_json_responses'][0]['type']);
			$this->assertSame('Invalid request.', $GLOBALS['wcdp_test_json_responses'][0]['payload']);
		}
	}

	public function test_ajax_clear_cache_success_clears_cached_data(): void
	{
		$product = wcdp_test_make_product(array('id' => 10));
		$GLOBALS['wcdp_test_products'][10] = $product;
		wcdp_test_set_post_meta(10, 'wcdp_total_revenue', array('revenue' => 10, 'time' => time()));
		$GLOBALS['wcdp_test_transients']['wcdp_order_counter_10'] = 5;
		wcdp_test_set_option('wcdp_transient_cache_keys', array('wcdp_lb_key' => time()));
		wcdp_test_set_option('wcdp_source_report_cache_keys', array('wcdp_progress_key' => time()));
		$GLOBALS['wcdp_test_transients']['wcdp_lb_key'] = 'cached';
		$GLOBALS['wcdp_test_transients']['wcdp_progress_key'] = 'cached';

		try {
			$this->settings()->ajax_clear_cache();
			$this->fail('Expected the request to terminate');
		} catch (WCDP_Test_Terminated_Request $e) {
			$this->assertSame('success', $GLOBALS['wcdp_test_json_responses'][0]['type']);
		}

		$this->assertArrayNotHasKey('wcdp_total_revenue', $GLOBALS['wcdp_test_post_meta'][10] ?? array());
		$this->assertArrayNotHasKey('wcdp_order_counter_10', $GLOBALS['wcdp_test_transients']);
		$this->assertArrayNotHasKey('wcdp_lb_key', $GLOBALS['wcdp_test_transients']);
		$this->assertArrayNotHasKey('wcdp_progress_key', $GLOBALS['wcdp_test_transients']);
		$this->assertFalse(get_option('wcdp_transient_cache_keys', false));
		$this->assertFalse(get_option('wcdp_source_report_cache_keys', false));
	}

	public function test_privacy_policy_content_is_registered_and_filterable(): void
	{
		add_filter('wcdp_privacy_policy_content', static function ($content) {
			return $content . '<p>extra</p>';
		});

		$this->settings()->suggest_privacy_policy_content();

		$this->assertCount(1, $GLOBALS['wcdp_test_privacy_policy']);
		$this->assertSame('Donation Platform for WooCommerce', $GLOBALS['wcdp_test_privacy_policy'][0]['plugin']);
		$this->assertStringContainsString('extra', $GLOBALS['wcdp_test_privacy_policy'][0]['text']);
		$this->assertStringNotContainsString('<script>', $GLOBALS['wcdp_test_privacy_policy'][0]['text']);
	}

	public function test_plugin_update_appends_branding_to_woocommerce_footer(): void
	{
		wcdp_test_set_option('woocommerce_email_footer_text', '{site_title} &mdash; Built with {WooCommerce}');

		$this->settings()->on_plugin_update(null, array(
			'action'  => 'update',
			'type'    => 'plugin',
			'plugins' => array('woocommerce/woocommerce.php'),
		));

		$this->assertStringContainsString(
			'Donation Platform for WooCommerce',
			get_option('woocommerce_email_footer_text')
		);
	}

	public function test_plugin_update_does_not_touch_custom_footer(): void
	{
		wcdp_test_set_option('woocommerce_email_footer_text', 'My custom footer');

		$this->settings()->on_plugin_update(null, array(
			'action'  => 'update',
			'type'    => 'plugin',
			'plugins' => array('woocommerce/woocommerce.php'),
		));

		$this->assertSame('My custom footer', get_option('woocommerce_email_footer_text'));
	}

	public function test_plugin_update_ignores_unrelated_plugins(): void
	{
		wcdp_test_set_option('woocommerce_email_footer_text', '{site_title} &mdash; Built with {WooCommerce}');

		$this->settings()->on_plugin_update(null, array(
			'action'  => 'update',
			'type'    => 'plugin',
			'plugins' => array('akismet/akismet.php'),
		));

		$this->assertSame('{site_title} &mdash; Built with {WooCommerce}', get_option('woocommerce_email_footer_text'));
	}

	public function test_clear_cache_button_and_leaderboard_script_render_markup(): void
	{
		ob_start();
		$this->settings()->js_clear_cache();
		$clear_cache = ob_get_clean();

		ob_start();
		$this->settings()->leaderboard_js();
		$leaderboard = ob_get_clean();

		$this->assertStringContainsString('wcdp-clear-cache-btn', $clear_cache);
		$this->assertStringContainsString('wcdp_clear_cache', $clear_cache);
		$this->assertStringContainsString('wcdp_enable_checkout_checkbox', $leaderboard);
	}
}
