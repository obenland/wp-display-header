<?php
/**
 * PHPUnit bootstrap for the WordPress test suite.
 *
 * Expects the WordPress PHPUnit library to be available. Under wp-env the
 * tests containers expose it at /wordpress-phpunit and set WP_TESTS_DIR
 * accordingly; the wp-phpunit Composer package is used as a fallback.
 *
 * @package wp-display-header
 */

$wpdh_root = dirname( __DIR__, 2 );

/*
 * Loading Composer's autoloader up front registers the PHPUnit polyfills the
 * WordPress test suite expects to find, so no environment variable has to be
 * set for it.
 */
require_once $wpdh_root . '/vendor/autoload.php';

$wpdh_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $wpdh_tests_dir ) {
	$wpdh_tests_dir = $wpdh_root . '/vendor/wp-phpunit/wp-phpunit';
}

if ( ! file_exists( "{$wpdh_tests_dir}/includes/functions.php" ) ) {
	echo 'Could not find the WordPress test suite. Run the tests through wp-env: npm run test:php' . PHP_EOL;
	exit( 1 );
}

require_once "{$wpdh_tests_dir}/includes/functions.php";

// No test may depend on another server.
define( 'WP_HTTP_BLOCK_EXTERNAL', true );

/**
 * Declares Custom Header support, because the plugin does nothing without it.
 *
 * @since 9 - 02.09.2026
 */
function wpdh_add_theme_support() {
	add_theme_support( 'custom-header' );
}
tests_add_filter( 'muplugins_loaded', 'wpdh_add_theme_support' );

require "{$wpdh_tests_dir}/includes/bootstrap.php";

$wpdh_coverage_file = getenv( 'BOOTSTRAP_COVERAGE' );

// PHPUnit only counts lines that run during a test, so count those that run while the plugin loads here.
if ( $wpdh_coverage_file ) {
	$wpdh_filter = new \SebastianBergmann\CodeCoverage\Filter();
	$wpdh_filter->includeFiles( glob( "{$wpdh_root}/*.php" ) );

	$wpdh_coverage = new \SebastianBergmann\CodeCoverage\CodeCoverage(
		( new \SebastianBergmann\CodeCoverage\Driver\Selector() )->forLineCoverage( $wpdh_filter ),
		$wpdh_filter
	);
	$wpdh_coverage->start( 'bootstrap' );
}

/*
 * Load the plugin only now, after `init`. Otherwise its save handlers would
 * stay attached for the whole run, and factories would reach them. Each test
 * constructs the instance it needs instead.
 */
require_once "{$wpdh_root}/wp-display-header.php";
obenland_wpdh_instantiate();

if ( $wpdh_coverage_file ) {
	$wpdh_coverage->stop();
	( new \SebastianBergmann\CodeCoverage\Report\PHP() )->process( $wpdh_coverage, $wpdh_coverage_file );
}

require_once __DIR__ . '/class-wpdh-test-case.php';
