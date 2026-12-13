<?php
/**
 * Tests for template override precedence.
 *
 * @package WC_Donation_Platform\Tests
 */

class HooksTemplateTest extends WCDP_TestCase
{
	private const PLUGIN_TEMPLATE = '/plugin/includes/wc-templates/checkout/form-checkout.php';

	public function test_explicit_theme_override_wins(): void
	{
		$GLOBALS['wcdp_test_theme_templates']['wc-donation-platform/woocommerce/checkout/form-checkout.php'] = '/theme/wc-donation-platform/woocommerce/checkout/form-checkout.php';

		$resolved = WCDP_Hooks::resolve_template_precedence(
			'/theme/woocommerce/checkout/form-checkout.php',
			self::PLUGIN_TEMPLATE,
			'checkout/form-checkout.php'
		);

		$this->assertSame('/theme/wc-donation-platform/woocommerce/checkout/form-checkout.php', $resolved);
	}

	public function test_plugin_template_wins_over_generic_theme_override_by_default(): void
	{
		$resolved = WCDP_Hooks::resolve_template_precedence(
			'/tmp/theme/woocommerce/checkout/form-checkout.php',
			self::PLUGIN_TEMPLATE,
			'checkout/form-checkout.php'
		);

		$this->assertSame(self::PLUGIN_TEMPLATE, $resolved);
	}

	public function test_theme_mode_prefers_theme_override(): void
	{
		add_filter('wcdp_template_override_precedence', static function () {
			return 'theme';
		}, 10, 5);

		$theme_template = '/tmp/theme/woocommerce/checkout/form-checkout.php';
		$resolved       = WCDP_Hooks::resolve_template_precedence(
			$theme_template,
			self::PLUGIN_TEMPLATE,
			'checkout/form-checkout.php'
		);

		$this->assertSame($theme_template, $resolved);
	}

	public function test_theme_mode_keeps_plugin_template_for_single_product(): void
	{
		add_filter('wcdp_template_override_precedence', static function () {
			return 'theme';
		}, 10, 5);

		$resolved = WCDP_Hooks::resolve_template_precedence(
			'/tmp/theme/woocommerce/single-product/price.php',
			self::PLUGIN_TEMPLATE,
			'single-product/price.php'
		);

		$this->assertSame(self::PLUGIN_TEMPLATE, $resolved);
	}

	public function test_theme_force_mode_always_prefers_theme(): void
	{
		add_filter('wcdp_template_override_precedence', static function () {
			return 'theme_force';
		}, 10, 5);

		$theme_template = '/tmp/theme/woocommerce/single-product/price.php';
		$resolved       = WCDP_Hooks::resolve_template_precedence(
			$theme_template,
			self::PLUGIN_TEMPLATE,
			'single-product/price.php'
		);

		$this->assertSame($theme_template, $resolved);
	}

	public function test_no_theme_override_returns_plugin_template(): void
	{
		$resolved = WCDP_Hooks::resolve_template_precedence(
			'/woocommerce/templates/checkout/form-checkout.php',
			self::PLUGIN_TEMPLATE,
			'checkout/form-checkout.php'
		);

		$this->assertSame(self::PLUGIN_TEMPLATE, $resolved);
	}

	public function test_locate_theme_override_returns_empty_when_missing(): void
	{
		$this->assertSame('', WCDP_Hooks::locate_theme_override('woocommerce', 'checkout/form-checkout.php'));
	}

	public function test_locate_theme_override_returns_registered_template(): void
	{
		$GLOBALS['wcdp_test_theme_templates']['wc-donation-platform/woocommerce/mail.php'] = '/theme/wc-donation-platform/woocommerce/mail.php';

		$this->assertSame('/theme/wc-donation-platform/woocommerce/mail.php', WCDP_Hooks::locate_theme_override('woocommerce', 'mail.php'));
	}
}
