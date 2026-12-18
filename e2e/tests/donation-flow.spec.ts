import {
	test,
	expect,
	setOption,
	addDonationViaProductPage,
	addRegularProductToCart,
	fillCheckoutDetails,
	placeOrder,
	uniqueEmail,
	getLatestOrderForEmail,
	getOrderTotalText,
	parseMoney,
	setProductMeta,
} from './support';

test.describe( 'Donation checkout flow', () => {
	test( 'completes a donation order and stores the chosen amount', async ( {
		page,
		fixtures,
	} ) => {
		const email = uniqueEmail( 'donation' );
		await addDonationViaProductPage(
			page,
			fixtures.products.simple.url,
			25
		);
		await fillCheckoutDetails( page, { email } );
		await placeOrder( page );

		await expect( page.locator( 'h1' ) ).toContainText(
			/Order received|Donation received/
		);
		await expect( page.getByText( /Order #:/ ) ).toBeVisible();

		const order = getLatestOrderForEmail( email );
		expect( order ).not.toBeNull();
		expect( order!.itemProductId ).toBe( fixtures.products.simple.id );
		expect( Number.parseFloat( order!.total ) ).toBeCloseTo( 25, 2 );
		expect( Number.parseFloat( order!.itemTotal ) ).toBeCloseTo( 25, 2 );
		expect( [ 'completed', 'processing' ] ).toContain( order!.status );
	} );

	test( 'fee recovery checkbox adds and removes the transaction fee', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_fee_recovery', 'yes' );
		await addDonationViaProductPage(
			page,
			fixtures.products.simple.url,
			20
		);

		await page.locator( '#payment_method_cod' ).check();

		const checkbox = page.locator( '#wcdp_fee_recovery' );
		await expect( checkbox ).toBeVisible();
		await expect( checkbox ).not.toBeChecked();
		expect( parseMoney( await getOrderTotalText( page ) ) ).toBeCloseTo(
			20,
			2
		);

		await page.locator( '#wcdp_fee_recovery' ).check( { force: true } );
		await expect
			.poll( async () => parseMoney( await getOrderTotalText( page ) ) )
			.toBeCloseTo( 24, 2 );
		await expect( page.getByText( 'Transaction costs' ) ).toBeVisible();

		await page.locator( '#wcdp_fee_recovery' ).evaluate( ( element ) => {
			const input = element as HTMLInputElement;
			input.checked = false;
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
		await expect
			.poll( async () => parseMoney( await getOrderTotalText( page ) ) )
			.toBeCloseTo( 20, 2 );
	} );

	test( 'fee recovery is not offered for non-donation carts', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_fee_recovery', 'yes' );
		await addRegularProductToCart( page, fixtures.products.regular.id );

		await expect( page.locator( '#wcdp_fee_recovery' ) ).toHaveCount( 0 );
		expect( parseMoney( await getOrderTotalText( page ) ) ).toBeCloseTo(
			10.3,
			2
		);
	} );

	test( 'saves the anonymous leaderboard checkbox on the order', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_enable_checkout_checkbox', 'yes' );
		setOption( 'wcdp_checkout_checkbox_text', 'Keep my donation private' );

		const email = uniqueEmail( 'anonymous' );
		await addDonationViaProductPage(
			page,
			fixtures.products.simple.url,
			15
		);

		const checkbox = page.locator( '#wcdp_checkout_checkbox' );
		await expect( checkbox ).toBeVisible();
		await expect(
			page.getByText( 'Keep my donation private' )
		).toBeVisible();
		await checkbox.check();

		await fillCheckoutDetails( page, { email } );
		await placeOrder( page );

		const order = getLatestOrderForEmail( email );
		expect( order ).not.toBeNull();
		expect( order!.checkbox ).toBe( 'yes' );
	} );

	test( 'renames order notes to donation notes and can disable them', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_compatibility_mode', 'no' );
		setProductMeta( fixtures.products.simple.id, '_donable', 'yes' );
		await addDonationViaProductPage(
			page,
			fixtures.products.simple.url,
			10
		);
		expect( parseMoney( await getOrderTotalText( page ) ) ).toBeCloseTo(
			10,
			2
		);

		await expect( page.locator( '#order_comments' ) ).toBeVisible();
		await expect(
			page.locator( 'label[for="order_comments"]' )
		).toContainText( 'Donation notes' );

		setOption( 'wcdp_disable_order_notes', 'yes' );
		await page.reload();
		await expect( page.locator( 'form.checkout' ) ).toBeVisible();
		await expect( page.locator( '#order_comments' ) ).toHaveCount( 0 );
	} );

	test( 'empty cart checkout does not show fee recovery', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_fee_recovery', 'yes' );
		await page.goto( fixtures.urls.checkout );
		await expect( page.locator( 'body' ) ).toBeVisible();
		await expect( page.locator( '#wcdp_fee_recovery' ) ).toHaveCount( 0 );
	} );

	test( 'multiple donations replace the cart when multiple-in-cart is disabled', async ( {
		page,
		fixtures,
	} ) => {
		await addDonationViaProductPage(
			page,
			fixtures.products.simple.url,
			10
		);
		await addDonationViaProductPage( page, fixtures.products.goal.url, 20 );

		await page.goto( fixtures.urls.cart );
		await expect( page.locator( '.cart_item' ) ).toHaveCount( 1 );
		await expect( page.locator( '.cart_item' ) ).toContainText(
			'E2E Donation Goal'
		);
	} );

	test( 'multiple donations stay in the cart when multiple-in-cart is enabled', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_multiple_in_cart', 'yes' );
		await addDonationViaProductPage(
			page,
			fixtures.products.simple.url,
			10
		);
		await addDonationViaProductPage( page, fixtures.products.goal.url, 20 );

		await page.goto( fixtures.urls.cart );
		await expect( page.locator( '.cart_item' ) ).toHaveCount( 2 );
	} );

	test( 'direct checkout link with postid renders the donation form and adds the amount', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto(
			`${ fixtures.urls.checkout }?postid=${ fixtures.products.simple.id }`
		);
		await expect( page.locator( 'form.checkout' ) ).toBeVisible();

		const form = page.locator( '.wcdp-form' );
		await expect( form ).toBeVisible();
		const input = form.locator( 'input[name="wcdp-donation-amount"]' );
		await expect( input ).toBeVisible();

		await input.fill( '30' );
		await input.dispatchEvent( 'change' );
		await expect
			.poll( async () => parseMoney( await getOrderTotalText( page ) ) )
			.toBeCloseTo( 30, 2 );
	} );
} );
