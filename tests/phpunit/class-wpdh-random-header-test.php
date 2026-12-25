<?php
/**
 * Coverage for posts set to a random header.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

/**
 * Tests the "random" selection through the public theme mod filters.
 */
class Wpdh_Random_Header_Test extends Wpdh_Test_Case {

	/**
	 * Opens a post that is set to a random header.
	 */
	public function set_up(): void {
		parent::set_up();

		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, '_wpdh_display_header', 'random' );
		$this->go_to( get_permalink( $post_id ) );
	}

	/**
	 * The image and its dimensions are looked up separately and have to match.
	 */
	public function test_keeps_the_same_image_within_a_request(): void {
		$sizes = array();

		for ( $i = 1; $i <= 10; $i++ ) {
			$url           = "https://example.com/header-{$i}.jpg";
			$attachment_id = self::factory()->attachment->create(
				array(
					'guid'           => $url,
					'post_mime_type' => 'image/jpeg',
				)
			);
			wp_update_attachment_metadata( $attachment_id, array( 'width' => 100 * $i ) );
			$sizes[ $url ] = 100 * $i;
		}

		$headers = function () use ( $sizes ): array {
			$list = array();
			foreach ( array_keys( $sizes ) as $url ) {
				$list[] = array(
					'url'           => $url,
					'thumbnail_url' => $url,
				);
			}
			return $list;
		};
		add_filter( 'wpdh_get_headers', $headers );

		$urls   = array();
		$widths = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$urls[]   = $this->plugin->theme_mod_header_image( 'fallback.jpg' );
			$widths[] = $this->plugin->theme_mod_header_image_data( array() )->width;
		}

		remove_filter( 'wpdh_get_headers', $headers );

		$this->assertSame( array_fill( 0, 5, $urls[0] ), $urls );
		$this->assertSame( array_fill( 0, 5, $sizes[ $urls[0] ] ), $widths );
	}

	/**
	 * Regression: picking from an empty list of headers was a fatal error.
	 */
	public function test_falls_back_to_the_site_header_without_headers(): void {
		$this->assertSame( 'fallback.jpg', $this->plugin->theme_mod_header_image( 'fallback.jpg' ) );
	}
}
