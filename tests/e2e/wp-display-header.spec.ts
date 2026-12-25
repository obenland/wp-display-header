import type { Page } from '@playwright/test';
import {
	expect,
	expectHeader,
	openBlockEditor,
	saveInBlockEditor,
	test,
	wp,
	type Site,
} from './utils';

/**
 * Submits a classic edit screen and waits for WordPress to confirm it.
 *
 * @param page   Edit screen.
 * @param button Label of the button.
 * @param notice Confirmation.
 */
async function submit(
	page: Page,
	button: string,
	notice: string
): Promise< void > {
	await page.getByRole( 'button', { name: button, exact: true } ).click();
	await expect( page.getByText( notice ).first() ).toBeVisible();
}

test.describe( 'choosing a header image', () => {
	const names = {
		post: 'a post',
		page: 'a page',
		posts_page: 'the posts page',
	};

	for ( const name of Object.keys( names ) as Array< keyof typeof names > ) {
		test( `${ names[ name ] } shows the header chosen in the block editor`, async ( {
			page,
			site,
		} ) => {
			const editUrl = `/wp-admin/post.php?post=${ site.posts[ name ] }&action=edit`;
			const { green } = site.images;

			await openBlockEditor( page, editUrl );
			await expect(
				page.getByRole( 'radio', { name: 'Default:' } )
			).toBeChecked();
			await page.getByRole( 'radio', { name: 'green.png' } ).check();
			await saveInBlockEditor( page );

			await expectHeader( page, site.postUrls[ name ], green );
			await expectHeader( page, site.postUrls.book, site.images.site );
			await openBlockEditor( page, editUrl );
			await expect(
				page.getByRole( 'radio', { name: 'green.png' } )
			).toBeChecked();
		} );
	}

	const screens: Array< {
		name: string;
		editUrl: ( site: Site ) => string;
		viewUrl: ( site: Site ) => string;
		button: string;
		notice: string;
	} > = [
		{
			name: 'an item of a custom post type',
			editUrl: ( site ) =>
				`/wp-admin/post.php?post=${ site.posts.book }&action=edit`,
			viewUrl: ( site ) => site.postUrls.book,
			button: 'Update',
			notice: 'Post updated.',
		},
		{
			name: 'a media item',
			editUrl: ( site ) =>
				`/wp-admin/post.php?post=${ site.posts.media }&action=edit`,
			viewUrl: ( site ) => site.postUrls.media,
			button: 'Update',
			notice: 'Media file updated.',
		},
		{
			name: 'a category',
			editUrl: ( site ) =>
				`/wp-admin/term.php?taxonomy=category&tag_ID=${ site.terms.category }`,
			viewUrl: ( site ) => site.termUrls.category,
			button: 'Update',
			notice: 'Category updated.',
		},
		{
			name: 'a tag',
			editUrl: ( site ) =>
				`/wp-admin/term.php?taxonomy=post_tag&tag_ID=${ site.terms.post_tag }`,
			viewUrl: ( site ) => site.termUrls.post_tag,
			button: 'Update',
			notice: 'Tag updated.',
		},
		{
			name: 'a term of a custom taxonomy',
			editUrl: ( site ) =>
				`/wp-admin/term.php?taxonomy=genre&tag_ID=${ site.terms.genre }`,
			viewUrl: ( site ) => site.termUrls.genre,
			button: 'Update',
			notice: 'Item updated.',
		},
		{
			name: 'one’s own author page',
			editUrl: () => '/wp-admin/profile.php',
			viewUrl: ( site ) => site.userUrls.admin,
			button: 'Update Profile',
			notice: 'Profile updated.',
		},
		{
			name: 'another user’s author page',
			editUrl: ( site ) =>
				`/wp-admin/user-edit.php?user_id=${ site.users.author }`,
			viewUrl: ( site ) => site.userUrls.author,
			button: 'Update User',
			notice: 'User updated.',
		},
	];

	for ( const { name, editUrl, viewUrl, button, notice } of screens ) {
		test( `${ name } shows the header chosen on its edit screen`, async ( {
			page,
			site,
		} ) => {
			const { green } = site.images;

			await expectHeader( page, viewUrl( site ), site.images.site );

			await page.goto( editUrl( site ) );
			await expect(
				page.getByRole( 'radio', { name: 'Default:' } )
			).toBeChecked();
			// The plugin's stylesheet puts the images next to each other.
			await expect( page.locator( '.default-header' ).first() ).toHaveCSS(
				'float',
				'left'
			);
			await page.getByRole( 'radio', { name: 'green.png' } ).check();
			await submit( page, button, notice );

			await expectHeader( page, viewUrl( site ), green );
			await page.goto( editUrl( site ) );
			await expect(
				page.getByRole( 'radio', { name: 'green.png' } )
			).toBeChecked();
		} );
	}
} );

