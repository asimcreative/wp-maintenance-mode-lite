<?php
/**
 * Bypass key and cookie tests.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite\Tests\Unit;

use AsimSaleem\MaintenanceModeLite\Bypass;
use PHPUnit\Framework\TestCase;

final class BypassTest extends TestCase {

	const KEY    = '0123456789abcdef0123456789abcdef';
	const SECRET = 'test-salt';

	public function test_generated_keys_are_valid_and_unique() {
		$a = Bypass::generate_key();
		$b = Bypass::generate_key();
		$this->assertTrue( Bypass::is_valid_key( $a ) );
		$this->assertNotSame( $a, $b );
	}

	public function test_key_validation() {
		$this->assertTrue( Bypass::is_valid_key( self::KEY ) );
		$this->assertFalse( Bypass::is_valid_key( '' ) );
		$this->assertFalse( Bypass::is_valid_key( 'short' ) );
		$this->assertFalse( Bypass::is_valid_key( strtoupper( self::KEY ) ) );
		$this->assertFalse( Bypass::is_valid_key( null ) );
	}

	public function test_matches_key() {
		$this->assertTrue( Bypass::matches_key( self::KEY, self::KEY ) );
		$this->assertTrue( Bypass::matches_key( ' ' . strtoupper( self::KEY ) . ' ', self::KEY ) );
		$this->assertFalse( Bypass::matches_key( 'wrong', self::KEY ) );
		$this->assertFalse( Bypass::matches_key( array( self::KEY ), self::KEY ) );
	}

	public function test_empty_stored_key_never_matches() {
		$this->assertFalse( Bypass::matches_key( '', '' ) );
		$this->assertFalse( Bypass::verify_cookie( Bypass::cookie_value( '', self::SECRET ), '', self::SECRET ) );
	}

	public function test_cookie_does_not_contain_the_key() {
		$cookie = Bypass::cookie_value( self::KEY, self::SECRET );
		$this->assertStringNotContainsString( self::KEY, $cookie );
		$this->assertSame( 64, strlen( $cookie ) );
	}

	public function test_cookie_verification() {
		$cookie = Bypass::cookie_value( self::KEY, self::SECRET );
		$this->assertTrue( Bypass::verify_cookie( $cookie, self::KEY, self::SECRET ) );
		$this->assertFalse( Bypass::verify_cookie( $cookie, self::KEY, 'other-salt' ) );
		$this->assertFalse( Bypass::verify_cookie( $cookie, 'ffffffffffffffffffffffffffffffff', self::SECRET ) );
		$this->assertFalse( Bypass::verify_cookie( '', self::KEY, self::SECRET ) );
		$this->assertFalse( Bypass::verify_cookie( null, self::KEY, self::SECRET ) );
	}
}
