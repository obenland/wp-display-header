<?php
/**
 * Coverage for the plugin's row on the Plugins screen.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

/**
 * Tests the Donate link.
 */
class Wpdh_Plugin_Row_Test extends Wpdh_Test_Case {

	/**
	 * Regression: the link was added too late to show up. Other plugins' rows must stay without it.
	 */
	public function test_donate_link_is_only_added_to_the_row_of_this_plugin(): void {
		$this->plugin->init();

		$own_row   = apply_filters( 'plugin_row_meta', array(), plugin_basename( dirname( __DIR__, 2 ) . '/wp-display-header.php' ), array(), 'all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		$other_row = apply_filters( 'plugin_row_meta', array(), 'akismet/akismet.php', array(), 'all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		$this->assertSame(
			array( '<a href="https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&#038;hosted_button_id=MWUA92KA2TL6Q" target="_blank" rel="noopener noreferrer">Donate</a>' ),
			$own_row
		);
		$this->assertSame( array(), $other_row );
	}
}