test.describe( 'other options', () => {
	test( 'Default brings back the site’s header, also in the block editor', async ( {
		page,
		site,
	} ) => {
		const id = site.posts.post;
		wp( [
			'post',
			'meta',
			'add',
			`${ id }`,
			'_wpdh_display_header',
			site.images.green.url,
		] );
		await expectHeader( page, site.postUrls.post, site.images.green );

		await openBlockEditor(
			page,
			`/wp-admin/post.php?post=${ id }&action=edit`
		);
		await page.getByLabel( 'Default: Show the site’s header' ).check();
		await saveInBlockEditor( page );

		await expectHeader( page, site.postUrls.post, site.images.site );
	} );

	test( 'None hides the header', async ( { page, site } ) => {
		await expectHeader( page, site.postUrls.book, site.images.site );

		await page.goto(
			`/wp-admin/post.php?post=${ site.posts.book }&action=edit`
		);
		await page.getByLabel( 'None: Show no header image.' ).check();
		await submit( page, 'Update', 'Post updated.' );

		await page.goto( site.postUrls.book );
		await expect(
			page.getByRole( 'heading', { name: 'E2E book' } )
		).toBeVisible();
		await expect( page.locator( '#wp-custom-header' ) ).toHaveCount( 0 );
	} );

	test( 'Random shows one of the available headers, even if the site has none', async ( {
		page,
		site,
	} ) => {
		wp( [ 'theme', 'mod', 'set', 'header_image', 'remove-header' ] );

		await page.goto(
			`/wp-admin/post.php?post=${ site.posts.book }&action=edit`
		);
		await page
			.getByLabel( 'Random: Show a different image on each page.' )
			.check();
		await submit( page, 'Update', 'Post updated.' );
		await expect(
			page.getByRole( 'radio', { name: 'Random:' } )
		).toBeChecked();
		const available = await page
			.locator( '.default-header input' )
			.evaluateAll( ( inputs ) =>
				inputs.map( ( input ) => ( input as HTMLInputElement ).value )
			);
		expect( available ).toContain( site.images.green.url );

		await page.goto( site.postUrls.book );
		expect( available ).toContain(
			await page.locator( '#wp-custom-header img' ).getAttribute( 'src' )
		);
	} );

	test( 'the theme’s own header image can be chosen', async ( {
		page,
		site,
	} ) => {
		await page.goto(
			`/wp-admin/post.php?post=${ site.posts.book }&action=edit`
		);
		await page
			.getByRole( 'radio', { name: 'Default Header Image' } )
			.check();
		await submit( page, 'Update', 'Post updated.' );

		await page.goto( site.postUrls.book );
		const header = page.locator( '#wp-custom-header img' );
		await expect( header ).toHaveAttribute(
			'src',
			/\/wp-content\/themes\/twentyseventeen\/assets\/images\/header\.jpg$/
		);
		await expect( header ).toHaveAttribute( 'width', '2000' );
		await expect( header ).toHaveAttribute( 'height', '1200' );
		await expect( header ).toHaveAttribute( 'alt', '' );
	} );

	test( 'a header added by other code keeps its encoded address', async ( {
		page,
		site,
	} ) => {
		await page.goto(
			`/wp-admin/post.php?post=${ site.posts.book }&action=edit`
		);
		await page
			.getByRole( 'radio', { name: 'Header added by code' } )
			.check();
		await submit( page, 'Update', 'Post updated.' );

		await page.goto( site.postUrls.book );
		await expect( page.locator( '#wp-custom-header img' ) ).toHaveAttribute(
			'src',
			/\/gr%C3%BCn%20sky\.jpg$/
		);
	} );
} );

test.describe( 'themes', () => {
	test( 'a theme without header images offers to upload one and shows the site’s header instead of a random one', async ( {
		page,
		site,
	} ) => {
		const { site: siteHeader } = site.images;

		await page.goto(
			`/wp-admin/post.php?post=${ site.posts.book }&action=edit`
		);
		await page.getByRole( 'radio', { name: 'Random:' } ).check();
		await submit( page, 'Update', 'Post updated.' );

		wp( [
			'eval',
			`switch_theme( 'header-support' ); set_theme_mod( 'header_image', '${ siteHeader.url }' );`,
		] );

		await page.goto( site.postUrls.book );
		await expect(
			page.getByRole( 'img', { name: 'Header' } )
		).toHaveAttribute( 'src', siteHeader.url );

		await page.goto(
			`/wp-admin/post.php?post=${ site.posts.book }&action=edit`
		);
		await page
			.getByRole( 'link', { name: 'upload a header image' } )
			.click();
		await expect(
			page.getByRole( 'heading', { name: 'Custom Header', exact: true } )
		).toBeVisible();
	} );

	test( 'the plugin needs a theme with custom headers', async ( {
		page,
		site,
	} ) => {
		wp( [
			'eval',
			`deactivate_plugins( 'wp-display-header/wp-display-header.php' ); switch_theme( 'no-header-support' );`,
		] );

		await page.goto( '/wp-admin/plugins.php' );
		await page
			.getByRole( 'link', {
				name: 'Activate WP Display Header',
				exact: true,
			} )
			.click();
		await expect(
			page.getByText(
				'Your current theme does not support Custom Headers.'
			)
		).toBeVisible();

		wp( [ 'theme', 'activate', 'twentyseventeen' ] );

		await page.goto( '/wp-admin/plugins.php' );
		await page
			.getByRole( 'link', {
				name: 'Activate WP Display Header',
				exact: true,
			} )
			.click();
		await expect(
			page.getByRole( 'link', {
				name: 'Deactivate WP Display Header',
				exact: true,
			} )
		).toBeVisible();
		await page.goto(
			`/wp-admin/post.php?post=${ site.posts.book }&action=edit`
		);
		await expect(
			page.getByRole( 'radio', { name: 'Random:' } )
		).toBeVisible();

		wp( [ 'theme', 'activate', 'no-header-support' ] );

		await page.goto(
			`/wp-admin/post.php?post=${ site.posts.book }&action=edit`
		);
		await expect(
			page.getByRole( 'button', { name: 'Update', exact: true } )
		).toBeVisible();
		await expect(
			page.getByRole( 'radio', { name: 'Random:' } )
		).toHaveCount( 0 );
	} );
} );

