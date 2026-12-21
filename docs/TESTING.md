# Unit Tests (Base Plugin)

This directory contains a self-contained PHPUnit suite for the non-WooCommerce
specific and near-pure code paths of `wc-donation-platform`. It is meant to catch
regressions in validation, sanitization, template precedence, and the small
helper functions that are easy to break while refactoring.

The suite runs **without a WordPress installation, database, or WooCommerce
server**. WordPress and WooCommerce APIs are provided by lightweight stubs in
[`wp-stubs.php`](wp-stubs.php), so tests are fast and deterministic. This is a
unit suite, not an integration or end-to-end suite.

## Requirements

- PHP 8.1+ (the suite is developed against PHP 8.3)
- Composer 2

## Run the suite

```bash
cd tests
composer install
composer test
```

`composer test` is a shortcut for `vendor/bin/phpunit`. You can also run a single
file or filter:

```bash
vendor/bin/phpunit Unit/FormAmountTest.php
vendor/bin/phpunit --filter test_minimum_boundary_is_accepted
```

The test tooling lives in `tests/composer.json` with its own `tests/vendor/`
directory, so the plugin's production `vendor/` (used for PHPCS) is untouched.

## Layout

```
tests/
├── bootstrap.php      # Defines plugin constants and loads classes under test
├── wp-stubs.php       # Minimal WordPress/WooCommerce API stubs
├── TestCase.php       # Base test case; resets global stub state per test
├── phpunit.xml.dist   # PHPUnit configuration
└── Unit/
    ├── CartOrderDetectionTest.php
    ├── DonationUpsellsCalcTest.php
    ├── DonationUpsellsTypesTest.php
    ├── ExpressCheckoutTest.php
    ├── FeeRecoveryTest.php
    ├── FormAmountTest.php
    ├── FormCheckoutCalculationTest.php
    ├── FormDefaultPriceTest.php
    ├── FormFieldsetTest.php
    ├── FormRenderTest.php
    ├── FormSourceTest.php
    ├── HooksContextTest.php
    ├── HooksTemplateTest.php
    ├── IntegratorTest.php
    ├── LeaderboardTest.php
    ├── ProductSettingsTest.php
    ├── ProgressAnalyticsWarningTest.php
    ├── ProgressTimeTest.php
    ├── SettingsNavigationTest.php
    ├── ShortcodeNeutralizationTest.php
    ├── SubscriptionsTest.php
    └── SubscriptionsForWooCommerceTest.php
```

## What is covered

| Area | Test file | Behavior checked |
| --- | --- | --- |
| Donation amount validation | `FormAmountTest.php` | Min/max bounds, rounding to price decimals, filters, rejection of malformed input |
| Tracking source sanitization | `FormSourceTest.php` | Lowercasing, character filtering, length cap, non-scalar input |
| Cart / order detection | `CartOrderDetectionTest.php` | `is_donable`-based cart and order checks |
| Template precedence | `HooksTemplateTest.php` | Explicit theme overrides, plugin/theme/theme_force modes, single-product exception |
| Progress formatting | `ProgressTimeTest.php` | "to go" vs "ended ... ago" output |
| Donation upsell types | `DonationUpsellsTypesTest.php` | Type registry, price-decimal step, filter extension |
| Payment-gateway integrator | `IntegratorTest.php` | Tiny-cart-total and needs-payment guards |
| Fieldset rendering | `FormFieldsetTest.php` | Markup, ids, `required` behavior, checked state |
| Default price | `FormDefaultPriceTest.php` | Simple vs variable product price resolution |
| Checkout calculation | `FormCheckoutCalculationTest.php` | Nonce acceptance/bypass, rejection, malformed product IDs, test request-state isolation |
| Product donation settings | `ProductSettingsTest.php` | Layout and amount selection, amount sorting, fundraising metadata, nonce and capability checks when saving donable state |
| Subscriptions for WooCommerce | `SubscriptionsForWooCommerceTest.php` | Recurring-price validation, cart price, subscription template selection and theme override preservation |
| Express checkout | `ExpressCheckoutTest.php` | Donation-only price overrides, parent variation donation products, and malformed amount rejection |
| Shortcode neutralization | `ShortcodeNeutralizationTest.php` | Escaping of registered shortcode brackets in donation form output, unregistered tags and JSON attributes left untouched, neutralized `woocommerce_before_checkout_form` action output, block render callback delegation |
| WooCommerce Subscriptions | `SubscriptionsTest.php` | One-time vs recurring donation detection, parent product handling, switching restrictions, and donor-facing labels |

## How the stubs work

`wp-stubs.php` provides in-memory implementations of the WordPress functions the
tested code calls (`get_option`, `get_post_meta`, `apply_filters`, `sanitize_key`,
`esc_*`, `wp_json_encode`, …) plus tiny `WC_Product`, `WC_Order` and cart objects.
Every stub is guarded by `function_exists()` / `class_exists()`, so the file can
also be loaded next to a real WordPress bootstrap later.

`WCDP_TestCase::setUp()` calls `wcdp_test_reset()` before every test, so options,
post meta, filters, transients, cookies and request superglobals never leak between tests. Helpers such
as `wcdp_test_set_option()`, `wcdp_test_set_post_meta()` and
`wcdp_test_set_cart()` keep tests short.

Because the stubs intentionally approximate WordPress, they are not suitable for
asserting exact HTML output of full templates or real database queries. For those,
prefer a WordPress integration test suite against a real test database.

## Adding a test

1. Add a `*Test.php` file under `Unit/` extending `WCDP_TestCase`.
2. Use the `wcdp_test_*` helpers to arrange state.
3. Use `$this->invoke()` to exercise private helpers, and
   `$this->instance_without_constructor()` when a constructor registers hooks you
   do not want to run.
4. Run `composer test` before committing.

## CI

To run the suite in GitHub Actions, add a job that installs the test tooling and
executes PHPUnit:

```yaml
  phpunit:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          coverage: none
      - working-directory: tests
        run: composer install --no-interaction
      - working-directory: tests
        run: composer test
```

## End-to-end tests

Browser-level tests live in `e2e/` and run the real plugin in WordPress +
WooCommerce via Docker and Playwright. They cover settings screens, product
creation and `_donable`, form styles/designs, amount layouts, fee recovery,
upsells, checkout, progress bars, leaderboards, and compatibility mode.

```bash
pnpm install
pnpm exec playwright install chromium
pnpm e2e:setup      # start WordPress + WooCommerce and seed fixtures
pnpm test:e2e       # run the whole suite
pnpm test:e2e:ui    # interactive UI mode
pnpm e2e:reset      # wipe volumes and re-seed
```

See [`e2e/README.md`](../e2e/README.md) for environment variables, fixtures,
debugging, and CI details. The GitHub Actions workflow runs this suite in the
`e2e` job.
