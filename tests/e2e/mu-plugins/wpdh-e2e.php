<?php
/**
 * Site content for the e2e tests, and code of the kind that other plugins add.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

// No test may depend on another server, such as the one for updates.
define( 'WP_HTTP_BLOCK_EXTERNAL', true );

add_action(
	'init',
	static function (): void {
		register_post_type(
			'book',
			array(
				'label'    => 'Books',
				'public'   => true,
				'supports' => array( 'title' ),
			)
		);
		register_taxonomy(
			'genre',
			'book',
			array(
				'label'  => 'Genres',
				'public' => true,
			)
		);
	}
);

add_filter(
	'wpdh_get_headers',
	static function ( array $headers ): array {
		if ( 'twentyseventeen' === get_stylesheet() ) {
			$headers['e2e'] = array(
				'url'           => home_url( '/gr%C3%BCn%20sky.jpg' ),
				'thumbnail_url' => includes_url( 'images/media/default.png' ),
				'description'   => 'Header added by code',
			);
		}

		return $headers;
	}
);

// A request to the running site is ten times as fast as a WP-CLI command.
add_action( 'wp_ajax_wpdh_e2e_reset', 'wpdh_e2e_reset' );

/**
 * Uploads an image and makes it one of the theme's header images.
 *
 * @param string $name   File name.
 * @param int    $width  Width of the image.
 * @param int    $height Height of the image.
 * @return array<string, int|string>
 */
function wpdh_e2e_upload_header( string $name, int $width, int $height ): array {
	require_once ABSPATH . 'wp-admin/includes/image.php';

	ob_start();
	imagepng( imagecreatetruecolor( $width, $height ) );
	$file = wp_upload_bits( $name, null, (string) ob_get_clean() );
	$id   = wp_insert_attachment(
		array(
			'post_title'     => $name,
			'post_mime_type' => 'image/png',
			'guid'           => $file['url'],
			'meta_input'     => array( '_wp_attachment_is_custom_header' => 'twentyseventeen' ),
		),
		$file['file']
	);
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );

	return array(
		'id'     => $id,
		'url'    => $file['url'],
		'width'  => $width,
		'height' => $height,
	);
}

/**
 * Creates the content that all tests share, and prints where to find it as JSON.
 */
