<?php
/**
 * Tests for the feedback, review and newsletter notices.
 *
 * @package WC_Donation_Platform\Tests
 */

class FeedbackTest extends WCDP_TestCase
{
	private function feedback(): WCDP_Feedback
	{
		return new WCDP_Feedback();
	}

	private function enable_notice_context(): void
	{
		$GLOBALS['wcdp_test_current_user_can'] = true;
		$GLOBALS['wcdp_test_current_user']     = (object) array(
			'first_name'   => 'Jane',
			'display_name' => 'jdoe',
			'user_email'   => 'jane@example.com',
		);
		$_GET['tab'] = 'wc-donation-platform';
	}

	public function test_notice_is_hidden_without_capability(): void
	{
		$this->enable_notice_context();
		$GLOBALS['wcdp_test_current_user_can'] = false;

		$this->assertFalse($this->invoke($this->feedback(), 'should_show_newsletter_notice'));
	}

	public function test_notice_is_shown_on_donation_settings_tab(): void
	{
		$this->enable_notice_context();

		$this->assertTrue($this->invoke($this->feedback(), 'should_show_newsletter_notice'));
	}

	public function test_notice_is_shown_on_order_edit_screen(): void
	{
		$this->enable_notice_context();
		unset($_GET['tab']);
		$_GET['page']   = 'wc-orders';
		$_GET['action'] = 'edit';

		$this->assertTrue($this->invoke($this->feedback(), 'should_show_newsletter_notice'));
	}

	public function test_notice_is_hidden_after_dismiss_link(): void
	{
		$this->enable_notice_context();
		$_GET['wc-hide-notice'] = 'wcdp_newsletter_notice';

		$this->assertFalse($this->invoke($this->feedback(), 'should_show_newsletter_notice'));
	}

	public function test_notice_is_hidden_on_unrelated_screen(): void
	{
		$this->enable_notice_context();
		unset($_GET['tab']);
		$_GET['page'] = 'edit.php';

		$this->assertFalse($this->invoke($this->feedback(), 'should_show_newsletter_notice'));
	}

	public function test_newsletter_notice_renders_user_details(): void
	{
		$this->enable_notice_context();

		ob_start();
		$this->feedback()->add_newsletter_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString('jane@example.com', $html);
		$this->assertStringContainsString('Jane', $html);
		$this->assertStringContainsString('listmonk.jonh.eu', $html);
	}

	public function test_newsletter_notice_respects_dismissed_meta(): void
	{
		$this->enable_notice_context();
		$GLOBALS['wcdp_test_user_meta'][1]['dismissed_wcdp_newsletter_notice_notice'] = 1;

		ob_start();
		$this->feedback()->add_newsletter_notice();
		$html = ob_get_clean();

		$this->assertSame('', $html);
	}

	public function test_review_notice_respects_dismissed_meta(): void
	{
		$this->enable_notice_context();
		$GLOBALS['wcdp_test_user_meta'][1]['dismissed_wcdp_review_notice_notice'] = 1;

		$this->feedback()->add_review_notice();

		$this->assertArrayNotHasKey('wcdp_review_notice', WC_Admin_Notices::$notices);
	}

	public function test_send_survey_data_rejects_invalid_nonce(): void
	{
		$this->enable_notice_context();
		$GLOBALS['wcdp_test_nonce_valid'] = false;
		$_GET['_wpnonce'] = 'invalid';

		try {
			$this->feedback()->send_survey_data();
			$this->fail('Expected the request to terminate');
		} catch (WCDP_Test_Terminated_Request $e) {
			$this->assertSame('die', $GLOBALS['wcdp_test_json_responses'][0]['type']);
		}

		$this->assertSame(array(), $GLOBALS['wcdp_test_remote_posts']);
		$this->assertArrayNotHasKey('wcdp_feedback_send', $GLOBALS['wcdp_test_transients']);
	}

	public function test_send_survey_data_posts_data_and_marks_survey_as_sent(): void
	{
		$this->enable_notice_context();
		$_GET['_wpnonce'] = 'valid';
		$_POST['type']    = 'wcdp_feedback_survey';

		try {
			$this->feedback()->send_survey_data();
			$this->fail('Expected the request to terminate');
		} catch (WCDP_Test_Terminated_Request $e) {
			// Expected.
		}

		$this->assertCount(1, $GLOBALS['wcdp_test_remote_posts']);
		$this->assertSame('https://www.wc-donation.com/wp-admin/admin-ajax.php', $GLOBALS['wcdp_test_remote_posts'][0]['url']);
		$this->assertTrue($GLOBALS['wcdp_test_transients']['wcdp_feedback_send'] ?? false);
	}

	public function test_send_survey_data_does_not_mark_deactivation_survey(): void
	{
		$this->enable_notice_context();
		$_GET['_wpnonce'] = 'valid';
		$_POST['type']    = 'wcdp_deactivation_survey';

		try {
			$this->feedback()->send_survey_data();
			$this->fail('Expected the request to terminate');
		} catch (WCDP_Test_Terminated_Request $e) {
			// Expected.
		}

		$this->assertCount(1, $GLOBALS['wcdp_test_remote_posts']);
		$this->assertArrayNotHasKey('wcdp_feedback_send', $GLOBALS['wcdp_test_transients']);
	}

	public function test_get_data_sanitizes_request_values(): void
	{
		$_POST['type']           = 'WCDP Feedback!<script>';
		$_POST['cause_id']       = 'Cause <b>42</b>';
		$_POST['cause_details']  = "Hello <b>World</b>\nSecond line";
		$_SERVER['SERVER_SOFTWARE'] = 'Apache/2.4';

		$data = $this->feedback()->get_data();

		$this->assertSame('wcdpfeedbackscript', $data['action']);
		$this->assertSame('causeb42b', $data['cause_id']);
		$this->assertSame("Hello World\nSecond line", $data['cause_details']);
		$this->assertSame('apache24', $data['server']);
		$this->assertSame('7.2', $data['wp_version']);
		$this->assertSame('WCDP Test Site', $data['name']);
		$this->assertSame('11.4.1', $data['mysql_version']);
	}

	public function test_get_plugins_splits_active_and_inactive_plugins(): void
	{
		wcdp_test_set_option('active_plugins', array('woocommerce/woocommerce.php'));

		$plugins = $this->feedback()->get_plugins();

		$this->assertSame(array('woocommerce/woocommerce.php/11.4.1'), $plugins['active']);
		$this->assertContains('akismet/akismet.php/5.0', $plugins['inactive']);
	}

	public function test_deactivation_survey_is_not_shown_when_already_sent(): void
	{
		$GLOBALS['wcdp_test_transients']['wcdp_feedback_send'] = true;

		ob_start();
		$this->feedback()->wcdp_add_feedback_survey();
		$html = ob_get_clean();

		$this->assertSame('', $html);
	}
}
