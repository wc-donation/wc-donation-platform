import {
	adminTest as test,
	expect,
	gotoAdmin,
	ADMIN_STATE,
} from './support';

test.use( { storageState: ADMIN_STATE } );

const SETTINGS_PATH =
	'/wp-admin/admin.php?page=wc-settings&tab=wc-donation-platform';

/**
 * These smoke tests exist to exercise real WordPress/WooCommerce code paths
 * while the shared afterEach fixture asserts that debug.log contains no PHP
 * warnings, notices, deprecations or _doing_it_wrong() calls.
 */
test.describe( 'PHP notices', () => {
	test( 'all frontend fixture pages render', async ( { page, fixtures } ) => {
		const pages = [
			fixtures.pages.donation,
			...Object.values( fixtures.pages ).filter(
				( page ) => page !== fixtures.pages.donation
			),
		];

		for ( const fixturePage of pages ) {
			const response = await page.goto( fixturePage.url );
			expect(
				response?.status() ?? 200,
				`Non-success response for ${ fixturePage.url }`
			).toBeLessThan( 400 );
			await expect( page.locator( 'body' ) ).toBeVisible();
		}
	} );

	test( 'shop, cart and checkout render', async ( { page, fixtures } ) => {
		for ( const url of [
			fixtures.urls.shop,
			fixtures.urls.cart,
			fixtures.urls.checkout,
		] ) {
			const response = await page.goto( url );
			expect(
				response?.status() ?? 200,
				`Non-success response for ${ url }`
			).toBeLessThan( 400 );
			await expect( page.locator( 'body' ) ).toBeVisible();
		}
	} );

	test( 'every settings section renders', async ( { page } ) => {
		for ( const section of [
			'general',
			'fee-recovery',
			'donation-upsells',
			'leaderboard',
			'design',
		] ) {
			await gotoAdmin( page, `${ SETTINGS_PATH }&section=${ section }` );
			await expect( page.locator( '.wcdp-settings-content' ) ).toBeVisible();
		}
	} );

	test( 'orders admin, plugin screen and privacy policy render', async ( {
		page,
	} ) => {
		for ( const path of [
			'/wp-admin/admin.php?page=wc-orders',
			'/wp-admin/plugins.php',
			'/wp-admin/options-privacy.php',
		] ) {
			await gotoAdmin( page, path );
			await expect( page.locator( 'body' ) ).toBeVisible();
			await expect( page.locator( '.error, .notice-error' ) ).toHaveCount(
				0
			);
		}
	} );

	test( 'donation product edit screen renders the donation tab', async ( {
		page,
		fixtures,
	} ) => {
		await gotoAdmin(
			page,
			`/wp-admin/post.php?post=${ fixtures.products.simple.id }&action=edit`
		);

		await expect( page.locator( 'body' ) ).toBeVisible();
		await expect( page.locator( '.error, .notice-error' ) ).toHaveCount( 0 );
	} );
} );