function wpdh_e2e_set_up(): void {
	require_once ABSPATH . 'wp-admin/includes/bookmark.php';

	switch_theme( 'twentyseventeen' );
	wpdh_e2e_tear_down();

	$images = array(
		'site'  => wpdh_e2e_upload_header( 'site.png', 1000, 250 ),
		'green' => wpdh_e2e_upload_header( 'green.png', 1200, 300 ),
		'blue'  => wpdh_e2e_upload_header( 'blue.png', 900, 200 ),
	);
	update_post_meta( $images['site']['id'], '_wp_attachment_image_alt', 'Header of the site' );
	set_theme_mod(
		'header_image_data',
		(object) array(
			'attachment_id' => $images['site']['id'],
			'url'           => $images['site']['url'],
			'thumbnail_url' => $images['site']['url'],
			'width'         => $images['site']['width'],
			'height'        => $images['site']['height'],
		)
	);

	$author = wp_insert_user(
		array(
			'user_login' => 'wpdh-author',
			'user_pass'  => wp_generate_password(),
			'user_email' => 'wpdh-author@example.com',
			'role'       => 'author',
		)
	);
	$admin  = get_user_by( 'login', 'admin' )->ID;
	$terms  = array();
	foreach ( array( 'category', 'post_tag', 'genre' ) as $taxonomy ) {
		$terms[ $taxonomy ] = wp_insert_term( "E2E {$taxonomy}", $taxonomy )['term_id'];
	}

	$posts = array( 'media' => $images['blue']['id'] );
	foreach ( array( 'post', 'page', 'book', 'posts_page' ) as $name ) {
		$posts[ $name ] = wp_insert_post(
			array(
				'post_title'  => "E2E {$name}",
				'post_type'   => 'posts_page' === $name ? 'page' : $name,
				'post_status' => 'publish',
				'post_author' => 'post' === $name ? $author : $admin,
			)
		);
	}
	$admin_post = wp_insert_post(
		array(
			'post_title'  => 'E2E post by the administrator',
			'post_status' => 'publish',
			'post_author' => $admin,
		)
	);
	wp_set_object_terms( $posts['post'], $terms['category'], 'category' );
	wp_set_object_terms( $posts['post'], $terms['post_tag'], 'post_tag' );
	wp_set_object_terms( $posts['book'], $terms['genre'], 'genre' );

	$comment = wp_insert_comment(
		array(
			'comment_post_ID' => $posts['post'],
			'comment_content' => 'E2E comment',
		)
	);
	$link    = wp_insert_link(
		array(
			'link_name' => 'E2E link',
			'link_url'  => 'https://example.com/',
		)
	);

	update_option( 'show_on_front', 'page' );
	update_option( 'page_for_posts', $posts['posts_page'] );
	update_option( 'wp_attachment_pages_enabled', '1' );
	update_option( 'link_manager_enabled', '1' );
	update_option(
		'wpdh_e2e_content',
		array(
			'header' => $images['site']['url'],
			'posts'  => array_merge( array_values( $posts ), array( $admin_post ), array_column( $images, 'id' ) ),
			'terms'  => $terms,
			'user'   => $author,
			'link'   => $link,
		)
	);
	wpdh_e2e_reset();

	echo wp_json_encode(
		array(
			'images'   => $images,
			'posts'    => $posts,
			'terms'    => $terms,
			'users'    => array(
				'admin'  => $admin,
				'author' => $author,
			),
			'comment'  => $comment,
			'link'     => $link,
			'postUrls' => array_map( 'get_permalink', $posts ),
			'termUrls' => array_map( 'get_term_link', $terms ),
			'userUrls' => array(
				'admin'  => get_author_posts_url( $admin ),
				'author' => get_author_posts_url( $author ),
			),
		)
	);
}

/**
 * Restores what a test may have changed.
 */
function wpdh_e2e_reset(): void {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	switch_theme( 'twentyseventeen' );
	set_theme_mod( 'header_image', get_option( 'wpdh_e2e_content' )['header'] );
	delete_option( 'theme_mods_header-support' );
	// Skips the check for custom headers, which still sees the theme that a test switched to.
	activate_plugin( 'wp-display-header/wp-display-header.php', '', false, true );

	delete_metadata( 'post', 0, '_wpdh_display_header', '', true );
	delete_metadata( 'user', 0, 'wp-display-header', '', true );
	delete_metadata( 'user', 0, 'locale', '', true );
	delete_option( 'wpdh_tax_meta' );
}

/**
 * Removes the content and resets the settings to their defaults.
 */
function wpdh_e2e_tear_down(): void {
	require_once ABSPATH . 'wp-admin/includes/bookmark.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/user.php';

	$content = get_option( 'wpdh_e2e_content' );
	if ( $content ) {
		wpdh_e2e_reset();
		// Still there if the test that deletes it failed.
		delete_plugins( array( 'wp-display-header-copy/wp-display-header.php' ) );
		foreach ( $content['posts'] as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		foreach ( $content['terms'] as $taxonomy => $term_id ) {
			wp_delete_term( $term_id, $taxonomy );
		}
		wp_delete_user( $content['user'] );
		wp_delete_link( $content['link'] );
	}

	remove_theme_mod( 'header_image' );
	remove_theme_mod( 'header_image_data' );
	delete_option( 'wpdh_e2e_content' );
	update_option( 'show_on_front', 'posts' );
	update_option( 'page_for_posts', 0 );
	update_option( 'wp_attachment_pages_enabled', '0' );
	update_option( 'link_manager_enabled', '0' );
}
