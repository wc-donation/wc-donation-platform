<?php
/**
 * Tests for tracking source sanitization.
 *
 * @package WC_Donation_Platform\Tests
 */

class FormSourceTest extends WCDP_TestCase
{
	public function test_source_is_lowercased(): void
	{
		$this->assertSame('newsletter', WCDP_Form::sanitize_source('Newsletter'));
	}

	public function test_source_keeps_allowed_characters(): void
	{
		$this->assertSame('abc-123_x', WCDP_Form::sanitize_source('ABC-123_x'));
	}

	public function test_source_removes_spaces_and_markup(): void
	{
		$this->assertSame('abc123', WCDP_Form::sanitize_source('ABC 123'));
		$this->assertSame('script', WCDP_Form::sanitize_source('</script>'));
	}

	public function test_empty_source_returns_empty_string(): void
	{
		$this->assertSame('', WCDP_Form::sanitize_source(''));
	}

	public function test_non_scalar_source_returns_empty_string(): void
	{
		$this->assertSame('', WCDP_Form::sanitize_source(array('newsletter')));
		$this->assertSame('', WCDP_Form::sanitize_source(null));
	}

	public function test_source_is_truncated_to_191_characters(): void
	{
		$source = WCDP_Form::sanitize_source(str_repeat('a', 250));
		$this->assertSame(191, strlen($source));
	}
}
