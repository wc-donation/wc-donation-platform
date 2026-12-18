import path from 'node:path';
import { defineConfig, devices } from '@playwright/test';

const e2eDir = __dirname;
const baseURL = process.env.E2E_BASE_URL || 'http://localhost:8080';

export default defineConfig( {
	testDir: path.join( e2eDir, 'tests' ),
	outputDir: path.join( e2eDir, '.artifacts' ),
	globalSetup: path.join( e2eDir, 'global-setup.ts' ),
	timeout: 90_000,
	expect: {
		timeout: 15_000,
	},
	fullyParallel: false,
	workers: 1,
	forbidOnly: Boolean( process.env.CI ),
	retries: process.env.CI ? 1 : 0,
	reporter: process.env.CI
		? [
				[ 'list' ],
				[
					'html',
					{
						open: 'never',
						outputFolder: path.join(
							e2eDir,
							'.artifacts',
							'html-report'
						),
					},
				],
			]
		: [ [ 'list' ] ],
	use: {
		baseURL,
		headless: true,
		viewport: { width: 1440, height: 1000 },
		ignoreHTTPSErrors: true,
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
		video: 'retain-on-failure',
	},
	projects: [
		{
			name: 'chromium',
			use: { ...devices[ 'Desktop Chrome' ] },
		},
	],
} );