test( 'the Plugins screen links to the donation page', async ( {
	page,
	site,
} ) => {
	const row = page
		.getByRole( 'row' )
		.filter( { hasText: 'WP Display Header' } );

	await page.goto( '/wp-admin/plugins.php' );
	await expect(
		row.getByRole( 'link', { name: 'Donate', exact: true } )
	).toHaveAttribute(
		'href',
		'https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=MWUA92KA2TL6Q'
	);

	// The plugin does nothing else with a theme that has no custom headers.
	wp( [
		'eval',
		`switch_theme( 'no-header-support' ); update_user_meta( ${ site.users.admin }, 'locale', 'de_DE' );`,
	] );
	await page.goto( '/wp-admin/plugins.php' );
	await expect(
		row.getByRole( 'link', { name: 'Spenden', exact: true } )
	).toBeVisible();

	// Searching replaces the rows with ones rendered by admin-ajax.php.
	await page.locator( '#plugin-search-input' ).fill( 'display' );
	await expect( page.locator( '.subtitle' ) ).toContainText( 'display' );
	await expect(
		row.getByRole( 'link', { name: 'Spenden', exact: true } )
	).toBeVisible();
} );

test( 'the edit screens of comments and links have no header selection', async ( {
	page,
	site,
} ) => {
	await page.goto(
		`/wp-admin/comment.php?action=editcomment&c=${ site.comment }`
	);
	await expect(
		page.getByRole( 'heading', { name: 'Edit Comment' } )
	).toBeVisible();
	await expect( page.getByRole( 'radio', { name: 'Random:' } ) ).toHaveCount(
		0
	);

	await page.goto( `/wp-admin/link.php?action=edit&link_id=${ site.link }` );
	await expect(
		page.getByRole( 'heading', { name: 'Edit Link' } )
	).toBeVisible();
	await expect( page.getByRole( 'radio', { name: 'Random:' } ) ).toHaveCount(
		0
	);
} );

test( 'the edit screens are translated', async ( { page, site } ) => {
	wp( [
		'eval',
		`switch_theme( 'header-support' ); update_user_meta( ${ site.users.admin }, 'locale', 'de_DE' );`,
	] );

	await page.goto(
		`/wp-admin/post.php?post=${ site.posts.book }&action=edit`
	);
	await expect(
		page.getByRole( 'link', { name: 'lade ein Kopfzeilen-Bild hoch' } )
	).toBeVisible();
} );

test( 'deleting the plugin removes the chosen headers', async ( {
	page,
	site,
} ) => {
	const { green } = site.images;
	wp( [
		'eval',
		`
		update_post_meta( ${ site.posts.book }, '_wpdh_display_header', '${ green.url }' );
		update_user_meta( ${ site.users.author }, 'wp-display-header', '${ green.url }' );
		update_option( 'wpdh_tax_meta', array( get_term( ${ site.terms.genre } )->term_taxonomy_id => '${ green.url }' ) );
		mkdir( WP_PLUGIN_DIR . '/wp-display-header-copy' );
		foreach ( array( 'wp-display-header.php', 'uninstall.php' ) as $file ) {
			copy( WP_PLUGIN_DIR . "/wp-display-header/$file", WP_PLUGIN_DIR . "/wp-display-header-copy/$file" );
		}
		`,
	] );
	const views = [
		site.postUrls.book,
		site.userUrls.author,
		site.termUrls.genre,
	];
	for ( const url of views ) {
		await expectHeader( page, url, green );
	}

	// Deletes an inactive copy, because the plugin itself is the working copy of the repository.
	await page.goto( '/wp-admin/plugins.php' );
	page.once( 'dialog', ( dialog ) => dialog.accept() );
	await page
		.getByRole( 'link', { name: 'Delete WP Display Header', exact: true } )
		.click();
	await expect(
		page.getByText( 'WP Display Header was successfully deleted.' )
	).toBeVisible();

	for ( const url of views ) {
		await expectHeader( page, url, site.images.site );
	}
} );
