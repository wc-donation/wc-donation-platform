import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { test as base, expect, type Page } from '@playwright/test';

const e2eDir = path.join(__dirname, '..');
const stateDir = path.join(e2eDir, '.state');
export const ADMIN_STATE = path.join(e2eDir, '.auth', 'admin.json');

export interface FixtureProduct {
	id: number;
	url: string;
}

export interface FixturePage {
	id: number;
	url: string;
}

export interface Fixtures {
	products: Record<
		| 'simple'
		| 'suggestions'
		| 'range'
		| 'goal'
		| 'regular'
		| 'variable'
		| 'grouped'
		| 'child_a'
		| 'child_b',
		FixtureProduct
	>;
	pages: Record<
		| 'donation'
		| 'style1'
		| 'style2'
		| 'style3'
		| 'style4'
		| 'style5'
		| 'style6'
		| 'style7'
		| 'style8'
		| 'popup'
		| 'theme2'
		| 'block'
		| 'progress'
		| 'leaderboard',
		FixturePage
	>;
	urls: {
		shop: string;
		cart: string;
		checkout: string;
	};
	seed: {
		source: string;
		orders: number;
		total_revenue: number;
		goal: number;
	};
}

export interface E2EConfig {
	baseURL: string;
	adminUser: string;
	adminPassword: string;
	wpPath: string;
	composeFile: string;
	pluginSlug: string;
}

let cachedFixtures: Fixtures | undefined;
let cachedConfig: E2EConfig | undefined;

export function getConfig(): E2EConfig {
	if (!cachedConfig) {
		cachedConfig = JSON.parse(
			fs.readFileSync(path.join(stateDir, 'config.json'), 'utf8')
		) as E2EConfig;
	}
	return cachedConfig;
}

export function getFixtures(): Fixtures {
	if (!cachedFixtures) {
		cachedFixtures = JSON.parse(
			fs.readFileSync(path.join(stateDir, 'fixtures.json'), 'utf8')
		) as Fixtures;
	}
	return cachedFixtures;
}

/**
 * Run a WP-CLI command inside the WordPress container.
 */
export function wp(args: string[]): string {
	const config = getConfig();
	return execFileSync(
		'docker',
		[
			'compose',
			'-f',
			config.composeFile,
			'exec',
			'-T',
			'-u',
			'www-data',
			'-e',
			'WP_CLI_CACHE_DIR=/tmp/wp-cli-cache',
			'wordpress',
			'wp',
			`--path=${config.wpPath}`,
			...args,
		],
		{
			encoding: 'utf8',
			maxBuffer: 20 * 1024 * 1024,
		}
	).trim();
}

export function wpEval(code: string): string {
	return wp(['eval', code]);
}

export function setOption(name: string, value: string | number | boolean | object): void {
	if (typeof value === 'object') {
		wp(['option', 'update', name, JSON.stringify(value), '--format=json']);
		return;
	}
	wp(['option', 'update', name, String(value)]);
}

export function setProductMeta(productId: number, key: string, value: string): void {
	wp(['post', 'meta', 'update', String(productId), key, value]);
}

export function deleteProductMeta(productId: number, key: string): void {
	try {
		wp(['post', 'meta', 'delete', String(productId), key]);
	} catch {
		// Already gone.
	}
}

export function resetWcdpOptions(): void {
	wp([
		'eval-file',
		'wp-content/plugins/wc-donation-platform/e2e/setup/reset-options.php',
	]);
}

export function clearWcdpCache(): void {
	wpEval('WCDP_General_Settings::clear_cached_data();');
}

export interface OrderSnapshot {
	id: number;
	status: string;
	total: string;
	paymentMethod: string;
	itemProductId: number;
	itemTotal: string;
	donationAmount: string;
	checkbox: string;
	source: string;
}

/**
 * Return the newest order for a billing e-mail address, plus donation metadata.
 */
export function getLatestOrderForEmail(email: string): OrderSnapshot | null {
	const code = `
		$orders = wc_get_orders(array(
			'limit' => 1,
			'orderby' => 'date',
			'order' => 'DESC',
			'billing_email' => ${JSON.stringify(email)},
			'return' => 'objects',
		));
		if (empty($orders)) {
			echo 'null';
			return;
		}
		$order = $orders[0];
		$itemProductId = 0;
		$itemTotal = '';
		$donationAmount = '';
		foreach ($order->get_items() as $item) {
			$itemProductId = $item->get_product_id();
			$itemTotal = $item->get_total();
			$donationAmount = (string) $item->get_meta('wcdp_donation_amount');
			break;
		}
		echo wp_json_encode(array(
			'id' => $order->get_id(),
			'status' => $order->get_status(),
			'total' => $order->get_total(),
			'paymentMethod' => $order->get_payment_method(),
			'itemProductId' => $itemProductId,
			'itemTotal' => $itemTotal,
			'donationAmount' => $donationAmount,
			'checkbox' => (string) $order->get_meta('wcdp_checkout_checkbox'),
			'source' => (string) $order->get_meta('_wcdp_source'),
		));
	`;
	const output = wpEval(code);
	return output === 'null' ? null : (JSON.parse(output) as OrderSnapshot);
}

