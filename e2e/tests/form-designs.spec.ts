import { test, expect, setOption, wp } from './support';

test.describe( 'Donation form designs', () => {
	test( 'style 1 renders the header, progress bar and three steps', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.style1.url );

		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '.wcdp-header' ) ).toBeVisible();
		await expect( page.locator( '#wcdp-progress-bar' ) ).toHaveCount( 1 );
		await expect(
			page.locator( '#wcdp-progress-bar-background' )
		).toHaveCount( 1 );
		await expect( page.locator( '.wcdp-tab' ) ).toHaveCount( 3 );
		await expect( page.locator( '#wcdp-step-1' ) ).toBeVisible();
		await expect(
			page
				.locator( '#wcdp-step-1' )
				.locator( 'input[name="wcdp-donation-amount"]' )
		).toBeVisible();
	} );

	test( 'style 2 renders a single-page form without the header', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.style2.url );

		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '.wcdp-header' ) ).toHaveCount( 0 );
		await expect( page.locator( '.wcdp-body' ) ).toHaveCount( 1 );
		await expect(
			page.locator( '.wcdp-body input[name="wcdp-donation-amount"]' )
		).toBeVisible();
		await expect( page.locator( '#billing_first_name' ) ).toBeVisible();
		await expect( page.locator( 'form.checkout' ) ).toHaveCount( 1 );
	} );

	test( 'style 3 renders three steps without the header', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.style3.url );

		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '.wcdp-header' ) ).toHaveCount( 0 );
		await expect( page.locator( '.wcdp-tab' ) ).toHaveCount( 3 );
		await expect( page.locator( 'form.checkout' ) ).toHaveCount( 1 );
	} );

	test( 'style 4 renders only the amount step and donate button', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.style4.url );

		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '.wcdp-header' ) ).toHaveCount( 0 );
		await expect(
			page.locator( '.wcdp-body form#wcdp-get-send' )
		).toHaveCount( 1 );
		await expect(
			page.locator( 'input[name="wcdp-donation-amount"]' )
		).toBeVisible();
		await expect( page.locator( 'form.checkout' ) ).toHaveCount( 0 );
		await expect(
			page.locator( 'button.wcdp-button.wcdp-right' )
		).toContainText( 'Donate' );
	} );

	test( 'style 5 renders the three-step banner header', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.style5.url );

		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '.wcdp-steps-wrapper' ) ).toBeVisible();
		await expect( page.locator( '#wcdp-style5-step-1' ) ).toHaveClass(
			/wcdp-style5-active/
		);
		await expect( page.locator( '#wcdp-style5-step-2' ) ).toContainText(
			'2. Details'
		);
		await expect( page.locator( '#wcdp-style5-step-3' ) ).toContainText(
			'3. Payment'
		);
		await expect( page.locator( '.wcdp-tab' ) ).toHaveCount( 3 );
	} );

	test( 'style 6 renders two back controls for its three steps', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.style6.url );

		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '.wcdp-style-6-body' ) ).toHaveCount( 1 );
		await expect( page.locator( '.wcdp-style-6-back' ) ).toHaveCount( 2 );
		await expect( page.locator( '.wcdp-tab' ) ).toHaveCount( 3 );
	} );

	test( 'style 7 combines donor details and payment in two steps', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.style7.url );

		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '.wcdp-two-steps-body' ) ).toHaveCount( 1 );
		await expect( page.locator( '.wcdp-tab' ) ).toHaveCount( 2 );
		await expect( page.locator( '.wcdp-two-steps-payment' ) ).toHaveCount(
			1
		);
	} );

	test( 'style 8 renders the two-step banner header', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.style8.url );

		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '.wcdp-steps-wrapper-2' ) ).toBeVisible();
		await expect( page.locator( '#wcdp-style5-step-1' ) ).toContainText(
			'1. Amount'
		);
		await expect( page.locator( '#wcdp-style5-step-2' ) ).toContainText(
			'2. Details & Payment'
		);
		await expect( page.locator( '.wcdp-two-steps-body' ) ).toHaveCount( 1 );
	} );

	test( 'popup form stays hidden until the trigger button is clicked and closes again', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.popup.url );

		const overlay = page.locator( '.wcdp-overlay' );
		const trigger = page.locator( '.wcdp-modal-open' );

		await expect( trigger ).toHaveText( 'Open donation form' );
		await expect( overlay ).toBeHidden();

		await trigger.click();
		await expect( overlay ).toBeVisible();
		await expect(
			overlay.locator( 'input[name="wcdp-donation-amount"]' )
		).toBeVisible();

		await overlay.locator( '.wcdp-close' ).click();
		await expect( overlay ).toBeHidden();
	} );

	test( 'falls back to theme 1 when the Pro theme is not active', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.theme2.url );

		const form = page.locator( '.wcdp-form' );
		await expect( form ).toBeVisible();
		await expect( form ).toHaveClass( /wcdp-theme-1/ );
		await expect( form ).not.toHaveClass( /wcdp-theme-2/ );
	} );

	test( 'renders the Gutenberg block form', async ( { page, fixtures } ) => {
		await page.goto( fixtures.pages.block.url );

		await expect( page.locator( '.wcdp-form' ) ).toBeVisible();
		await expect( page.locator( '#wcdp-step-1' ) ).toBeVisible();
	} );

	test( 'shows the branding note when enabled', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_branding', 'yes' );
		await page.goto( fixtures.pages.style1.url );

		const branding = page.locator( '.wcdp-branding' );
		await expect( branding ).toHaveCount( 1 );
		await expect( branding ).toContainText( 'Powered by' );
		await expect( branding ).toContainText(
			'Donation Platform for WooCommerce'
		);
	} );

	test( 'allows only one donation form per page', async ( {
		page,
		fixtures,
	} ) => {
		const pageId = Number.parseInt(
			wp( [
				'post',
				'create',
				'--post_type=page',
				'--post_title=E2E Two Forms',
				'--post_name=e2e-two-forms',
				'--post_status=publish',
				`--post_content=[wcdp_donation_form id="${ fixtures.products.simple.id }"] [wcdp_donation_form id="${ fixtures.products.simple.id }"]`,
				'--porcelain',
			] ),
			10
		);
		expect( pageId ).toBeGreaterThan( 0 );

		await page.goto( `/?page_id=${ pageId }` );
		await expect( page.locator( '.wcdp-form' ) ).toHaveCount( 1 );
		await expect( page.locator( '.wcdp-error-message' ) ).toContainText(
			'Only one donation form per page allowed'
		);
	} );
} );
