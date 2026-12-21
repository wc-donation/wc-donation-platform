#!/usr/bin/env bash
#
# Start the WordPress + WooCommerce Docker stack and seed deterministic fixtures
# for the Playwright end-to-end suite.
#
set -euo pipefail

E2E_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_DIR="$(cd "${E2E_DIR}/.." && pwd)"
COMPOSE=(docker compose -f "${E2E_DIR}/docker-compose.yml")
PORT="${E2E_PORT:-8080}"
BASE_URL="${E2E_BASE_URL:-http://localhost:${PORT}}"
WP_PATH="/var/www/html"
WP_SLUG="wc-donation-platform"

wp() {
	"${COMPOSE[@]}" exec -T -u www-data -e WP_CLI_CACHE_DIR=/tmp/wp-cli-cache wordpress wp --path="${WP_PATH}" "$@"
}

echo "Starting WordPress e2e stack on ${BASE_URL} ..."
E2E_PORT="${PORT}" "${COMPOSE[@]}" up -d --build --wait --wait-timeout 240

echo "Waiting for WP-CLI to talk to the database ..."
for _ in $(seq 1 60); do
	if wp db check >/dev/null 2>&1; then
		break
	fi
	sleep 2
done

if ! wp core is-installed >/dev/null 2>&1; then
	echo "Installing WordPress ..."
	wp core install \
		--url="${BASE_URL}" \
		--title="WCDP E2E" \
		--admin_user="admin" \
		--admin_password="password" \
		--admin_email="admin@example.com" \
		--skip-email
else
	echo "WordPress already installed."
fi

# Keep the site URL aligned with the published port.
wp option update home "${BASE_URL}" >/dev/null
wp option update siteurl "${BASE_URL}" >/dev/null

if ! wp plugin is-installed woocommerce >/dev/null 2>&1; then
	echo "Installing WooCommerce ${WOOCOMMERCE_VERSION:-11.4.1} ..."
	wp plugin install woocommerce --version="${WOOCOMMERCE_VERSION:-11.4.1}" --activate
else
	echo "WooCommerce already installed."
	wp plugin activate woocommerce >/dev/null 2>&1 || true
fi

echo "Activating ${WP_SLUG} ..."
wp plugin activate "${WP_SLUG}" >/dev/null

echo "Seeding fixtures ..."
FIXTURE_OUTPUT="$(wp eval-file "wp-content/plugins/${WP_SLUG}/e2e/setup/fixtures.php")"

# Flush any queued analytics/action-scheduler jobs so seeded orders show up in
# WooCommerce reports and progress/leaderboard queries.
wp action-scheduler run --batch=50 --force=true >/dev/null 2>&1 || true
FIXTURE_JSON="$(printf '%s\n' "${FIXTURE_OUTPUT}" | sed -n 's/^WCDP_E2E_FIXTURES=//p' | tail -n 1)"

if [[ -z "${FIXTURE_JSON}" ]]; then
	echo "Could not read fixture JSON. Output was:" >&2
	printf '%s\n' "${FIXTURE_OUTPUT}" >&2
	exit 1
fi

# Start each test run with an empty log; the Playwright suite asserts that no
# PHP warnings/notices/deprecations are written while it exercises the plugin.
wp eval 'file_put_contents(WP_CONTENT_DIR . "/debug.log", "");' >/dev/null 2>&1 || true

mkdir -p "${E2E_DIR}/.state"
printf '%s\n' "${FIXTURE_JSON}" >"${E2E_DIR}/.state/fixtures.json"

cat >"${E2E_DIR}/.state/config.json" <<EOF
{
  "baseURL": "${BASE_URL}",
  "adminUser": "admin",
  "adminPassword": "password",
  "wpPath": "${WP_PATH}",
  "composeFile": "${E2E_DIR}/docker-compose.yml",
  "pluginSlug": "${WP_SLUG}"
}
EOF

echo "Fixtures ready:"
printf '%s\n' "${FIXTURE_JSON}" | sed 's/,/,\n  /g'
echo
echo "Run the suite with: pnpm test:e2e"
