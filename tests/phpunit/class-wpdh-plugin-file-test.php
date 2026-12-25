<?php
/**
 * Coverage for loading and activating the plugin.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

/**
 * Tests the main plugin file.
 */
class Wpdh_Plugin_File_Test extends WP_UnitTestCase {

	/**
	 * Brings back what the tests take away from the theme.
	 */
	public function tear_down(): void {
		add_theme_support( 'custom-header' );

		parent::tear_down();
	}

	/**
	 * Returns the plugin instances that are waiting for `init`.
	 *
	 * @return Obenland_Wp_Display_Header[]
	 */
	protected function get_instances(): array {
		$objects = array_map(
			static function ( array $callback ) {
				return is_array( $callback['function'] ) ? $callback['function'][0] : null;
			},
			$GLOBALS['wp_filter']['init']->callbacks[10]
		);

		return array_filter(
			$objects,
			static function ( $callback_object ): bool {
				return $callback_object instanceof Obenland_Wp_Display_Header;
			}
		);
	}

	/**
	 * The plugin starts early enough on `init` for its own `init` callback to still run.
	 */
	public function test_starts_before_the_default_priority_of_init(): void {
		$this->assertSame( 1, has_action( 'init', 'obenland_wpdh_instantiate' ) );
	}

	/**
	 * With a theme that supports custom headers, saved headers take effect.
	 */
	public function test_changes_headers_with_a_theme_that_supports_them(): void {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, '_wpdh_display_header', 'https://example.com/post.jpg' );
		$this->go_to( get_permalink( $post_id ) );

		$before = $this->get_instances();
		obenland_wpdh_instantiate();
		$started = array_values( array_diff_key( $this->get_instances(), $before ) );

		$this->assertCount( 1, $started );
		$started[0]->init();
		$this->assertSame( 'https://example.com/post.jpg', get_theme_mod( 'header_image' ) );
	}

	/**
	 * With any other theme, the plugin doesn't start.
	 */
	public function test_stays_away_from_themes_without_custom_headers(): void {
		remove_theme_support( 'custom-header' );

		$before = $this->get_instances();
		obenland_wpdh_instantiate();

		$this->assertSame( $before, $this->get_instances() );
	}

	/**
	 * Activation stops with an explanation when the theme has no custom headers.
	 */
	public function test_activation_requires_a_theme_with_custom_headers(): void {
		remove_theme_support( 'custom-header' );

		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'Your current theme does not support Custom Headers.' );

		do_action( 'activate_' . plugin_basename( dirname( __DIR__, 2 ) . '/wp-display-header.php' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Core hook.
	}

	/**
	 * Code that still calls the old activation method gets the same check and a notice.
	 */
	public function test_old_activation_method_points_to_its_replacement(): void {
		$this->setExpectedDeprecated( 'activation' );
		remove_theme_support( 'custom-header' );

		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'Your current theme does not support Custom Headers.' );

		Obenland_Wp_Display_Header::activation();
	}
}
