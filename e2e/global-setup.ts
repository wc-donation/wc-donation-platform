import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { chromium, type FullConfig } from '@playwright/test';

const e2eDir = __dirname;
const stateDir = path.join( e2eDir, '.state' );
const authDir = path.join( e2eDir, '.auth' );
const authFile = path.join( authDir, 'admin.json' );

function readConfig(): {
	baseURL: string;
	adminUser: string;
	adminPassword: string;
} {
	const configFile = path.join( stateDir, 'config.json' );
	if ( ! fs.existsSync( configFile ) ) {
		throw new Error(
			`Missing ${ configFile }. Run "pnpm e2e:setup" first or unset E2E_SKIP_SETUP.`
		);
	}
	return JSON.parse( fs.readFileSync( configFile, 'utf8' ) );
}

export default async function globalSetup(
	config: FullConfig
): Promise< void > {
	if ( process.env.E2E_SKIP_SETUP !== '1' ) {
		execFileSync( 'bash', [ path.join( e2eDir, 'bin', 'setup.sh' ) ], {
			stdio: 'inherit',
			env: process.env,
		} );
	}

	const saved = readConfig();
	const baseURL =
		process.env.E2E_BASE_URL ||
		config.projects[ 0 ]?.use?.baseURL ||
		saved.baseURL;

	fs.mkdirSync( authDir, { recursive: true } );

	if ( process.env.E2E_SKIP_SETUP === '1' && fs.existsSync( authFile ) ) {
		return;
	}

	const browser = await chromium.launch();
	const page = await browser.newPage( { baseURL } );

	await page.goto( '/wp-login.php' );
	await page.locator( '#user_login' ).fill( saved.adminUser );
	await page.locator( '#user_pass' ).fill( saved.adminPassword );
	await Promise.all( [
		page.waitForURL( /\/wp-admin\//, { timeout: 30_000 } ),
		page.locator( '#wp-submit' ).click(),
	] );

	await page.context().storageState( { path: authFile } );
	await browser.close();
}
