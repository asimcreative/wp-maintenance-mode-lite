<?php
/**
 * Checks that uninstall.php removes the plugin's options.
 *
 * uninstall.php declares a function, so it can only be loaded once per
 * process; the test runs in a separate process.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class UninstallTest extends TestCase {

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_single_site_deletes_settings_and_key() {
		$this->load_stubs();
		$GLOBALS['wpmml_test_multisite'] = false;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertSame( array( '0:wpmml_settings', '0:wpmml_bypass_key' ), $GLOBALS['wpmml_test_deleted_options'] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_multisite_deletes_options_on_every_site() {
		$this->load_stubs();
		$GLOBALS['wpmml_test_multisite'] = true;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertSame(
			array( '1:wpmml_settings', '1:wpmml_bypass_key', '2:wpmml_settings', '2:wpmml_bypass_key' ),
			$GLOBALS['wpmml_test_deleted_options']
		);
	}

	private function load_stubs() {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', dirname( __DIR__ ) . '/' );
		}
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'wp-maintenance-mode-lite/wp-maintenance-mode-lite.php' );
		}
		require_once dirname( __DIR__ ) . '/stubs/uninstall-stubs.php';
		$GLOBALS['wpmml_test_deleted_options'] = array();
		$GLOBALS['wpmml_test_blog']            = 0;
	}
}
