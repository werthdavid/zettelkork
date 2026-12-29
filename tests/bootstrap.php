<?php
/**
 * PHPUnit bootstrap for zettelkork.
 */

$zettelkork_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $zettelkork_tests_dir ) {
	$zettelkork_tests_dir = '/wordpress-phpunit';
}

$zettelkork_polyfills = dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills';
if ( ! getenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) && is_dir( $zettelkork_polyfills ) ) {
	putenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH=' . $zettelkork_polyfills );
}

if ( ! file_exists( $zettelkork_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "WP-Testbibliothek nicht gefunden unter {$zettelkork_tests_dir}. WP_TESTS_DIR setzen.\n" );
	exit( 1 );
}

require_once $zettelkork_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__ ) . '/zettelkork.php';
	}
);

require $zettelkork_tests_dir . '/includes/bootstrap.php';

// Run activation once (tables/options for the later tasks).
\Zettelkork\Plugin::activate();

// Hermetic role state: the test database persists between runs, so start from a clean install of the role and capabilities.
\Zettelkork\Permissions::remove_caps();
\Zettelkork\Permissions::install_caps();
