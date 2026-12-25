<?php
/**
 * Coverage for the header selection on the edit screens.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

/**
 * Tests where the header selection appears and which option it shows as chosen.
 */
class Wpdh_Edit_Screens_Test extends Wpdh_Test_Case {

	/**
	 * The site's own header image, which is also one of the available headers.
	 *
	 * @var string
	 */
	const SITE_HEADER = 'https://example.com/site-header.jpg';

	/**
	 * The registered callback, kept so it can be removed individually.
	 *
	 * @var callable
	 */
	protected $headers_callback;

	/**
	 * Hooks the plugin up and makes the site's header image available to choose.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->headers_callback = function (): array {
			return array(
				array(
					'url'           => self::SITE_HEADER,
					'thumbnail_url' => self::SITE_HEADER,
				),
			);
		};
		add_filter( 'wpdh_get_headers', $this->headers_callback );
		set_theme_mod( 'header_image', self::SITE_HEADER );

		$this->plugin->init();
		$this->plugin->add_settings_field();
	}

	/**
	 * Removes the callback and the globals the edit screens provide.
	 */
	public function tear_down(): void {
		remove_filter( 'wpdh_get_headers', $this->headers_callback );
		unset( $GLOBALS['user_id'], $GLOBALS['tag'] );

		parent::tear_down();
	}

	/**
	 * Returns the values of the checked options an edit screen prints.
	 *
	 * @param string $hook   Action the edit screen fires.
	 * @param object $edited User or term being edited.
	 * @return string[]
	 */
	protected function checked_options( string $hook, object $edited ): array {
		ob_start();
		do_action( $hook, $edited ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Core hooks.
		$html = new \WP_HTML_Tag_Processor( (string) ob_get_clean() );

		$checked = array();
		while ( $html->next_tag( 'input' ) ) {
			if ( null !== $html->get_attribute( 'checked' ) ) {
				$checked[] = $html->get_attribute( 'value' );
			}
		}

		return $checked;
	}

	/**
	 * Every profile screen shows the saved header, or "Default" without one.
	 *
	 * @dataProvider data_profiles
	 *
	 * @param string $screen Screen ID.
	 * @param string $hook   Action the screen fires.
	 * @param string $stored Saved header.
	 */
	public function test_profile_shows_the_saved_header( string $screen, string $hook, string $stored ): void {
		$user = self::factory()->user->create_and_get();
		update_user_meta( $user->ID, 'wp-display-header', $stored );

		set_current_screen( $screen );
		$GLOBALS['user_id'] = $user->ID;

		$this->assertSame( array( $stored ), $this->checked_options( $hook, $user ) );
	}

	/**
	 * Data provider for test_profile_shows_the_saved_header().
	 *
	 * @return array<string, string[]>
	 */
	public function data_profiles(): array {
		return array(
			'own profile, header saved'  => array( 'profile', 'show_user_profile', 'remove-header' ),
			'own profile, nothing saved' => array( 'profile', 'show_user_profile', '' ),
			'other user, header saved'   => array( 'user-edit', 'edit_user_profile', 'remove-header' ),
			'own profile, network admin' => array( 'profile-network', 'show_user_profile', 'remove-header' ),
			'other user, network admin'  => array( 'user-edit-network', 'edit_user_profile', 'remove-header' ),
			'own profile, user admin'    => array( 'profile-user', 'show_user_profile', 'remove-header' ),
		);
	}

	/**
	 * Regression: the site's header image was preselected, and saved with the term.
	 */
	public function test_term_without_a_header_shows_default(): void {
		$term = self::factory()->category->create_and_get();

		set_current_screen( 'term' );
		$GLOBALS['tag'] = $term; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set by the term edit screen.

		$this->assertSame( array( '' ), $this->checked_options( 'category_edit_form', $term ) );
	}

	/**
	 * Regression: media items show the selection, but saving them skips `save_post`.
	 */
	public function test_media_item_saves_the_chosen_header(): void {
		$attachment_id = self::factory()->attachment->create();
		$admin_id      = self::factory()->user->create( array( 'role' => 'administrator' ) );

		$this->post_as( $admin_id, 'remove-header', array( 'post_ID' => $attachment_id ) );
		wp_update_post( array( 'ID' => $attachment_id ) );

		$this->assertSame( 'remove-header', get_post_meta( $attachment_id, '_wpdh_display_header', true ) );
	}

	/**
	 * Comments and links fire the same meta box hook as posts.
	 */
	public function test_meta_box_is_only_added_for_post_types(): void {
		global $wp_meta_boxes;

		foreach ( array( 'post', 'comment', 'link' ) as $type ) {
			set_current_screen( $type );
			do_action( 'add_meta_boxes', $type, null );
		}

		$this->assertArrayHasKey( 'wp-display-header', $wp_meta_boxes['post']['normal']['high'] );
		$this->assertArrayNotHasKey( 'comment', $wp_meta_boxes );
		$this->assertArrayNotHasKey( 'link', $wp_meta_boxes );
	}
}
