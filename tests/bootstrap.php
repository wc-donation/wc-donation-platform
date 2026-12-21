<?php
/**
 * PHPUnit bootstrap for the base plugin unit tests.
 *
 * @package WC_Donation_Platform\Tests
 */

define('WCDP_DIR', dirname(__DIR__) . '/');
define('WCDP_DIR_URL', 'https://example.test/wp-content/plugins/wc-donation-platform/');
define('WCDP_VERSION', 'test');

require_once __DIR__ . '/wp-stubs.php';
require_once __DIR__ . '/TestCase.php';

require_once WCDP_DIR . 'includes/class-wcdp-settings-navigation.php';
require_once WCDP_DIR . 'includes/class-wcdp-form.php';
require_once WCDP_DIR . 'includes/class-wcdp-hooks.php';
require_once WCDP_DIR . 'includes/class-wcdp-fee-recovery.php';
require_once WCDP_DIR . 'includes/class-wcdp-product-settings.php';
require_once WCDP_DIR . 'includes/class-wcdp-progress.php';
require_once WCDP_DIR . 'includes/class-wcdp-donation-upsells.php';
require_once WCDP_DIR . 'includes/class-wcdp_leaderboard.php';
require_once WCDP_DIR . 'includes/class-wcdp-general-settings.php';
require_once WCDP_DIR . 'includes/class-wcdp_feedback.php';
require_once WCDP_DIR . 'includes/integrations/class-wcdp-integrator.php';
require_once WCDP_DIR . 'includes/integrations/express-checkout/class-wcdp-express-checkout.php';
require_once WCDP_DIR . 'includes/integrations/woocommerce-subscriptions/class-wcdp-subscriptions.php';
require_once WCDP_DIR . 'includes/integrations/subscriptions-for-woocommerce/class-wcdp-subscriptions-for-woocommerce.php';
require_once WCDP_DIR . 'includes/integrations/polylang/class-wcdp-polylang.php';
require_once WCDP_DIR . 'includes/integrations/woocommerce-pdf-invoices-packing-slips/class-wcdp-pdf-Invoices.php';
