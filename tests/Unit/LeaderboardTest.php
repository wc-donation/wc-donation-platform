<?php
/**
 * Tests for leaderboard rendering and input parsing.
 *
 * @package WC_Donation_Platform\Tests
 */

class LeaderboardTest extends WCDP_TestCase
{
	private function leaderboard()
	{
		return $this->instance_without_constructor('WCDP_Leaderboard');
	}

	private function configure_leaderboard(): void
	{
		wcdp_test_set_option('wcdp_enable_checkout_checkbox', 'no');
		wcdp_test_set_option('wcdp_lb_title', '{firstname} from {country}');
		wcdp_test_set_option('wcdp_lb_subtitle', '');
	}

	private function donation(array $overrides = array()): array
	{
		return array_merge(
			array(
				'date'         => time() - 3600,
				'first'        => 'Jane',
				'last'         => 'Doe',
				'co'           => '',
				'city'         => 'Berlin',
				'country'      => 'DE',
				'zip'          => '10115',
				'total'        => 10.0,
				'cy'           => 'EUR',
				'cmnt'         => '',
				'chk'          => 0,
				'product_name' => 'Clean Water',
			),
			$overrides
		);
	}

	public function test_known_country_code_is_rendered_as_name(): void
	{
		$this->configure_leaderboard();
		$html = $this->leaderboard()->generate_leaderboard(
			array($this->donation(array('country' => 'DE'))),
			1,
			-1,
			'Show more',
			'No donation data to display.'
		);

		$this->assertStringContainsString('Germany', $html);
	}

	public function test_unknown_country_code_falls_back_without_warning(): void
	{
		$this->configure_leaderboard();
		set_error_handler(static function ($errno, $errstr) {
			throw new RuntimeException($errstr);
		});

		try {
			$html = $this->leaderboard()->generate_leaderboard(
				array($this->donation(array('country' => 'XX'))),
				1,
				-1,
				'Show more',
				'No donation data to display.'
			);
		} finally {
			restore_error_handler();
		}

		$this->assertStringContainsString('XX', $html);
	}

	public function test_empty_country_code_does_not_warn(): void
	{
		$this->configure_leaderboard();
		set_error_handler(static function ($errno, $errstr) {
			throw new RuntimeException($errstr);
		});

		try {
			$html = $this->leaderboard()->generate_leaderboard(
				array($this->donation(array('country' => ''))),
				1,
				-1,
				'Show more',
				'No donation data to display.'
			);
		} finally {
			restore_error_handler();
		}

		$this->assertStringContainsString('wcdp-leaderboard-country', $html);
	}

	public function test_fallback_returned_without_orders(): void
	{
		$html = $this->leaderboard()->generate_leaderboard(array(), 1, -1, 'Show more', 'Nothing here.');

		$this->assertSame('Nothing here.', $html);
	}

	public function test_parse_product_ids_all_keyword(): void
	{
		$this->assertSame(array(-1), $this->invoke($this->leaderboard(), 'parse_product_ids', array('-1')));
	}

	public function test_parse_product_ids_skips_non_numeric_entries(): void
	{
		$this->assertSame(array(5, 7), $this->invoke($this->leaderboard(), 'parse_product_ids', array('5,abc,7')));
	}

	public function test_parse_product_ids_dash_one_overrides_other_ids(): void
	{
		$this->assertSame(array(-1), $this->invoke($this->leaderboard(), 'parse_product_ids', array('5,-1')));
	}

	public function test_parse_product_ids_removes_duplicates(): void
	{
		$this->assertSame(array(5, 7), $this->invoke($this->leaderboard(), 'parse_product_ids', array('5,7,5')));
	}

	public function test_is_truthy_string_accepts_common_values(): void
	{
		$leaderboard = $this->leaderboard();

		$this->assertTrue($this->invoke($leaderboard, 'is_truthy_string', array('yes')));
		$this->assertTrue($this->invoke($leaderboard, 'is_truthy_string', array('1')));
		$this->assertTrue($this->invoke($leaderboard, 'is_truthy_string', array(true)));
		$this->assertFalse($this->invoke($leaderboard, 'is_truthy_string', array('no')));
		$this->assertFalse($this->invoke($leaderboard, 'is_truthy_string', array('')));
	}
}
