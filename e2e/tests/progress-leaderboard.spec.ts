import { test, expect, setOption, clearWcdpCache } from './support';

test.describe( 'Progress bars and leaderboard', () => {
	test( 'renders all ten progress styles from the seeded revenue', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.progress.url );

		const renderedStyle: Record< number, number > = {
			1: 1,
			2: 2,
			3: 3,
			4: 2,
			5: 5,
			6: 6,
			7: 7,
			8: 8,
			9: 9,
			10: 10,
		};

		for ( let style = 1; style <= 10; style++ ) {
			await expect(
				page.locator(
					`.e2e-progress-${ style } .wcdp-progress-style-${ renderedStyle[ style ] }`
				)
			).toHaveCount( 1 );
		}

		const style1 = page.locator( '.e2e-progress-1' );
		await expect( style1 ).toContainText( '$185.00' );
		await expect( style1 ).toContainText( '$1,000.00' );

		await expect( page.locator( '.e2e-progress-10' ) ).toContainText(
			'18.5%'
		);
		await expect( page.locator( '.e2e-progress-error' ) ).toContainText(
			'Donations are not activated for this project.'
		);
	} );

	test( 'shows a future end date and the cheat amount', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.progress.url );

		const goal = page.locator( '.e2e-progress-goal' );
		await expect( goal ).toContainText( '$100.00' );
		await expect( goal ).toContainText( 'to go' );
	} );

	test( 'renders the source-scoped order counter', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.progress.url );

		const counter = page.locator( '.e2e-order-counter' );
		await expect( counter ).toContainText(
			'people have already contributed'
		);
		await expect( counter.locator( '.wcdp_order_count' ) ).toHaveText(
			String( fixtures.seed.orders )
		);
	} );

	test( 'renders leaderboard styles with seeded donors', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_enable_checkout_checkbox', 'no' );
		clearWcdpCache();
		await page.goto( fixtures.pages.leaderboard.url );

		const style1 = page.locator(
			'.e2e-leaderboard-1 .wcdp-leaderboard-s1'
		);
		const style2 = page.locator(
			'.e2e-leaderboard-2 .wcdp-leaderboard-s2'
		);
		await expect( style1.locator( '.wcdp-leaderboard-li' ) ).toHaveCount(
			fixtures.seed.orders
		);
		await expect( style2.locator( '.wcdp-leaderboard-li' ) ).toHaveCount(
			fixtures.seed.orders
		);

		await expect(
			style1.locator( '.wcdp-leaderboard-default-title' )
		).toHaveCount( fixtures.seed.orders );
		await expect( style1 ).toContainText( 'donated $100.00' );
		await expect( style1 ).toContainText( 'Alice donated $10.00' );
	} );

	test( 'uses checked/unchecked templates when the checkout checkbox is enabled', async ( {
		page,
		fixtures,
	} ) => {
		setOption( 'wcdp_enable_checkout_checkbox', 'yes' );
		await page.goto( fixtures.pages.leaderboard.url );

		const style1 = page.locator(
			'.e2e-leaderboard-1 .wcdp-leaderboard-s1'
		);
		await expect(
			style1.locator( '.wcdp-leaderboard-checked-title' )
		).toHaveCount( 1 );
		await expect(
			style1.locator( '.wcdp-leaderboard-checked-title' )
		).toContainText( 'Anonymous donor donated $100.00' );
		await expect(
			style1.locator( '.wcdp-leaderboard-unchecked-title' )
		).toHaveCount( fixtures.seed.orders - 1 );
	} );

	test( 'shows the configured fallback when no donations match', async ( {
		page,
		fixtures,
	} ) => {
		await page.goto( fixtures.pages.leaderboard.url );

		await expect(
			page.locator( '.e2e-leaderboard-fallback' )
		).toContainText( 'No donations yet' );
	} );
} );
