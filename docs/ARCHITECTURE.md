# Base Plugin Architecture

## Responsibility

`wc-donation-platform` is a WordPress donation plugin. It turns WooCommerce products
marked as donable into donation flows and keeps the donation behavior inside
WooCommerce's product, cart, checkout, order, settings, and account systems.

## Bootstrap and lifecycle

The entry point is [`wc-donation-platform.php`](../wc-donation-platform.php).
It defines `WCDP_DIR`, checks that WooCommerce is active and meets the minimum
version, includes the core classes, and instantiates them on `plugins_loaded`.
The bootstrap also declares WooCommerce feature compatibility.

Core classes are intentionally small, hook-driven services:

- [`class-wcdp-form.php`](../includes/class-wcdp-form.php) registers the
  `[wcdp_donation_form]` shortcode, the Gutenberg block, frontend assets, AJAX
  donation calculation, and form rendering.
- [`class-wcdp-product-settings.php`](../includes/class-wcdp-product-settings.php)
  adds donation/product metadata and product editor settings.
- [`class-wcdp-hooks.php`](../includes/class-wcdp-hooks.php) adapts WooCommerce
  frontend, cart, checkout, account, and order behavior for donations.
- [`class-wcdp-general-settings.php`](../includes/class-wcdp-general-settings.php)
  owns the WooCommerce settings tab and base settings sections.
- [`class-wcdp-settings-navigation.php`](../includes/class-wcdp-settings-navigation.php)
  is the shared vertical settings navigation. It owns the tab registry,
  renders the navigation and layout wrapper, resolves the active section from
  the `section` query arg, and enqueues `assets/css/wcdp-admin.css`. Add-ons
  register their own tabs through `WCDP_Settings_Navigation::instance()->register_tab()`.
- `class-wcdp-fee-recovery.php` and `class-wcdp-donation-upsells.php` add
  optional cart fees and checkout upsells.
- `class-wcdp-progress.php` and `class-wcdp_leaderboard.php` provide reporting
  shortcodes and donor-facing progress/leaderboard behavior.
- [`class-wcdp-integrator.php`](../includes/integrations/class-wcdp-integrator.php)
  is the integration seam for third-party extensions.

## Donation flow

1. An administrator marks a WooCommerce product as donable.
2. A shortcode, block or product template calls
   `WCDP_Form::render_donation_form()`.
3. The form validates the product, renders templates from
   `includes/templates/`, and enqueues the base assets.
4. AJAX or checkout handlers calculate the donation and add/update WooCommerce
   cart contents.
5. Normal WooCommerce checkout creates the order; base hooks add donation
   metadata and adjust donor-facing behavior.
6. Progress and leaderboard components read WooCommerce products/orders and
   maintain their own caches where needed.

The form is the main extension surface. Prefer existing `wcdp_*` actions and
filters over changing template output. Pro uses hooks such as
`wcdp_after_step_amount`, `wcdp_enqueue_scripts`, and settings filters.

## Overlay steps

The `wcdp_overlay_steps` action renders feature-owned step content in the
donation form. Its arguments are the product ID, rendering context, and whether
the form is a popup. Mark each step element with `.wcdp-overlay-step` and use
`window.WCDPOverlaySteps.show(form, element)` / `hide(form, element)` to switch
between the donation form and that step. Step elements should be initially
hidden. A feature can intercept popup closing with the cancelable
`wcdp_before_popup_close` event. The core API also exposes `closePopup(form)`
for a step action that should dismiss the popup, and `submitStep(form, step)`
to submit a step through the normal validation, extension hooks, and AJAX flow.

Overlay steps should own their content and actions; the shared core API owns
visibility, focus restoration, popup-close interception, and the common
display lifecycle. The core API prepends a back button (matching the style 6
back control) to every shown overlay step; its only action is to hide that step
and return to the donation form. Set `data-wcdp-overlay-step-no-back` on a step
to suppress the button.

## Templates and assets

- PHP templates live under `includes/templates/` and are loaded with
  `wc_get_template()` using `WCDP_DIR`.
- Frontend source assets are in `assets/js/` and `assets/css/`; compiled block
  output is in `build/`.
- `assets/blueprints/blueprint.json` describes the block blueprint.
- Keep user-visible strings translatable with the `wc-donation-platform`
  domain.

## Shortcode neutralization

WordPress renders blocks in `do_blocks()` on `the_content` at priority 9 and
runs `do_shortcode()` at priority 11, so HTML returned by a block render
callback is scanned for shortcodes. The donation form block therefore uses
the dedicated `WCDP_Form::render_block()` callback, which neutralizes
registered shortcode brackets in the form output with
`WCDP_Form::neutralize_shortcodes()`. Visitor-influenced action output that is
printed inside the form markup (WooCommerce notices and the checkout login
form on `woocommerce_before_checkout_form`) is neutralized the same way through
`WCDP_Form::do_action_neutralized()` in the style templates. Never print
WooCommerce notices or other visitor-controlled text inside block output
without neutralizing shortcode brackets.

## Change guidance

- Preserve product meta and shortcode compatibility.
- Treat cart/checkout/order changes as behavior-sensitive: validate with both a
  simple donation and a recurring/subscription product when applicable.
- Review [`README.md`](../README.md) and the existing public documentation
  before changing user-facing behavior.
- Security is very important for the plugin author: make sure to code securely and always sanitize data properly.

## Testing

Unit tests live in [`tests/`](../tests/) and run without WordPress or a database
using lightweight API stubs. They cover validation, sanitization, template
precedence and small helper functions. See [`TESTING.md`](TESTING.md) for how to
run the suite and what it covers.
