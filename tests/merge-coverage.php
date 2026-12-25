<?php
/**
 * Coverage merger.
 *
 * Combines coverage dumps, such as those from `phpunit --coverage-php`, into
 * one text report, and lists the uncovered lines and fails below 100%.
 *
 * Usage: php tests/merge-coverage.php <file.cov>...
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

require dirname( __DIR__ ) . '/vendor/autoload.php';

$coverage = require $argv[1];

foreach ( array_slice( $argv, 2 ) as $coverage_file ) {
	$coverage->merge( require $coverage_file );
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text report for the terminal.
echo ( new \SebastianBergmann\CodeCoverage\Report\Text( 50, 90, true, false ) )->process( $coverage );

$uncovered = array();
foreach ( $coverage->getData()->lineCoverage() as $file => $lines ) {
	foreach ( array_keys( $lines, array(), true ) as $line ) {
		$uncovered[] = "{$file}:{$line}";
	}
}

if ( $uncovered ) {
	fwrite( STDERR, "Coverage is below 100%. No test runs these lines:\n" . implode( "\n", $uncovered ) . "\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- CLI helper, WP_Filesystem isn't bootstrapped.
	exit( 1 );
}
