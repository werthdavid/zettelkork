<?php
/**
 * Plugin Name:       Zettelkork – Community Pinboard
 * Plugin URI:        https://github.com/werthdavid/zettelkork
 * Description:       A cork pinboard for WordPress: board editors pin post-it notes and photos, everyone else just looks.
 * Version:           0.2.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            werthdavid
 * Author URI:        https://github.com/werthdavid
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       zettelkork
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

// Single source of truth for the version: the plugin header above (set it with `npm run bump <version>`).
define( 'ZETTELKORK_VERSION', get_file_data( __FILE__, array( 'Version' => 'Version' ) )['Version'] );
define( 'ZETTELKORK_FILE', __FILE__ );
define( 'ZETTELKORK_DIR', plugin_dir_path( __FILE__ ) );
define( 'ZETTELKORK_URL', plugin_dir_url( __FILE__ ) );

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

register_activation_hook( ZETTELKORK_FILE, array( \Zettelkork\Plugin::class, 'activate' ) );
register_deactivation_hook( ZETTELKORK_FILE, array( \Zettelkork\Plugin::class, 'deactivate' ) );
add_action( 'plugins_loaded', array( \Zettelkork\Plugin::class, 'boot' ) );
