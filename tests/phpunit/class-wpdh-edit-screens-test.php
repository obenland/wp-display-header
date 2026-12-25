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
	 * A term shows its saved header, and the selection says where it takes effect.
	 */
	public function test_term_shows_the_saved_header(): void {
		$term = self::factory()->category->create_and_get();
		update_option( 'wpdh_tax_meta', array( $term->term_taxonomy_id => self::SITE_HEADER ) );

		set_current_screen( 'edit-category' );
		$GLOBALS['tag'] = $term; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Set by the term edit screen.

		$this->assertSame( array( self::SITE_HEADER ), $this->checked_options( 'category_edit_form', $term ) );
		$this->assertStringContainsString( 'Select a header image for the taxonomy archive page.', get_echo( 'do_settings_sections', array( 'wp-display-header' ) ) );
	}

	/**
	 * The meta box shows the saved choice, also when it is "Random", which has no fixed image.
	 */
	public function test_meta_box_shows_the_saved_choice(): void {
		$post = self::factory()->post->create_and_get();
		update_post_meta( $post->ID, '_wpdh_display_header', 'random' );

		add_action( 'wpdh_test_meta_box', array( $this->plugin, 'display_meta_box' ) );

		$this->assertSame( array( 'random' ), $this->checked_options( 'wpdh_test_meta_box', $post ) );
	}

	/**
	 * Without any header images, the selection links to the screen for uploading one.
	 */
	public function test_links_to_the_header_screen_without_headers(): void {
		remove_filter( 'wpdh_get_headers', $this->headers_callback );

		$html = get_echo( array( $this->plugin, 'display_meta_box' ), array( self::factory()->post->create_and_get() ) );

		$this->assertSame(
			'There are no headers available. Please <a href="' . admin_url( 'themes.php?page=custom-header' ) . '">upload a header image</a>!',
			$html
		);
	}

	/**
	 * The stylesheet loads on the screens with the selection, and only there.
	 */
	public function test_stylesheet_loads_where_the_selection_is(): void {
		$this->plugin->register_scripts_styles();

		set_current_screen( 'dashboard' );
		do_action( 'admin_enqueue_scripts', 'index.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		$this->assertFalse( wp_style_is( 'wp-display-header' ) );

		set_current_screen( 'edit-category' );
		do_action( 'admin_enqueue_scripts', 'term.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		$this->assertTrue( wp_style_is( 'wp-display-header' ) );
		$this->assertSame( plugins_url( 'css/wp-display-header.css', dirname( __DIR__, 2 ) . '/wp-display-header.php' ), wp_styles()->registered['wp-display-header']->src );
	}

	/**
	 * Regression: the stylesheet had WordPress's version, so browsers kept the old one after a plugin update.
	 */
	public function test_stylesheet_has_the_version_of_the_plugin(): void {
		$this->plugin->register_scripts_styles();

		$plugin = get_file_data( dirname( __DIR__, 2 ) . '/wp-display-header.php', array( 'version' => 'Version' ) );

		$this->assertNotEmpty( $plugin['version'] );
		$this->assertSame( $plugin['version'], wp_styles()->registered['wp-display-header']->ver );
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
