import { execFileSync } from 'node:child_process';
import { test as base, expect, type Page } from '@playwright/test';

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

/**
 * Runs a wp-cli command inside the wp-env container, returning its stdout.
 *
 * Each argument is passed through individually (no shell interpolation),
 * so URLs / titles / paths with spaces or quotes don't need escaping and
 * an unsanitised value can't smuggle additional shell commands.
 *
 * @param args Arguments to append after `wp` in the container.
 */
export function wp( args: string[] ): string {
	return execFileSync(
		'npx',
		[ '--no-install', 'wp-env', 'run', 'cli', 'wp', ...args ],
		{
			stdio: [ 'ignore', 'pipe', 'pipe' ],
			cwd: process.cwd(),
		}
	)
		.toString()
		.trim();
}

/**
 * Test function that gives each test its own site content and an administrator who is logged in.
 */
export const test = base.extend< { site: Site } >( {
	site: async ( { page }, use ) => {
		const site = JSON.parse( wp( [ 'eval', 'wpdh_e2e_set_up();' ] ) );

		// No test may depend on another server, such as the one for avatars.
		await page.route( /^https?:\/\/(?!localhost[:/])/, ( route ) =>
			route.abort()
		);

		// Skips the login screen, whose script moves the focus while the fields are being filled.
		const login = await page.request.post( '/wp-login.php', {
			form: { log: 'admin', pwd: 'password' },
			maxRedirects: 0,
		} );
		expect( login.status() ).toBe( 302 );

		await use( site );
		wp( [ 'eval', 'wpdh_e2e_tear_down();' ] );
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
