<?php
/**
 * Coverage for uninstall.php.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

/**
 * Tests what deleting the plugin removes.
 */
class Wpdh_Uninstall_Test extends WP_UnitTestCase {

	/**
	 * Saves a header for a post, a user and a term.
	 */
	public function set_up(): void {
		parent::set_up();

		update_post_meta( self::factory()->post->create(), '_wpdh_display_header', 'random' );
		update_user_meta( self::factory()->user->create(), 'wp-display-header', 'random' );
		update_option( 'wpdh_tax_meta', array( 1 => 'random' ) );
	}

	/**
	 * Counts the headers that are still saved.
	 *
	 * @return int[]
	 */
	protected function count_saved_headers(): array {
		global $wpdb;

		return array(
			'posts' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key = '_wpdh_display_header'" ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'users' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->usermeta WHERE meta_key = 'wp-display-header'" ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'terms' => count( get_option( 'wpdh_tax_meta', array() ) ),
		);
	}

	/**
	 * Opening the file directly removes nothing.
	 */
	public function test_keeps_everything_unless_wordpress_uninstalls_the_plugin(): void {
		try {
			require dirname( __DIR__, 2 ) . '/uninstall.php';
			$this->fail( 'The file kept running.' );
		} catch ( WPDieException $e ) {
			$this->assertSame( 'WP_UNINSTALL_PLUGIN undefined.', $e->getMessage() );
		}

		$this->assertSame(
			array(
				'posts' => 1,
				'users' => 1,
				'terms' => 1,
			),
			$this->count_saved_headers()
		);
	}

	/**
	 * Uninstalling removes all saved headers.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_uninstalling_removes_all_saved_headers(): void {
		define( 'WP_UNINSTALL_PLUGIN', 'wp-display-header/wp-display-header.php' );

		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertSame(
			array(
				'posts' => 0,
				'users' => 0,
				'terms' => 0,
			),
			$this->count_saved_headers()
		);
	}
}