export function uniqueEmail(prefix = 'e2e'): string {
	return `${prefix}-${Date.now()}-${Math.floor(Math.random() * 10000)}@example.com`;
}

export const test = base.extend<{ fixtures: Fixtures }>({
	fixtures: async ({}, use) => {
		await use(getFixtures());
	},
});

test.beforeEach(async () => {
	resetWcdpOptions();
});

export const adminTest = test.extend({});
adminTest.use({ storageState: ADMIN_STATE });

export { expect };

/**
 * Wait until WooCommerce checkout has finished its initial order-review refresh.
 */
export async function waitForCheckoutReady(page: Page): Promise<void> {
	await expect(page.locator('form.checkout')).toBeVisible();
	await expect(page.locator('#place_order')).toBeVisible();
	await page.waitForLoadState('networkidle');
}

/**
 * Set a select's value and dispatch the change event even when SelectWoo has
 * hidden the native element.
 */
export async function setNativeSelect(page: Page, selector: string, value: string): Promise<void> {
	const locator = page.locator(selector);
	if ((await locator.count()) === 0) {
		return;
	}
	await locator.first().evaluate((element, nextValue) => {
		const select = element as HTMLSelectElement;
		select.value = nextValue;
		select.dispatchEvent(new Event('input', { bubbles: true }));
		select.dispatchEvent(new Event('change', { bubbles: true }));
	}, value);
}

/**
 * Add a donation by using the product page's style-4 form. This mirrors the
 * shortest real donor path: choose an amount, press Donate, land on checkout.
 */
export async function addDonationViaProductPage(
	page: Page,
	productUrl: string,
	amount: number | string
): Promise<void> {
	await page.goto(productUrl);
	const form = page.locator('.wcdp-form').first();
	await expect(form).toBeVisible();

	const amountInput = form.locator('input[name="wcdp-donation-amount"]').first();
	await amountInput.fill(String(amount));

	await form.locator('button.wcdp-button.wcdp-right').first().click();
	await page.waitForLoadState('domcontentloaded');
	await waitForCheckoutReady(page);
}

/**
 * Add a non-donation product to the cart through WooCommerce's add-to-cart URL.
 */
export async function addRegularProductToCart(
	page: Page,
	productId: number,
	quantity = 1
): Promise<void> {
	await page.goto(`/?add-to-cart=${productId}&quantity=${quantity}`);
	await page.goto(getFixtures().urls.checkout);
	await waitForCheckoutReady(page);
}

export interface CheckoutDetails {
	firstName?: string;
	lastName?: string;
	address?: string;
	city?: string;
	postcode?: string;
	phone?: string;
	email: string;
}

export async function fillCheckoutDetails(
	page: Page,
	details: CheckoutDetails
): Promise<void> {
	await page.locator('#billing_first_name').fill(details.firstName ?? 'Test');
	await page.locator('#billing_last_name').fill(details.lastName ?? 'Donor');
	await page.locator('#billing_address_1').fill(details.address ?? '1 Test Street');
	await page.locator('#billing_city').fill(details.city ?? 'Testville');
	await page.locator('#billing_postcode').fill(details.postcode ?? '90210');
	await page.locator('#billing_phone').fill(details.phone ?? '555-0100');
	await page.locator('#billing_email').fill(details.email);

	await setNativeSelect(page, '#billing_country', 'US');
	await page.waitForTimeout(400);
	await setNativeSelect(page, '#billing_state', 'CA');

	// Allow WooCommerce's update_checkout request to settle.
	await page.waitForLoadState('networkidle');
	await page.waitForTimeout(500);
}

/**
 * Select Cash on Delivery and place the order.
 */
export async function placeOrder(page: Page): Promise<void> {
	const cod = page.locator('#payment_method_cod');
	if (await cod.count()) {
		await cod.check();
	}

	await Promise.all([
		page.waitForURL(/order-received/, { timeout: 60_000 }),
		page.locator('#place_order').click(),
	]);

	await expect(page.locator('.woocommerce-order')).toBeVisible();
}

/**
 * Parse a WooCommerce formatted amount such as "$24.00" into a number.
 */
export function parseMoney(text: string): number {
	const normalized = text.replace(/[^0-9.,-]/g, '').replace(/,/g, '');
	return Number.parseFloat(normalized);
}

/**
 * Return the text of the order review total.
 */
export async function getOrderTotalText(page: Page): Promise<string> {
	const row = page.locator('.order-total .amount').last();
	await expect(row).toBeVisible();
	return (await row.textContent()) ?? '';
}
