# End-to-end tests (Playwright + Docker)

This suite runs the real plugin inside WordPress + WooCommerce and drives a real
browser with [Playwright](https://playwright.dev/). It complements the PHP unit
tests in `tests/` and the existing `docs/TESTING.md` guide.

The stack is intentionally pinned so results are reproducible:

- WordPress `6.8.2`
- WooCommerce `9.9.5`
- PHP `8.3`
- MariaDB `11.4`
- Chromium via Playwright

## Quick start

```bash
# Install JS dependencies and the Chromium browser once
pnpm install
pnpm exec playwright install chromium

# Start WordPress, install WooCommerce, activate WCDP, seed fixtures
pnpm e2e:setup

# Run the suite
pnpm test:e2e
```

`pnpm test:e2e` runs `e2e/bin/setup.sh` automatically unless
`E2E_SKIP_SETUP=1` is set. Useful commands:

```bash
pnpm test:e2e:headed     # Watch the browser
pnpm test:e2e:ui         # Playwright UI mode
pnpm e2e:reset           # Delete volumes and re-seed from scratch
pnpm e2e:down            # Stop the stack and remove volumes
pnpm exec tsc -p e2e/tsconfig.json --noEmit   # Type-check the suite
```

If you already have a running stack and only changed a spec:

```bash
E2E_SKIP_SETUP=1 pnpm test:e2e
```

Docker must be running. The default URL is `http://localhost:8080`; use
`E2E_PORT` to publish another port:

```bash
E2E_PORT=8090 pnpm e2e:setup
E2E_PORT=8090 pnpm test:e2e
```

`E2E_BASE_URL` overrides the browser target when the stack is reachable on a
different host/URL. Keep it aligned with `E2E_PORT`.

## What is covered

| Spec | Focus |
| --- | --- |
| `settings.spec.ts` | Donation tabs/navigation, general options, fee recovery table, upsell settings, leaderboard toggles, design colors/CSS variables, cache-clear AJAX |
| `product-admin.spec.ts` | Creating a product, `_donable` on/off, Donation Form tab visibility, amount suggestions, shortcode output, frontend form rendering |
| `form-designs.spec.ts` | Styles 1–8, popup open/close, theme 2 fallback, Gutenberg block, branding, one-form-per-page guard |
| `amount-layouts.spec.ts` | Input box, suggestion buttons + custom amount, range slider, min/max/empty validation, variable and grouped products |
| `donation-flow.spec.ts` | Full checkout, order/amount metadata, fee recovery show/hide and totals, anonymous checkbox, order-notes setting, multiple-in-cart, direct `?postid=` checkout link |
| `upsells.spec.ts` | Round-up and fixed+percentage upsells, calculated labels/fees, no upsells on donation-only carts |
| `progress-leaderboard.spec.ts` | Progress styles 1–10, revenue/goal/percentage, end date, order counter, leaderboard styles, anonymous templates, fallback |
| `compatibility.spec.ts` | Donation wording vs. compatibility mode (place-order label, shop “Learn more” link, order-notes label) |

## Layout

```
e2e/
├── bin/
│   ├── setup.sh              # docker compose up + WP/WC install + fixtures
│   └── reset.sh              # down -v + setup
├── docker-compose.yml        # WordPress + MariaDB
├── Dockerfile.wordpress      # WordPress image + WP-CLI
├── setup/
│   ├── fixtures.php          # products, pages, seeded completed orders
│   └── reset-options.php     # reset only WCDP options between tests
├── tests/
│   ├── support.ts            # fixtures, WP-CLI helper, checkout helpers
│   └── *.spec.ts
├── global-setup.ts           # starts stack and creates admin storage state
├── playwright.config.ts
└── tsconfig.json
```

## Fixtures and isolation

`setup/fixtures.php` is idempotent:

- Creates products: simple donation, suggestion buttons, range slider, goal,
  regular (non-donation), variable (Size S/M), grouped (two children).
- Creates pages for styles 1–8, popup, theme 2, block, progress, leaderboard.
- Configures USD, guest checkout, COD, classic cart/checkout pages.
- Seeds five completed orders with `_wcdp_source = e2e-seed` and matching
  `wc_order_product_lookup` rows so progress/leaderboard assertions are stable.
- Resets WCDP options to a known baseline.

Before every test, `reset-options.php` resets only WCDP options (not products,
pages, or orders). Tests that need a non-default option set it explicitly.

Admin tests use `e2e/.auth/admin.json`. Guest checkout tests run without admin
cookies so WooCommerce's persistent logged-in cart cannot leak between tests.

## Debugging

Failure artifacts (screenshot, video, trace, error context) are written to
`e2e/.artifacts/`. Open a trace with:

```bash
pnpm exec playwright show-trace e2e/.artifacts/<test>/trace.zip
```

WordPress debug output is in `wp-content/debug.log` in the `wp_data` volume:

```bash
docker compose -f e2e/docker-compose.yml exec -u www-data wordpress \
  cat /var/www/html/wp-content/debug.log
```

To inspect the seeded site manually, browse `http://localhost:8080` and log in
with `admin` / `password`. Run WP-CLI with:

```bash
docker compose -f e2e/docker-compose.yml exec -u www-data wordpress \
  wp --path=/var/www/html option get wcdp_fee_recovery
```

## CI

`.github/workflows/ci.yml` runs the suite on GitHub-hosted Ubuntu. It installs
Playwright with system dependencies, starts the Docker stack, runs
`pnpm test:e2e`, and uploads `e2e/.artifacts` on failure.

## Notes and limitations

- The suite tests the **classic** cart/checkout and the plugin's shortcode/block
  paths. The plugin explicitly declares incompatibility with the Checkout block;
  block checkout is not part of this suite.
- The Pro plugin is not installed in this stack, so theme 2 is tested for its
  safe fallback to theme 1. Add the Pro plugin to `docker-compose.yml` if you
  need to test Pro-only visuals.
- Permalinks use the default `?page_id=` / `?product=` form to keep the
  environment independent of Apache rewrite configuration. The suite resolves
  URLs from the seeded fixtures instead of hard-coding paths.
