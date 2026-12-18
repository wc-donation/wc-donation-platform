import {
	adminTest as test,
	expect,
	wp,
	gotoAdmin,
	ADMIN_STATE,
} from './support';

test.use( { storageState: ADMIN_STATE } );

async function publishProduct(
	page: import( '@playwright/test' ).Page
): Promise< void > {
	await page.locator( '#publish' ).click();
	await page.waitForLoadState( 'domcontentloaded' );
	await expect(
		page
			.locator( '#message.updated, #message.published, .notice-success' )
			.first()
	).toBeVisible();
}

async function getProductId(
	page: import( '@playwright/test' ).Page
): Promise< number > {
	const value = await page.locator( '#post_ID' ).inputValue();
	return Number.parseInt( value, 10 );
}

async function createShortcodePage(
	productId: number,
	slug: string
): Promise< number > {
	const output = wp( [
		'post',
		'create',
		'--post_type=page',
		`--post_title=${ slug }`,
		`--post_name=${ slug }`,
		'--post_status=publish',
		`--post_content=[wcdp_donation_form id="${ productId }"]`,
		'--porcelain',
	] );
	return Number.parseInt( output, 10 );
}

test.describe( 'Product donation settings', () => {
	test( 'creates a donation product with amount suggestions and renders it on the frontend', async ( {
		page,
	} ) => {
		await gotoAdmin( page, '/wp-admin/post-new.php?post_type=product' );

		await expect( page.locator( '#title' ) ).toBeVisible();
		await page.locator( '#title' ).fill( 'E2E UI Donation Product' );
		await page.locator( '#_regular_price' ).fill( '0' );
		await page.locator( '#_virtual' ).check();

		await page.locator( '#_donable' ).check();
		await expect( page.locator( '#_donable' ) ).toBeChecked();

		const donationTab = page.locator(
			'a[href="#wcdp_donation_form_data"]'
		);
		await expect( donationTab ).toBeVisible();
		await donationTab.click();

		const panel = page.locator( '#wcdp_donation_form_data' );
		await expect( panel ).toBeVisible();
		await expect( page.locator( '#wcdp_shortcode' ) ).toHaveValue(
			/\[wcdp_donation_form id="\d+"\]/
		);

		await page.locator( '#wcdp-amount-layout' ).selectOption( '1' );
		await page.locator( '#wcdp-settings' ).fill( '5, 20, 50' );
		await publishProduct( page );

		const productId = await getProductId( page );
		expect( productId ).toBeGreaterThan( 0 );

		await page.reload();
		await expect( page.locator( '#_donable' ) ).toBeChecked();
		await expect( page.locator( '#wcdp-amount-layout' ) ).toHaveValue(
			'1'
		);
		await expect( page.locator( '#wcdp-settings' ) ).toHaveValue(
			'5, 20, 50'
		);

		expect(
			wp( [ 'post', 'meta', 'get', String( productId ), '_donable' ] )
		).toBe( 'yes' );
		expect(
			wp( [
				'post',
				'meta',
				'get',
				String( productId ),
				'wcdp-settings[0]',
			] )
		).toBe( '1' );

		const permalink = await page
			.locator( '#sample-permalink a, #view-post-btn a' )
			.first()
			.getAttribute( 'href' );
		const productUrl = permalink || `/?p=${ productId }`;

		await page.goto( productUrl );
		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect(
			page.locator( 'input.wcdp_amount_suggestion' )
		).toHaveCount( 3 );
		await expect(
			page.locator( 'input.wcdp_amount_suggestion[value="20"]' )
		).toHaveCount( 1 );
		await expect( page.locator( 'input.wcdp_value_other' ) ).toHaveCount(
			1
		);
	} );

	test( 'hides the donation tab when _donable is unchecked and restores it when checked', async ( {
		page,
	} ) => {
		await gotoAdmin( page, '/wp-admin/post-new.php?post_type=product' );
		await expect( page.locator( '#title' ) ).toBeVisible();
		await page.locator( '#title' ).fill( 'E2E UI Toggle Product' );
		await page.locator( '#_regular_price' ).fill( '0' );

		const donationTab = page.locator(
			'a[href="#wcdp_donation_form_data"]'
		);
		await expect( page.locator( '#_donable' ) ).not.toBeChecked();
		await expect( donationTab ).toBeHidden();

		await page.locator( '#_donable' ).check();
		await expect( donationTab ).toBeVisible();

		await publishProduct( page );
		const productId = await getProductId( page );
		expect( productId ).toBeGreaterThan( 0 );
	} );

	test( 'unchecking _donable stops the donation form from rendering', async ( {
		page,
	} ) => {
		await gotoAdmin( page, '/wp-admin/post-new.php?post_type=product' );
		await expect( page.locator( '#title' ) ).toBeVisible();
		await page.locator( '#title' ).fill( 'E2E UI Donable Toggle' );
		await page.locator( '#_regular_price' ).fill( '0' );
		await page.locator( '#_virtual' ).check();
		await page.locator( '#_donable' ).check();
		await publishProduct( page );

		const productId = await getProductId( page );
		expect( productId ).toBeGreaterThan( 0 );

		const pageSlug = `e2e-donable-toggle-${ productId }`;
		const shortcodePageId = await createShortcodePage(
			productId,
			pageSlug
		);
		const shortcodePageUrl = `/?page_id=${ shortcodePageId }`;

		await page.goto( shortcodePageUrl );
		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '.wcdp-error-message' ) ).toHaveCount( 0 );

		await gotoAdmin(
			page,
			`/wp-admin/post.php?post=${ productId }&action=edit`
		);
		await page.locator( '#_donable' ).uncheck();
		await publishProduct( page );
		expect(
			wp( [ 'post', 'meta', 'get', String( productId ), '_donable' ] )
		).toBe( 'no' );

		await page.goto( shortcodePageUrl );
		await expect( page.locator( '.wcdp-form' ) ).toHaveCount( 0 );
		await expect( page.locator( '.wcdp-error-message' ) ).toContainText(
			'Donations are not activated for this project.'
		);

		await gotoAdmin(
			page,
			`/wp-admin/post.php?post=${ productId }&action=edit`
		);
		await page.locator( '#_donable' ).check();
		await publishProduct( page );
		expect(
			wp( [ 'post', 'meta', 'get', String( productId ), '_donable' ] )
		).toBe( 'yes' );

		await page.goto( shortcodePageUrl );
		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
	} );
} );
