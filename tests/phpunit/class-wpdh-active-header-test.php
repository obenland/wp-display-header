<?php
/**
 * Coverage for the header each view shows.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

/**
 * Tests which saved header a view shows, through the theme mods that themes read.
 */
class Wpdh_Active_Header_Test extends Wpdh_Test_Case {

	/**
	 * Address of the saved header.
	 *
	 * @var string
	 */
	const HEADER = 'https://example.com/saved.jpg';

	/**
	 * Data of the site's own header.
	 *
	 * @var array<string, int|string>
	 */
	const SITE_DATA = array(
		'attachment_id' => 123,
		'url'           => 'https://example.com/site.jpg',
		'width'         => 1000,
		'height'        => 250,
	);

	/**
	 * Gives the site its own header and hooks the plugin up.
	 */
	public function set_up(): void {
		parent::set_up();

		set_theme_mod( 'header_image', self::SITE_DATA['url'] );
		set_theme_mod( 'header_image_data', self::SITE_DATA );
		$this->plugin->init();
	}

	/**
	 * Opens a view after saving a header for it.
	 *
	 * @param string $view   Name of the view.
	 * @param string $header Header to save.
	 * @return int ID that the header is saved for.
	 */
	protected function open_view( string $view, string $header ): int {
		$author_id = self::factory()->user->create( array( 'role' => 'author' ) );
		$post_id   = self::factory()->post->create( array( 'post_author' => $author_id ) );

		switch ( $view ) {
			case 'post':
				update_post_meta( $post_id, '_wpdh_display_header', $header );
				$this->go_to( get_permalink( $post_id ) );
				return $post_id;

			case 'posts page':
				$page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );
				update_post_meta( $page_id, '_wpdh_display_header', $header );
				update_option( 'show_on_front', 'page' );
				update_option( 'page_for_posts', $page_id );
				$this->go_to( get_permalink( $page_id ) );
				return $page_id;

			case 'author':
				update_user_meta( $author_id, 'wp-display-header', $header );
				$this->go_to( get_author_posts_url( $author_id ) );
				return $author_id;

			default:
				$term = self::factory()->term->create_and_get( array( 'taxonomy' => $view ) );
				wp_set_object_terms( $post_id, $term->term_id, $view );
				update_option( 'wpdh_tax_meta', array( $term->term_taxonomy_id => $header ) );
				$this->go_to( get_term_link( $term ) );
				return $term->term_taxonomy_id;
		}
	}

	/**
	 * Every view shows the header saved for it, with the dimensions of that image.
	 *
	 * @dataProvider data_views
	 *
	 * @param string $view Name of the view.
	 */
	public function test_shows_the_saved_header( string $view ): void {
		$attachment_id = self::factory()->attachment->create( array( 'guid' => self::HEADER ) );
		wp_update_attachment_metadata(
			$attachment_id,
			array(
				'width'  => 1200,
				'height' => 300,
			)
		);

		$this->open_view( $view, self::HEADER );

		$this->assertSame( self::HEADER, get_theme_mod( 'header_image' ) );
		$this->assertEquals(
			(object) array(
				'attachment_id' => $attachment_id,
				'url'           => self::HEADER,
				'thumbnail_url' => self::HEADER,
				'height'        => 300,
				'width'         => 1200,
			),
			get_theme_mod( 'header_image_data' )
		);
	}

	/**
	 * Data provider for test_shows_the_saved_header().
	 *
	 * @return array<string, string[]>
	 */
	public function data_views(): array {
		return array(
			'post'       => array( 'post' ),
			'posts page' => array( 'posts page' ),
			'category'   => array( 'category' ),
			'tag'        => array( 'post_tag' ),
			'author'     => array( 'author' ),
		);
	}

	/**
	 * Regression: headers of the theme got the size and the attachment of the site's header.
	 *
	 * @dataProvider data_registered_sizes
	 *
	 * @param array<string, int> $size Size that the theme registers with the header, if any.
	 */
	public function test_shows_a_header_outside_the_media_library( array $size ): void {
		$header = get_template_directory_uri() . '/header.jpg';
		register_default_headers(
			array(
				'wpdh' => array(
					'url'           => '%s/header.jpg',
					'thumbnail_url' => '%s/header-thumbnail.jpg',
				) + $size,
			)
		);

		$this->open_view( 'post', $header );
		$url  = get_theme_mod( 'header_image' );
		$data = get_theme_mod( 'header_image_data' );

		unregister_default_headers( 'wpdh' );

		$this->assertSame( $header, $url );
		$this->assertEquals(
			(object) ( array(
				'url'           => $header,
				'thumbnail_url' => $header,
			) + $size ),
			$data
		);
	}

	/**
	 * Data provider for test_shows_a_header_outside_the_media_library().
	 *
	 * @return array<string, array<int, array<string, int>>>
	 */
	public function data_registered_sizes(): array {
		return array(
			'without a size' => array( array() ),
			'with a size'    => array(
				array(
					'width'  => 1200,
					'height' => 280,
				),
			),
		);
	}

	/**
	 * Regression: uploads got the size and the attachment of the site's header after the site changed its domain.
	 */
	public function test_shows_an_uploaded_header_after_a_domain_change(): void {
		$attachment_id = self::factory()->attachment->create(
			array(
				'file' => 'header.jpg',
				'guid' => 'https://staging.example.com/header.jpg',
			)
		);
		wp_update_attachment_metadata(
			$attachment_id,
			array(
				'width'  => 1200,
				'height' => 300,
			)
		);
		update_post_meta( $attachment_id, '_wp_attachment_is_custom_header', get_stylesheet() );

		$this->open_view( 'post', wp_get_attachment_url( $attachment_id ) );
		$data = get_theme_mod( 'header_image_data' );

		$this->assertSame( array( $attachment_id, 1200, 300 ), array( $data->attachment_id, $data->width, $data->height ) );
	}

	/**
	 * Themes that print the size without an image keep that of the site's header.
	 */
	public function test_no_header_keeps_the_data_of_the_site_header(): void {
		$this->open_view( 'post', 'remove-header' );

		$this->assertSame( 'remove-header', get_theme_mod( 'header_image' ) );
		$this->assertSame( self::SITE_DATA, get_theme_mod( 'header_image_data' ) );
	}

	/**
	 * The blog's front page keeps the site's header, also when its latest post has its own.
	 */
	public function test_front_page_keeps_the_site_header(): void {
		$this->open_view( 'post', self::HEADER );
		$this->go_to( home_url( '/' ) );

		$this->assertSame( self::SITE_DATA['url'], get_theme_mod( 'header_image' ) );
		$this->assertSame( self::SITE_DATA, get_theme_mod( 'header_image_data' ) );
	}

	/**
	 * Regression for #79: archives keep the site's header without warnings when nothing usable is saved.
	 *
	 * @dataProvider data_unusable_term_headers
	 *
	 * @param mixed $saved Value of the option with the headers of all terms.
	 */
	public function test_archive_without_a_usable_header_keeps_the_site_header( $saved ): void {
		$this->open_view( 'category', '' );
		update_option( 'wpdh_tax_meta', $saved );

		$this->assertSame( self::SITE_DATA['url'], get_theme_mod( 'header_image' ) );
	}

	/**
	 * Data provider for test_archive_without_a_usable_header_keeps_the_site_header().
	 *
	 * @return array<string, array>
	 */
	public function data_unusable_term_headers(): array {
		return array(
			'nothing saved'       => array( array() ),
			'not a list of terms' => array( str_repeat( 'x', 9999 ) ),
		);
	}

	/**
	 * Other code can change the header of every kind of view, and learns what it belongs to.
	 *
	 * @dataProvider data_filters
	 *
	 * @param string $hook Name of the filter.
	 * @param string $view Name of the view.
	 */
	public function test_header_can_be_filtered( string $hook, string $view ): void {
		$arguments = array();
		$callback  = static function ( ...$received ) use ( &$arguments ): string {
			$arguments = $received;
			return 'https://example.com/filtered.jpg';
		};
		add_filter( $hook, $callback, 10, 2 );

		$id = $this->open_view( $view, self::HEADER );

		$this->assertSame( 'https://example.com/filtered.jpg', get_theme_mod( 'header_image' ) );
		$this->assertSame( array( self::HEADER, $id ), $arguments );

		remove_filter( $hook, $callback, 10 );
	}

	/**
	 * Data provider for test_header_can_be_filtered().
	 *
	 * @return array<string, string[]>
	 */
	public function data_filters(): array {
		return array(
			'post'     => array( 'wpdh_get_active_post_header', 'post' ),
			'category' => array( 'wpdh_get_active_tax_header', 'category' ),
			'author'   => array( 'wpdh_get_active_author_header', 'author' ),
		);
	}

	/**
	 * One filter changes the header of all views.
	 */
	public function test_all_headers_can_be_filtered_at_once(): void {
		$callback = static function ( string $header ): string {
			return str_replace( 'https://example.com', 'https://cdn.example.org', $header );
		};
		add_filter( 'wpdh_get_active_header', $callback );

		$this->open_view( 'author', self::HEADER );

		$this->assertSame( 'https://cdn.example.org/saved.jpg', get_theme_mod( 'header_image' ) );

		remove_filter( 'wpdh_get_active_header', $callback );
	}
}
