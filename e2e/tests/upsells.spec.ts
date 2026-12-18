import {
	test,
	expect,
	setOption,
	addRegularProductToCart,
	getOrderTotalText,
	parseMoney,
} from './support';

function enableUpsells(): void {
	setOption( 'wcdp_donation_upsells', 'yes' );
	setOption( 'wcdp_donation_upsell_values', {
		round_up: {
			enabled: 'yes',
			label: 'Yes, round up my order and add {amount} as a donation.',
			fee_name: 'Round up donation',
		},
		fixed_percentage: {
			enabled: 'yes',
			label: 'Yes, add {amount} as a donation.',
			fee_name: 'Donation',
			fixed_amount: '1',
			percentage: '5',
		},
	} );
}

test.describe( 'Checkout donation upsells', () => {
	test( 'shows both upsell types with calculated amounts and adds fees', async ( {
		page,
		fixtures,
	} ) => {
		enableUpsells();
		await addRegularProductToCart( page, fixtures.products.regular.id );

		const roundUp = page.locator( '#wcdp_donation_upsell_round_up' );
		const fixed = page.locator( '#wcdp_donation_upsell_fixed_percentage' );

		await expect( roundUp ).toBeVisible();
		await expect( fixed ).toBeVisible();
		await expect(
			page.locator( 'label[for="wcdp_donation_upsell_round_up"]' )
		).toContainText( '$0.70' );
		await expect(
			page.locator( 'label[for="wcdp_donation_upsell_fixed_percentage"]' )
		).toContainText( '$1.52' );

		await page
			.locator( '#wcdp_donation_upsell_round_up' )
			.check( { force: true } );
		await expect
			.poll( async () => parseMoney( await getOrderTotalText( page ) ) )
			.toBeCloseTo( 11, 2 );
		await expect(
			page
				.locator( '.woocommerce-checkout-review-order-table' )
				.getByText( 'Round up donation' )
		).toBeVisible();

		await page
			.locator( '#wcdp_donation_upsell_fixed_percentage' )
			.check( { force: true } );
		await expect
			.poll( async () => parseMoney( await getOrderTotalText( page ) ) )
			.toBeCloseTo( 12.52, 2 );
		await expect(
			page
				.locator( '.woocommerce-checkout-review-order-table' )
				.getByText( 'Donation', {
					exact: true,
				} )
		).toBeVisible();

		await page
			.locator( '#wcdp_donation_upsell_round_up' )
			.uncheck( { force: true } );
		await expect
			.poll( async () => parseMoney( await getOrderTotalText( page ) ) )
			.toBeCloseTo( 11.82, 2 );
	} );

	test( 'does not render upsells on donation-only checkouts', async ( {
		page,
		fixtures,
	} ) => {
		enableUpsells();
		await page.goto( fixtures.products.simple.url );
		await page
			.locator( '.wcdp-form input[name="wcdp-donation-amount"]' )
			.fill( '10' );
		await page
			.locator( '.wcdp-form button.wcdp-button.wcdp-right' )
			.click();
		await expect( page.locator( 'form.checkout' ) ).toBeVisible();

		await expect(
			page.locator( '#wcdp_donation_upsell_round_up' )
		).toHaveCount( 0 );
		await expect(
			page.locator( '#wcdp_donation_upsell_fixed_percentage' )
		).toHaveCount( 0 );
	} );
} );
