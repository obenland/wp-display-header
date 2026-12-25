<?php
/**
 * Coverage for sites that moved from HTTP to HTTPS, or only use it in the admin.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

/**
 * Tests uploaded headers whose addresses were saved with another scheme.
 */
class Wpdh_Https_Test extends Wpdh_Test_Case {

	/**
	 * Address of the uploaded header.
	 *
	 * @var string
	 */
	protected $header;

	/**
	 * Determines where uploads live on this site.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->header = wp_get_upload_dir()['baseurl'] . '/header.jpg';
	}

	/**
	 * Ends the HTTPS request.
	 */
	public function tear_down(): void {
		unset( $_SERVER['HTTPS'], $GLOBALS['tag'] );

		parent::tear_down();
	}

	/**
	 * Uploads a header image.
	 *
	 * @param string $scheme Scheme of the site at the time.
	 * @return int Attachment ID.
	 */
	protected function upload_header( string $scheme ): int {
		$attachment_id = self::factory()->attachment->create(
			array(
				'guid'           => set_url_scheme( $this->header, $scheme ),
				'file'           => 'header.jpg',
				'post_mime_type' => 'image/jpeg',
			)
		);
		wp_update_attachment_metadata(
			$attachment_id,
			array(
				'width'  => 2000,
				'height' => 900,
			)
		);
		update_post_meta( $attachment_id, '_wp_attachment_is_custom_header', get_stylesheet() );

		return $attachment_id;
	}

	/**
	 * Regression: the site header's dimensions were used, and no `srcset` was printed.
	 *
	 * @dataProvider data_schemes
	 *
	 * @param string $uploaded Scheme when the image was uploaded.
	 * @param string $saved    Scheme when the header was chosen.
	 */
	public function test_finds_the_image_after_a_scheme_change( string $uploaded, string $saved ): void {
		$attachment_id = $this->upload_header( $uploaded );
		$post_id       = self::factory()->post->create();
		update_post_meta( $post_id, '_wpdh_display_header', set_url_scheme( $this->header, $saved ) );
		$this->go_to( get_permalink( $post_id ) );

		$data = $this->plugin->theme_mod_header_image_data( array() );

		$this->assertSame( array( $attachment_id, 2000, 900 ), array( $data->attachment_id, $data->width, $data->height ) );
	}

	/**
	 * Data provider for test_finds_the_image_after_a_scheme_change().
	 *
	 * @return array<string, string[]>
	 */
	public function data_schemes(): array {
		return array(
			'uploaded over HTTP, chosen over HTTPS' => array( 'http', 'https' ),
			'uploaded over HTTPS, chosen over HTTP' => array( 'https', 'http' ),
			'uploads use relative URLs'             => array( 'relative', 'relative' ),
		);
	}

	/**
	 * Regression: the saved header was not selected, and thumbnails used HTTP.
	 */
	public function test_edit_screen_over_https_shows_the_saved_header(): void {
		$this->upload_header( 'http' );
		$term = self::factory()->category->create_and_get();
		update_option( 'wpdh_tax_meta', array( $term->term_taxonomy_id => set_url_scheme( $this->header, 'https' ) ) );

		$_SERVER['HTTPS'] = 'on';
		set_current_screen( 'term' );
		$GLOBALS['tag'] = $term; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set by the term edit screen.
		$this->plugin->init();
		$this->plugin->add_settings_field();

		ob_start();
		do_action( 'category_edit_form', $term ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		$html = new \WP_HTML_Tag_Processor( (string) ob_get_clean() );

		while ( $html->next_tag( 'input' ) && null === $html->get_attribute( 'checked' ) ) {
			continue;
		}
		$this->assertSame( set_url_scheme( $this->header, 'http' ), $html->get_attribute( 'value' ) );

		$html->next_tag( 'img' );
		$this->assertSame( set_url_scheme( $this->header, 'https' ), $html->get_attribute( 'src' ) );
	}
}
