import { execFileSync } from 'node:child_process';
import {
	test as base,
	expect,
	type APIRequestContext,
	type Page,
} from '@playwright/test';

type Image = { id: number; url: string; width: number; height: number };
type PostName = 'post' | 'page' | 'book' | 'media' | 'posts_page';
type TermName = 'category' | 'post_tag' | 'genre';
type UserName = 'admin' | 'author';

/**
 * IDs and addresses of the content that `wpdh_e2e_set_up()` creates.
 */
export type Site = {
	images: Record< 'site' | 'green' | 'blue', Image >;
	posts: Record< PostName, number >;
	postUrls: Record< PostName, string >;
	terms: Record< TermName, number >;
	termUrls: Record< TermName, string >;
	users: Record< UserName, number >;
	userUrls: Record< UserName, string >;
	comment: number;
	link: number;
};

let container = '';

/**
 * Runs a WP-CLI command on the site, returning what it prints.
 *
 * Talks to the container directly. `wp-env run` takes longer, so it only looks up the container.
 *
 * @param args Arguments to append after `wp`.
 */
export function wp( args: string[] ): string {
	container ||= execFileSync(
		'node_modules/.bin/wp-env',
		[ 'run', 'cli', 'hostname' ],
		{ stdio: [ 'ignore', 'pipe', 'pipe' ] }
	)
		.toString()
		.trim();

	return execFileSync( 'docker', [ 'exec', container, 'wp', ...args ], {
		stdio: [ 'ignore', 'pipe', 'pipe' ],
	} )
		.toString()
		.trim();
}

type SharedSite = {
	site: Site;
	/** Session of the administrator. */
	session: Awaited< ReturnType< APIRequestContext[ 'storageState' ] > >;
};

/**
 * Test function whose tests share their site content and an administrator who is logged in.
 *
 * Tests may change which headers are chosen, the site's header, the theme, the administrator's
 * language and whether the plugin is active. All of that is restored after each test.
 */
export const test = base.extend< { site: Site }, { sharedSite: SharedSite } >( {
	sharedSite: [
		async ( { playwright }, use, { project } ) => {
			const site = JSON.parse( wp( [ 'eval', 'wpdh_e2e_set_up();' ] ) );

			// Skips the login screen, whose script moves the focus while the fields are being filled.
			const request = await playwright.request.newContext( {
				baseURL: project.use.baseURL,
			} );
			const login = await request.post( '/wp-login.php', {
				form: { log: 'admin', pwd: 'password' },
				maxRedirects: 0,
			} );
			expect( login.status() ).toBe( 302 );
			const session = await request.storageState();
			await request.dispose();

			await use( { site, session } );
			wp( [ 'eval', 'wpdh_e2e_tear_down();' ] );
		},
		{ scope: 'worker' },
	],

	storageState: ( { sharedSite }, use ) => use( sharedSite.session ),

	site: async ( { sharedSite, request }, use ) => {
		await use( sharedSite.site );
		await expect(
			await request.post( '/wp-admin/admin-ajax.php', {
				form: { action: 'wpdh_e2e_reset' },
			} )
		).toBeOK();
	},
} );

/**
 * Checks that a page shows the given header image to visitors.
 *
 * @param page  Browser page.
 * @param url   Address to open.
 * @param image Expected header image.
 */
export async function expectHeader(
	page: Page,
	url: string,
	image: Image
): Promise< void > {
	await page.goto( url );

	const header = page.locator( '#wp-custom-header img' );
	await expect( header ).toHaveAttribute( 'src', image.url );
	await expect( header ).toHaveAttribute( 'width', String( image.width ) );
	await expect( header ).toHaveAttribute( 'height', String( image.height ) );

	// Browsers may pick another size of the image, but it has to be the same image.
	const name = image.url.replace( /\.png$/, '' );
	await expect
		.poll( () =>
			header.evaluate( ( img: HTMLImageElement ) => img.currentSrc )
		)
		.toContain( name );
}

/**
 * Opens a post in the block editor, with its meta boxes in view.
 *
 * @param page Browser page.
 * @param url  Address of the edit screen.
 */
export async function openBlockEditor(
	page: Page,
	url: string
): Promise< void > {
	await page.goto( url );
	await page.waitForFunction( () =>
		( window as any ).wp?.data?.select( 'core/editor' )?.getCurrentPostId()
	);
	await page.evaluate( () => {
		const preferences = ( window as any ).wp.data.dispatch(
			'core/preferences'
		);
		preferences.set( 'core/edit-post', 'welcomeGuide', false );
		preferences.set( 'core/edit-post', 'metaBoxesMainIsOpen', true );
	} );
}

/**
 * Saves the post that is open in the block editor, including its meta boxes.
 *
 * @param page Browser page.
 */
export async function saveInBlockEditor( page: Page ): Promise< void > {
	const saved = page.waitForResponse( ( response ) =>
		response.url().includes( 'meta-box-loader' )
	);
	await page
		.getByRole( 'region', { name: 'Editor top bar' } )
		.getByRole( 'button', { name: 'Save', exact: true } )
		.click();
	expect( ( await saved ).status() ).toBeLessThan( 400 );
}

export { expect };
