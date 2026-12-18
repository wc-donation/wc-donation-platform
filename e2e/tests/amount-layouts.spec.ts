import {
	test,
	expect,
	setProductMeta,
	getOrderTotalText,
	parseMoney,
} from './support';

test.describe( 'Donation amount layouts and validation', () => {
	test( 'layout 0 renders a numeric input with min, max and step', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.products.simple.url );

		const input = page.locator(
			'.wcdp-form input[name="wcdp-donation-amount"]'
		);
		await expect( input ).toBeVisible();
		await expect( input ).toHaveAttribute( 'min', '3' );
		await expect( input ).toHaveAttribute( 'max', '50000' );
		await expect( input ).toHaveAttribute( 'step', '0.01' );
		await expect(
			page.locator( '.wcdp-form input.wcdp-range' )
		).toHaveCount( 0 );
		await expect(
			page.locator( '.wcdp-form input.wcdp_amount_suggestion' )
		).toHaveCount( 0 );
	} );

	test( 'layout 1 renders suggestion buttons and syncs the custom amount field', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.products.suggestions.url );

		await expect(
			page.locator( '.wcdp-form input.wcdp_amount_suggestion' )
		).toHaveCount( 4 );
		await expect(
			page.locator( '.wcdp-form input.wcdp_value_other' )
		).toHaveCount( 1 );

		await page
			.locator( '.wcdp-form input.wcdp_amount_25' )
			.check( { force: true } );
		await expect(
			page.locator( '.wcdp-form input[name="wcdp-donation-amount"]' )
		).toHaveValue( '25' );

		await page
			.locator( '.wcdp-form input.wcdp_value_other' )
			.check( { force: true } );
		await expect(
			page.locator( '.wcdp-form input[name="wcdp-donation-amount"]' )
		).toHaveValue( '' );

		await page
			.locator( '.wcdp-form input[name="wcdp-donation-amount"]' )
			.fill( '12.50' );
		await page
			.locator( '.wcdp-form button.wcdp-button.wcdp-right' )
			.click();
		await expect( page.locator( 'form.checkout' ) ).toBeVisible();

		const total = await getOrderTotalText( page );
		expect( parseMoney( total ) ).toBeCloseTo( 12.5, 2 );
	} );

	test( 'layout 2 renders a range slider that updates the amount field', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.products.range.url );

		const range = page.locator( '.wcdp-form input.wcdp-range' );
		await expect( range ).toBeVisible();
		await expect( range ).toHaveAttribute( 'min', '3' );
		await expect( range ).toHaveAttribute( 'max', '500' );

		await range.evaluate( ( element ) => {
			const input = element as HTMLInputElement;
			input.value = '100';
			input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		} );

		await expect(
			page.locator( '.wcdp-form input[name="wcdp-donation-amount"]' )
		).toHaveValue( '100' );
	} );

	test( 'shows validation messages for empty, too low and too high amounts', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.style1.url );

		const input = page.locator(
			'.wcdp-form input[name="wcdp-donation-amount"]'
		);
		const next = page.locator( '#wcdp-ajax-button' );
		const notice = page.locator( '.wcdp-amount-notice' );

		await input.fill( '1' );
		await next.click();
		await expect( notice ).toBeVisible();
		await expect( notice ).toContainText( 'at least 3' );

		await input.fill( '60000' );
		await next.click();
		await expect( notice ).toContainText(
			'Maximum donation amount is 50000'
		);

		await input.fill( '' );
		await next.click();
		await expect( notice ).toContainText(
			'Please provide a donation amount above'
		);

		await input.fill( '25' );
		await next.click();
		await expect( page.locator( '#wcdp-step-2' ) ).toBeVisible();
		await expect( notice ).toBeHidden();
	} );

	test( 'variable products offer variation buttons and update the variation id', async ( {
		page,
		fixtures,
	} ) => {
		try {
			await page.goto( fixtures.products.variable.url );

			const options = page.locator( '.wcdp-form .wcdp_su input' );
			await expect( options ).toHaveCount( 2 );

			await page
				.locator( '.wcdp-form input[name="wcdp-donation-amount"]' )
				.fill( '10' );
			await page
				.locator( '.wcdp-form .wcdp_su input[value="S"]' )
				.check( { force: true } );
			await expect(
				page.locator( '.wcdp-form input[name="variation_id"]' )
			).not.toHaveValue( '' );

			await page
				.locator( '.wcdp-form button.wcdp-button.wcdp-right' )
				.click();
			await expect( page.locator( 'form.checkout' ) ).toBeVisible();
		} finally {
			setProductMeta(
				fixtures.products.variable.id,
				'wcdp-settings[wcdp-attr-size]',
				'0'
			);
		}
	} );

	test( 'variable products can switch an attribute to a dropdown layout', async ( {
		page,
		fixtures,
	} ) => {
		try {
			setProductMeta(
				fixtures.products.variable.id,
				'wcdp-settings[wcdp-attr-size]',
				'1'
			);
			await page.goto( fixtures.products.variable.url );

			const select = page.locator(
				'.wcdp-form .variations select[name="attribute_size"]'
			);
			await expect( select ).toBeVisible();
			await expect( page.locator( '.wcdp-form .wcdp_su' ) ).toHaveCount(
				0
			);

			await select.selectOption( 'M' );
			await expect(
				page.locator( '.wcdp-form input[name="variation_id"]' )
			).not.toHaveValue( '' );
		} finally {
			setProductMeta(
				fixtures.products.variable.id,
				'wcdp-settings[wcdp-attr-size]',
				'0'
			);
		}
	} );

	test( 'grouped products render one choice per donable child product', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.products.grouped.url );

		const choices = page.locator(
			'.wcdp-product-choice input[name="wcdp_products"]'
		);
		await expect( choices ).toHaveCount( 2 );

		await page
			.locator( '.wcdp-form input[name="wcdp-donation-amount"]' )
			.fill( '10' );
		await choices.first().check( { force: true } );
		await page
			.locator( '.wcdp-form button.wcdp-button.wcdp-right' )
			.click();
		await expect( page.locator( 'form.checkout' ) ).toBeVisible();
	} );
} );
