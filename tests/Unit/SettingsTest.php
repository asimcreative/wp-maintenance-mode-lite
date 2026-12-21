<?php
/**
 * Settings sanitizer tests.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite\Tests\Unit;

use AsimSaleem\MaintenanceModeLite\Rules;
use AsimSaleem\MaintenanceModeLite\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {

	public function test_non_array_input_returns_defaults() {
		$this->assertSame( Settings::defaults(), Settings::sanitize( null ) );
		$this->assertSame( Settings::defaults(), Settings::from_storage( 'x' ) );
	}

	public function test_maintenance_is_off_by_default() {
		$this->assertFalse( Settings::defaults()['enabled'] );
		$this->assertSame( 'maintenance', Settings::defaults()['mode'] );
	}

	public function test_missing_checkboxes_are_false() {
		$clean = Settings::sanitize( array() );
		$this->assertFalse( $clean['enabled'] );
		$this->assertFalse( $clean['show_countdown'] );
		$this->assertFalse( $clean['auto_end'] );
	}

	public function test_choices_fall_back_to_defaults() {
		$clean = Settings::sanitize(
			array(
				'mode'              => 'coming_soon',
				'bypass_capability' => 'edit_posts',
			)
		);
		$this->assertSame( 'coming_soon', $clean['mode'] );
		$this->assertSame( 'edit_posts', $clean['bypass_capability'] );

		$clean = Settings::sanitize(
			array(
				'mode'              => 'offline',
				'bypass_capability' => 'do_anything',
			)
		);
		$this->assertSame( 'maintenance', $clean['mode'] );
		$this->assertSame( 'manage_options', $clean['bypass_capability'] );
	}

	public function test_numbers_are_clamped() {
		$clean = Settings::sanitize(
			array(
				'retry_after' => '5',
				'bypass_days' => '9999',
				'logo_id'     => '-3',
			)
		);
		$this->assertSame( Settings::RETRY_MIN, $clean['retry_after'] );
		$this->assertSame( Settings::BYPASS_DAYS_MAX, $clean['bypass_days'] );
		$this->assertSame( 0, $clean['logo_id'] );

		$clean = Settings::sanitize( array( 'retry_after' => 'soon' ) );
		$this->assertSame( 3600, $clean['retry_after'] );
	}

	/**
	 * @dataProvider colors
	 *
	 * @param mixed       $input    Raw colour.
	 * @param string|null $expected Expected.
	 */
	public function test_hex_color( $input, $expected ) {
		$this->assertSame( $expected, Settings::hex_color( $input ) );
	}

	public static function colors() {
		return array(
			'six digits'       => array( '#1A2b3C', '#1a2b3c' ),
			'three digits'     => array( '#fff', '#fff' ),
			'padded'           => array( ' #000000 ', '#000000' ),
			'no hash'          => array( 'ffffff', null ),
			'css injection'    => array( '#fff;background:url(x)', null ),
			'named colour'     => array( 'red', null ),
			'four digits'      => array( '#ffff', null ),
			'not a string'     => array( 123, null ),
		);
	}

	public function test_invalid_colors_keep_defaults() {
		$clean = Settings::sanitize( array( 'accent_color' => 'javascript:alert(1)' ) );
		$this->assertSame( Settings::defaults()['accent_color'], $clean['accent_color'] );
	}

	/**
	 * @dataProvider datetimes
	 *
	 * @param mixed  $input    Raw value.
	 * @param string $expected Expected.
	 */
	public function test_datetime( $input, $expected ) {
		$this->assertSame( $expected, Settings::datetime( $input ) );
	}

	public static function datetimes() {
		return array(
			'datetime-local'   => array( '2026-12-24T18:30', '2026-12-24 18:30' ),
			'with seconds'     => array( '2026-12-24 18:30:15', '2026-12-24 18:30' ),
			'empty'            => array( '', '' ),
			'invalid date'     => array( '2026-02-30T10:00', '' ),
			'invalid hour'     => array( '2026-01-01T24:00', '' ),
			'garbage'          => array( 'next friday', '' ),
			'not a string'     => array( array(), '' ),
		);
	}

	public function test_excluded_paths() {
		$paths = Settings::sanitize_paths( "/webhook/stripe\n  Landing/*  \nhttps://example.com/Shop/Thanks/?x=1\n/\n/*\n/webhook/stripe\n/bad path<script>" );
		$this->assertSame(
			array( '/webhook/stripe', '/landing/*', '/shop/thanks/', '/badpathscript' ),
			$paths
		);
	}

	public function test_excluded_paths_keep_letters_outside_ascii() {
		$paths = Settings::sanitize_paths( "/café-menu/\nhttps://example.com/رابطہ/\n/über/*" );
		$this->assertSame(
			array( '/caf%c3%a9-menu/', '/%d8%b1%d8%a7%d8%a8%d8%b7%db%81/', '/%c3%bcber/*' ),
			$paths
		);
		$this->assertSame( $paths, Settings::sanitize_paths( $paths ) );

		$this->assertTrue( Rules::path_is_excluded( Rules::relative_path( '/caf%C3%A9-menu/', '/' ), $paths ) );
		$this->assertTrue( Rules::path_is_excluded( Rules::relative_path( '/%D8%B1%D8%A7%D8%A8%D8%B7%DB%81/', '/' ), $paths ) );
		$this->assertFalse( Rules::path_is_excluded( '/caf-menu/', $paths ) );
	}

	public function test_excluded_paths_accepts_a_list_and_caps_the_count() {
		$lines = array();
		for ( $i = 0; $i < 80; $i++ ) {
			$lines[] = '/p' . $i;
		}
		$this->assertCount( Settings::EXCLUDED_MAX, Settings::sanitize_paths( $lines ) );
		$this->assertSame( array(), Settings::sanitize_paths( 42 ) );
	}

	public function test_texts_are_plain_and_message_uses_the_html_filter() {
		$clean = Settings::sanitize(
			array(
				'heading' => "  <b>Back</b>\n soon  ",
				'message' => '<p>We are <strong>upgrading</strong>.</p><script>x</script>',
			),
			static function ( $html ) {
				return str_replace( '<script>x</script>', '', $html );
			}
		);
		$this->assertSame( 'Back soon', $clean['heading'] );
		$this->assertSame( '<p>We are <strong>upgrading</strong>.</p>', $clean['message'] );

		$clean = Settings::sanitize( array( 'message' => '<p>Hi</p>' ) );
		$this->assertSame( 'Hi', $clean['message'] );
	}

	public function test_long_texts_are_truncated() {
		$clean = Settings::sanitize( array( 'page_title' => str_repeat( 'a', 500 ) ) );
		$this->assertSame( Settings::TEXT_MAX, strlen( $clean['page_title'] ) );
	}

	public function test_sanitize_is_idempotent() {
		$input = array(
			'enabled'        => '1',
			'mode'           => 'coming_soon',
			'retry_after'    => '7200',
			'excluded_paths' => "/a\n/b/*",
			'heading'        => 'Hello',
			'countdown_end'  => '2027-01-01T09:00',
			'text_color'     => '#ABC',
		);
		$once  = Settings::sanitize( $input );
		$this->assertSame( $once, Settings::sanitize( $once ) );
	}

	public function test_from_storage_keeps_stored_html() {
		$clean = Settings::from_storage( array( 'message' => '<p>Kept</p>' ) );
		$this->assertSame( '<p>Kept</p>', $clean['message'] );
	}
}
