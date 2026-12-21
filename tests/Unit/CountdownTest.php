<?php
/**
 * Countdown markup tests.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite\Tests\Unit;

use AsimSaleem\MaintenanceModeLite\Renderer;
use AsimSaleem\MaintenanceModeLite\Settings;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/stubs/renderer-stubs.php';

final class CountdownTest extends TestCase {

	/**
	 * Countdown HTML for a site that opens in a number of seconds.
	 *
	 * @param int $seconds Seconds from now.
	 * @return string
	 */
	private static function html( $seconds ) {
		$print = new \ReflectionMethod( Renderer::class, 'print_countdown' );
		$print->setAccessible( true );
		ob_start();
		$print->invoke( new Renderer( Settings::defaults() ), time() + $seconds );
		return (string) ob_get_clean();
	}

	public function test_page_sends_the_seconds_left_instead_of_a_timestamp() {
		$html = self::html( 90061 );
		$this->assertSame( 1, preg_match( '/data-left="(\d+)"/', $html, $found ) );
		$this->assertEqualsWithDelta( 90061, (int) $found[1], 2 );
		$this->assertStringContainsString( '<strong data-unit="days">01</strong>', $html );
	}

	public function test_script_counts_from_the_moment_the_page_loaded() {
		$html = self::html( 600 );
		$this->assertStringContainsString( "Date.now() + parseInt(list.getAttribute('data-left'), 10) * 1000", $html );
	}
}
