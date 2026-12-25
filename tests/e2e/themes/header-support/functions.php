<?php
/**
 * Adds support for custom headers, but no header images to choose from.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'custom-header' );
	}
);
