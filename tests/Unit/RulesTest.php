<?php
/**
 * Request and schedule rule tests.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite\Tests\Unit;

use AsimSaleem\MaintenanceModeLite\Rules;
use PHPUnit\Framework\TestCase;

final class RulesTest extends TestCase {

	const NOW = 1800000000;

	public function test_is_active() {
		$this->assertFalse( Rules::is_active( false, false, null, self::NOW ) );
		$this->assertTrue( Rules::is_active( true, false, null, self::NOW ) );
		$this->assertTrue( Rules::is_active( true, false, self::NOW - 10, self::NOW ), 'Without auto end, a past countdown changes nothing.' );
		$this->assertTrue( Rules::is_active( true, true, self::NOW + 10, self::NOW ) );
		$this->assertFalse( Rules::is_active( true, true, self::NOW, self::NOW ) );
		$this->assertTrue( Rules::is_active( true, true, null, self::NOW ), 'Auto end needs a countdown.' );
	}

	public function test_retry_after() {
		$this->assertSame( 3600, Rules::retry_after( null, self::NOW, 3600 ) );
		$this->assertSame( 7200, Rules::retry_after( self::NOW + 7200, self::NOW, 3600 ) );
		$this->assertSame( 60, Rules::retry_after( self::NOW + 5, self::NOW, 3600 ) );
		$this->assertSame( 3600, Rules::retry_after( self::NOW - 100, self::NOW, 3600 ) );
		$this->assertSame( 60, Rules::retry_after( null, self::NOW, 0 ) );
	}

	public function test_show_countdown() {
		$this->assertTrue( Rules::show_countdown( true, self::NOW + 1, self::NOW ) );
		$this->assertFalse( Rules::show_countdown( false, self::NOW + 1, self::NOW ) );
		$this->assertFalse( Rules::show_countdown( true, null, self::NOW ) );
		$this->assertFalse( Rules::show_countdown( true, self::NOW, self::NOW ) );
	}

	/**
	 * @dataProvider paths
	 *
	 * @param string $uri      REQUEST_URI.
	 * @param string $home     Home path.
	 * @param string $expected Relative path.
	 */
	public function test_relative_path( $uri, $home, $expected ) {
		$this->assertSame( $expected, Rules::relative_path( $uri, $home ) );
	}

	public static function paths() {
		return array(
			'root install'          => array( '/shop/?add=1', '', '/shop/' ),
			'home page'             => array( '/', '', '/' ),
			'subdirectory install'  => array( '/blog/Hello-World/', '/blog', '/hello-world/' ),
			'subdirectory home'     => array( '/blog', '/blog/', '/' ),
			'similar prefix'        => array( '/blogger/x', '/blog', '/blogger/x' ),
			'encoded'               => array( '/caf%C3%A9/', '', '/café/' ),
			'empty'                 => array( '', '', '/' ),
		);
	}

	public function test_path_is_excluded() {
		$patterns = array( '/webhook/stripe', '/landing/*' );

		$this->assertTrue( Rules::path_is_excluded( '/webhook/stripe', $patterns ) );
		$this->assertTrue( Rules::path_is_excluded( '/webhook/stripe/', $patterns ) );
		$this->assertFalse( Rules::path_is_excluded( '/webhook/stripe/extra', $patterns ) );
		$this->assertTrue( Rules::path_is_excluded( '/landing', $patterns ) );
		$this->assertTrue( Rules::path_is_excluded( '/landing/', $patterns ) );
		$this->assertTrue( Rules::path_is_excluded( '/landing/offer/', $patterns ) );
		$this->assertFalse( Rules::path_is_excluded( '/landings/', $patterns ) );
		$this->assertFalse( Rules::path_is_excluded( '/', $patterns ) );
	}

	public function test_percent_encoded_patterns_match_the_decoded_request_path() {
		// Settings::sanitize_paths() keeps a pasted URL's path percent-encoded and lowercased.
		$patterns = array( '/%d8%b1%d8%a7%d8%a8%d8%b7%db%81/', '/caf%c3%a9/*' );

		$this->assertTrue( Rules::path_is_excluded( Rules::relative_path( '/%D8%B1%D8%A7%D8%A8%D8%B7%DB%81/', '' ), $patterns ) );
		$this->assertTrue( Rules::path_is_excluded( Rules::relative_path( '/caf%C3%A9/menu/', '' ), $patterns ) );
		$this->assertFalse( Rules::path_is_excluded( Rules::relative_path( '/%D8%B1%D8%A7/', '' ), $patterns ) );
		$this->assertTrue( Rules::path_is_excluded( '/my page', array( '/my%20page' ) ) );
	}

	public function test_is_exempt_flags() {
		$this->assertFalse( Rules::is_exempt( array() ) );
		foreach ( array( 'is_admin', 'is_ajax', 'is_cron', 'is_rest', 'is_cli', 'is_login', 'is_robots', 'is_favicon' ) as $flag ) {
			$this->assertTrue( Rules::is_exempt( array( $flag => true ) ), $flag );
		}
	}

	public function test_is_exempt_paths() {
		$this->assertTrue( Rules::is_exempt( array( 'path' => '/landing/a' ), array( '/landing/*' ) ) );
		$this->assertFalse( Rules::is_exempt( array( 'path' => '/about/' ), array( '/landing/*' ) ) );
		$this->assertFalse( Rules::is_exempt( array( 'path' => '/landing/a' ) ) );
	}
}
