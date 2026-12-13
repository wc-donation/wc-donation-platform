<?php
/**
 * Tests for progress/deadline human time formatting.
 *
 * @package WC_Donation_Platform\Tests
 */

class ProgressTimeTest extends WCDP_TestCase
{
	public function test_future_deadline_reports_time_to_go(): void
	{
		$output = WCDP_Progress::get_human_time_diff('+1 day');

		$this->assertStringContainsString('to go', $output);
		$this->assertStringContainsString('wcdp-emphasized', $output);
		$this->assertStringNotContainsString('ended', $output);
	}

	public function test_past_deadline_reports_ended(): void
	{
		$output = WCDP_Progress::get_human_time_diff('-1 day');

		$this->assertStringContainsString('ended', $output);
		$this->assertStringContainsString('ago', $output);
		$this->assertStringNotContainsString('to go', $output);
	}
}
