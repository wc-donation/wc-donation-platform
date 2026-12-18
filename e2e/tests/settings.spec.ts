import {
	adminTest as test,
	expect,
	wp,
	gotoAdmin,
	setOption,
	ADMIN_STATE,
} from './support';

test.use( { storageState: ADMIN_STATE } );

const SETTINGS_PATH =
	'/wp-admin/admin.php?page=wc-settings&tab=wc-donation-platform';

function settingsUrl( section?: string ): string {
	return section ? `${ SETTINGS_PATH }&section=${ section }` : SETTINGS_PATH;
}

async function saveSettings(
	page: import( '@playwright/test' ).Page
): Promise< void > {
	await page.locator( 'button[name="save"]' ).first().click();
	await page.waitForLoadState( 'domcontentloaded' );
	await expect(
		page.locator( '.notice-success, #message.updated' ).first()
	).toBeVisible();
}

test.describe( 'Donation settings', () => {
	test( 'renders all tabs and the shared vertical navigation', async ( {
		page,
	} ) => {
		await gotoAdmin( page, settingsUrl() );

		const nav = page.locator( '.wcdp-settings-navigation__link' );
		await expect( nav ).toHaveCount( 5 );
		await expect( nav.nth( 0 ) ).toHaveText( 'General' );
		await expect( nav.nth( 1 ) ).toHaveText( 'Fee Recovery' );
		await expect( nav.nth( 2 ) ).toHaveText( 'Donation Upsells' );
		await expect( nav.nth( 3 ) ).toHaveText( 'Leaderboard' );
		await expect( nav.nth( 4 ) ).toHaveText( 'Design' );
		await expect( nav.nth( 0 ) ).toHaveClass( /is-active/ );
		await expect( page.locator( '.wcdp-settings-content' ) ).toBeVisible();
	} );

	test( 'persists general donation settings and applies the amount label on the frontend', async ( {
		page,
		fixtures,
	} ) => {
		await gotoAdmin( page, settingsUrl( 'general' ) );

		await page
			.locator( '#wcdp_contribution_title' )
			.fill( 'Support our cause' );
		await page.locator( '#wcdp_min_amount' ).fill( '7' );
		await page.locator( '#wcdp_max_amount' ).fill( '1234' );
		await page.locator( '#wcdp_multiple_in_cart' ).check();
		await page.locator( '#wcdp_branding' ).check();
		await saveSettings( page );

		expect( wp( [ 'option', 'get', 'wcdp_contribution_title' ] ) ).toBe(
			'Support our cause'
		);
		expect( wp( [ 'option', 'get', 'wcdp_min_amount' ] ) ).toBe( '7' );
		expect( wp( [ 'option', 'get', 'wcdp_max_amount' ] ) ).toBe( '1234' );
		expect( wp( [ 'option', 'get', 'wcdp_multiple_in_cart' ] ) ).toBe(
			'yes'
		);
		expect( wp( [ 'option', 'get', 'wcdp_branding' ] ) ).toBe( 'yes' );

		await page.goto( fixtures.products.simple.url );
		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect(
			page.locator( 'label[for="wcdp-donation-amount"]' )
		).toContainText( 'Support our cause' );
		await expect(
			page.locator( 'input[name="wcdp-donation-amount"]' )
		).toHaveAttribute( 'min', '7' );
	} );

	test( 'shows and saves fee recovery values for the available payment methods', async ( {
		page,
	} ) => {
		// The fee table is only registered when the option is already enabled.
		setOption( 'wcdp_fee_recovery', 'yes' );
		await gotoAdmin( page, settingsUrl( 'fee-recovery' ) );

		await expect( page.locator( '#wcdp_fee_recovery' ) ).toBeChecked();
		await expect( page.locator( '#wcdp_fixed_cod' ) ).toBeVisible();
		await expect( page.locator( '#wcdp_variable_cod' ) ).toBeVisible();
		await page.locator( '#wcdp_fixed_cod' ).fill( '3' );
		await page.locator( '#wcdp_variable_cod' ).fill( '12' );
		await saveSettings( page );

		const values = JSON.parse(
			wp( [ 'option', 'get', 'wcdp_fee_recovery_values' ] )
		);
		expect( values.cod.fixed ).toBe( 3 );
		expect( values.cod.variable ).toBe( 12 );
	} );

	test( 'configures donation upsells from the settings UI', async ( {
		page,
	} ) => {
		await gotoAdmin( page, settingsUrl( 'donation-upsells' ) );

		const upsellRows = page.locator( '.show_if_wcdp_donation_upsells' );
		await expect( upsellRows.first() ).toBeHidden();

		const roundUp = page.locator(
			'input[name="wcdp_donation_upsell_enabled_round_up"]'
		);
		const fixedPercentage = page.locator(
			'input[name="wcdp_donation_upsell_enabled_fixed_percentage"]'
		);

		await page.locator( '#wcdp_donation_upsells' ).check();
		await expect( roundUp ).toBeVisible();
		await expect( fixedPercentage ).toBeVisible();

		await roundUp.check();
		await fixedPercentage.check();
		await page
			.locator( '#wcdp_donation_upsell_fixed_amount_fixed_percentage' )
			.fill( '2' );
		await page
			.locator( '#wcdp_donation_upsell_percentage_fixed_percentage' )
			.fill( '7' );
		await saveSettings( page );

		expect( wp( [ 'option', 'get', 'wcdp_donation_upsells' ] ) ).toBe(
			'yes'
		);
		const values = JSON.parse(
			wp( [ 'option', 'get', 'wcdp_donation_upsell_values' ] )
		);
		expect( values.round_up.enabled ).toBe( 'yes' );
		expect( values.fixed_percentage.enabled ).toBe( 'yes' );
		expect( values.fixed_percentage.fixed_amount ).toBe( '2' );
		expect( values.fixed_percentage.percentage ).toBe( '7' );
	} );

	test( 'toggles leaderboard checkbox options on the settings screen', async ( {
		page,
	} ) => {
		setOption( 'wcdp_enable_checkout_checkbox', 'no' );
		await gotoAdmin( page, settingsUrl( 'leaderboard' ) );

		const checkboxText = page.locator( '#wcdp_checkout_checkbox_text' );
		await expect(
			page.locator( '#wcdp_enable_checkout_checkbox' )
		).not.toBeChecked();
		await expect( checkboxText ).toBeHidden();

		await page.locator( '#wcdp_enable_checkout_checkbox' ).check();
		await expect( checkboxText ).toBeVisible();
		await expect(
			page.locator( '#wcdp_anon_checkbox_location' )
		).toBeVisible();

		await checkboxText.fill( 'Keep my donation private' );
		await saveSettings( page );

		expect(
			wp( [ 'option', 'get', 'wcdp_enable_checkout_checkbox' ] )
		).toBe( 'yes' );
		expect( wp( [ 'option', 'get', 'wcdp_checkout_checkbox_text' ] ) ).toBe(
			'Keep my donation private'
		);
	} );

	test( 'persists design colors and exposes them as CSS variables on the frontend', async ( {
		page,
		fixtures,
	} ) => {
		await gotoAdmin( page, settingsUrl( 'design' ) );

		await expect( page.locator( '#wcdp_main_color' ) ).toHaveValue(
			/#006633/i
		);
		await expect( page.locator( '#wcdp_secondary_color' ) ).toHaveValue(
			/#30bf76/i
		);
		await expect( page.locator( '#wcdp_error_color' ) ).toHaveValue(
			/#B30000/i
		);

		await page.locator( '#wcdp_main_color' ).fill( '#112233' );
		await page.locator( '#wcdp_secondary_color' ).fill( '#445566' );
		await page.locator( '#wcdp_error_color' ).fill( '#990000' );
		await saveSettings( page );

		expect( wp( [ 'option', 'get', 'wcdp_main_color' ] ) ).toBe(
			'#112233'
		);
		expect( wp( [ 'option', 'get', 'wcdp_secondary_color' ] ) ).toBe(
			'#445566'
		);

		await page.goto( fixtures.products.simple.url );
		await expect( page.locator( '#wcdp-css' ) ).toBeAttached();
		const css = ( await page.locator( '#wcdp-css' ).textContent() ) ?? '';
		expect( css ).toContain( '#445566' );
		expect( css ).toContain( '#112233' );
		expect( css ).toContain( '#990000' );
	} );

	test( 'clears cached progress and leaderboard data via AJAX', async ( {
		page,
	} ) => {
		await gotoAdmin( page, settingsUrl( 'general' ) );

		let dialogMessage = '';
		page.once( 'dialog', async ( dialog ) => {
			dialogMessage = dialog.message();
			await dialog.accept();
		} );

		await page.locator( '#wcdp-clear-cache-btn' ).click();
		await expect
			.poll( () => dialogMessage )
			.toContain( 'Cached data cleared successfully' );
	} );
} );
