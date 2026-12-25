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
	 * @var string[]
	 */
	const SITE_DATA = array( 'url' => 'https://example.com/site.jpg' );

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
	 * Headers don't have to be in the media library. Those of the theme, for example, aren't.
	 */
	public function test_shows_a_header_outside_the_media_library(): void {
		$this->open_view( 'post', self::HEADER );

		$this->assertSame( self::HEADER, get_theme_mod( 'header_image' ) );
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
