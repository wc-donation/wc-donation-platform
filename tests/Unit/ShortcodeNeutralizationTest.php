<?php
/**
 * Tests for shortcode neutralization in donation form output.
 *
 * Block render callbacks run inside do_blocks() on the_content (priority 9),
 * before do_shortcode() (priority 11). Visitor-submitted text echoed back in
 * WooCommerce notices must therefore not be able to execute shortcodes.
 *
 * @package WC_Donation_Platform\Tests
 */

class ShortcodeNeutralizationTest extends WCDP_TestCase
{
	/**
	 * Register a marker shortcode that behaves like the one used in the
	 * proof of concept for the reported vulnerability.
	 */
	private function register_marker_shortcode(): void
	{
		$GLOBALS['shortcode_tags'] = array(
			'case115_marker' => static function ($atts = array(), $content = '', $tag = '') {
				return 'CASE115_OUTPUT';
			},
		);
	}

	/**
	 * The WooCommerce error notice shown after a failed login attempt, with
	 * the visitor-submitted username injected as a shortcode.
	 */
	private function notice_with_shortcode(): string
	{
		return '<ul class="woocommerce-error" role="alert"><li>'
			. 'The username <strong>[case115_marker run=TEST b=two]</strong> is not registered on this site. '
			. 'If you are unsure of your username, try your email address instead.</li></ul>';
	}

	public function test_unneutralized_notice_executes_shortcode_via_do_shortcode(): void
	{
		$this->register_marker_shortcode();

		$rendered = do_shortcode($this->notice_with_shortcode());

		$this->assertStringContainsString('CASE115_OUTPUT', $rendered);
		$this->assertNotEmpty(WCDP_Test_Shortcode_Helpers::$executed);
		$this->assertSame(array('run' => 'TEST', 'b' => 'two'), WCDP_Test_Shortcode_Helpers::$executed[0]['atts']);
	}

	public function test_neutralize_shortcodes_escapes_visitor_shortcode_in_notice(): void
	{
		$this->register_marker_shortcode();

		$neutralized = WCDP_Form::neutralize_shortcodes($this->notice_with_shortcode());

		$this->assertStringContainsString('<strong>&#91;case115_marker run=TEST b=two&#93;</strong>', $neutralized);

		// The neutralized output must survive do_shortcode() without executing anything.
		$rendered = do_shortcode($neutralized);
		$this->assertEmpty(WCDP_Test_Shortcode_Helpers::$executed);
		$this->assertStringNotContainsString('CASE115_OUTPUT', $rendered);
	}

	public function test_neutralize_shortcodes_escapes_enclosing_shortcode(): void
	{
		$this->register_marker_shortcode();

		$neutralized = WCDP_Form::neutralize_shortcodes(
			'<p>The username [case115_marker run=TEST]inner text[/case115_marker] is not registered.</p>'
		);

		$this->assertSame(
			'<p>The username &#91;case115_marker run=TEST&#93;inner text&#91;/case115_marker&#93; is not registered.</p>',
			$neutralized
		);
		$this->assertEmpty(WCDP_Test_Shortcode_Helpers::$executed);
	}

	public function test_neutralize_shortcodes_leaves_unregistered_tags_untouched(): void
	{
		$this->register_marker_shortcode();

		$html = 'The username [zz_case115_marker run=TEST b=two] is not registered.';

		$this->assertSame($html, WCDP_Form::neutralize_shortcodes($html));
	}

	public function test_neutralize_shortcodes_preserves_brackets_outside_shortcode_patterns(): void
	{
		$this->register_marker_shortcode();

		$html = '<form data-product_variations="[{"attributes":{"size":"large"}}]" data-step="2">[not_a_registered_tag]</form>';

		$this->assertSame($html, WCDP_Form::neutralize_shortcodes($html));
	}

	public function test_neutralize_shortcodes_returns_input_unchanged_without_registered_shortcodes(): void
	{
		$html = 'The username [case115_marker run=TEST b=two] is not registered.';

		$this->assertSame($html, WCDP_Form::neutralize_shortcodes($html));
		$this->assertSame('', WCDP_Form::neutralize_shortcodes(''));
	}

	public function test_neutralize_shortcodes_handles_non_string_input(): void
	{
		$this->assertNull(WCDP_Form::neutralize_shortcodes(null));
		$this->assertSame(array(), WCDP_Form::neutralize_shortcodes(array()));
	}

	public function test_do_action_neutralized_prints_neutralized_action_output(): void
	{
		$this->register_marker_shortcode();
		$checkout = new stdClass();

		add_action(
			'woocommerce_before_checkout_form',
			static function ($passed_checkout) use ($checkout) {
				if ($passed_checkout !== $checkout) {
					throw new RuntimeException('Action arguments were not forwarded.');
				}
				echo '<ul class="woocommerce-error" role="alert"><li>The username <strong>[case115_marker run=TEST b=two]</strong> is not registered on this site.</li></ul>';
			}
		);

		$this->expectOutputString(
			'<ul class="woocommerce-error" role="alert"><li>The username <strong>&#91;case115_marker run=TEST b=two&#93;</strong> is not registered on this site.</li></ul>'
		);

		WCDP_Form::do_action_neutralized('woocommerce_before_checkout_form', $checkout);

		// The printed action output must not execute shortcodes.
		$this->assertEmpty(WCDP_Test_Shortcode_Helpers::$executed);
	}

	public function test_do_action_neutralized_prints_action_output_without_shortcodes_unchanged(): void
	{
		add_action(
			'woocommerce_before_checkout_form',
			static function () {
				echo '<div class="woocommerce-info">Hello donor!</div>';
			}
		);

		$this->expectOutputString('<div class="woocommerce-info">Hello donor!</div>');

		WCDP_Form::do_action_neutralized('woocommerce_before_checkout_form');
	}

	public function test_render_block_delegates_to_shortcode_callback(): void
	{
		$this->assertSame(
			'Invalid shortcode attribute: "id"',
			WCDP_Form::render_block(array('id' => 0))
		);
		$this->assertSame(
			'Invalid shortcode attribute: "id"',
			WCDP_Form::render_block('invalid attributes')
		);
	}
}
