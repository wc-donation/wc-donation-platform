import type { Page } from '@playwright/test';
import { test, expect, setOption, addDonationViaProductPage } from './support';

async function buttonCaption(
	page: Page,
	selector: string
): Promise< string > {
	const locator = page.locator( selector );
	const value = ( await locator.getAttribute( 'value' ) ) ?? '';
	const text = ( await locator.textContent() ) ?? '';
	return `${ value } ${ text }`.trim();
}

test.describe( 'Compatibility and wording', () => {
	test( 'donation wording is applied when compatibility mode is off', async ( {
		page,
		fixtures,
	} ) => {
		await addDonationViaProductPage(
			page,
			fixtures.products.simple.url,
			10
		);

		expect( await buttonCaption( page, '#place_order' ) ).toContain(
			'Donate now'
		);

		await page.goto( fixtures.urls.shop );
		const donationLink = page.getByRole( 'link', {
			name: /Add to cart.*E2E Donation Simple/,
		} );
		await expect( donationLink ).toHaveText( 'Learn more' );

		const regularLink = page.getByRole( 'link', {
			name: /Add to cart.*E2E Regular Product/,
		} );
		await expect( regularLink ).toHaveText( 'Add to cart' );
	} );

	test( 'compatibility mode restores shop and checkout wording', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_compatibility_mode', 'yes' );
		await addDonationViaProductPage(
			page,
			fixtures.products.simple.url,
			10
		);

		expect( await buttonCaption( page, '#place_order' ) ).toContain(
			'Place order'
		);
		await expect(
			page.locator( 'label[for="order_comments"]' )
		).toContainText( 'Order notes' );

		await page.goto( fixtures.urls.shop );
		const donationLink = page.getByRole( 'link', {
			name: /Add to cart.*E2E Donation Simple/,
		} );
		await expect( donationLink ).toHaveText( 'Add to cart' );
	} );
} );
