<?php
/**
 * Coverage for the names of the header images.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

/**
 * Tests what screen readers announce for each header image.
 */
class Wpdh_Header_Names_Test extends Wpdh_Test_Case {

	/**
	 * Regression: uploaded headers had no name.
	 *
	 * @dataProvider data_uploaded_headers
	 *
	 * @param string $alt_text Alternative text in the media library.
	 * @param string $title    Title in the media library.
	 * @param string $expected Name of the header.
	 */
	public function test_uploaded_header_has_a_name( string $alt_text, string $title, string $expected ): void {
		$attachment_id = self::factory()->attachment->create(
			array(
				'file'       => 'gr%C3%BCn.jpg',
				'post_title' => $title,
			)
		);
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt_text );
		update_post_meta( $attachment_id, '_wp_attachment_is_custom_header', get_stylesheet() );

		$html = new \WP_HTML_Tag_Processor( get_echo( array( $this->plugin, 'display_meta_box' ), array( self::factory()->post->create_and_get() ) ) );
		$html->next_tag( 'img' );

		$this->assertSame( $expected, $html->get_attribute( 'alt' ) );
	}

	/**
	 * Data provider for test_uploaded_header_has_a_name().
	 *
	 * @return array<string, string[]>
	 */
	public function data_uploaded_headers(): array {
		return array(
			'alternative text' => array( 'Meadow in spring', 'IMG_1234', 'Meadow in spring' ),
			'title'            => array( '', 'IMG_1234', 'IMG_1234' ),
			'file name'        => array( '', '', 'grün.jpg' ),
		);
	}
}
