<?php
/**
 * Smoke test: plugin is loaded.
 */
class Zettelkork_Test_Plugin extends WP_UnitTestCase {

	public function test_plugin_booted() {
		$this->assertTrue( defined( 'ZETTELKORK_VERSION' ) );
		$this->assertTrue( class_exists( \Zettelkork\Plugin::class ) );
	}

	public function test_version_comes_from_plugin_header() {
		$header = get_file_data( ZETTELKORK_FILE, array( 'Version' => 'Version' ) )['Version'];
		$this->assertNotSame( '', $header );
		$this->assertSame( $header, ZETTELKORK_VERSION );

		$readme = (string) file_get_contents( ZETTELKORK_DIR . 'readme.txt' );
		$this->assertMatchesRegularExpression( '/^Stable tag:\s*' . preg_quote( $header, '/' ) . '\s*$/m', $readme );
		$this->assertStringContainsString( '= ' . $header . ' =', $readme, 'Changelog entry missing' );

		foreach ( array( 'board', 'latest' ) as $block ) {
			$meta = json_decode( (string) file_get_contents( ZETTELKORK_DIR . "blocks/$block/block.json" ), true );
			$this->assertArrayNotHasKey( 'version', $meta, "blocks/$block/block.json must not carry its own version" );
		}
	}

	public function test_no_upgrade_routine_or_version_option() {
		$this->assertFalse( method_exists( \Zettelkork\Plugin::class, 'maybe_upgrade' ) );
		delete_option( 'zettelkork_version' );
		\Zettelkork\Plugin::activate();
		$this->assertFalse( get_option( 'zettelkork_version', false ) );
	}

	public function test_activate_installs_role_caps_and_cron() {
		\Zettelkork\Permissions::remove_caps();
		wp_clear_scheduled_hook( 'zettelkork_daily_cleanup' );
		\Zettelkork\Plugin::activate();
		$this->assertNotNull( get_role( 'zettelkork_editor' ) );
		$this->assertTrue( get_role( 'zettelkork_editor' )->has_cap( 'zettelkork_post' ) );
		$this->assertTrue( get_role( 'administrator' )->has_cap( 'zettelkork_moderate' ) );
		$this->assertFalse( get_role( 'subscriber' )->has_cap( 'zettelkork_post' ) );
		$this->assertNotFalse( wp_next_scheduled( 'zettelkork_daily_cleanup' ) );
	}
}
