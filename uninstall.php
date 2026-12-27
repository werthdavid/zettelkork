<?php
/**
 * Uninstall: removes capabilities, cron, options and (by default) all notes including images and boards.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'ZETTELKORK_DIR' ) ) {
	define( 'ZETTELKORK_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! class_exists( 'Zettelkork\\Cleanup', true ) ) {
	spl_autoload_register(
		static function ( $class_name ) {
			$prefix = 'Zettelkork\\';
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}
			$relative = substr( $class_name, strlen( $prefix ) );
			$file     = ZETTELKORK_DIR . 'includes/class-' . strtolower( str_replace( '_', '-', $relative ) ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

\Zettelkork\Cleanup::uninstall();
