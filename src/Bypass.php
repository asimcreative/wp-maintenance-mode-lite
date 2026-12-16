<?php
/**
 * Secret bypass link and cookie.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free key and cookie logic.
 *
 * The secret link carries the raw key once. The cookie never stores the key
 * itself, only an HMAC of it keyed with a WordPress salt, so a leaked cookie
 * cannot be turned back into a shareable link, and regenerating the key
 * invalidates every cookie issued for the old one.
 */
final class Bypass {

	const KEY_OPTION = 'wpmml_bypass_key';
	const QUERY_ARG  = 'wpmml_bypass';
	const COOKIE     = 'wpmml_bypass';

	/**
	 * A new random key: 32 lowercase hex characters.
	 *
	 * @return string
	 */
	public static function generate_key() {
		return bin2hex( random_bytes( 16 ) );
	}

	/**
	 * Whether a stored key looks valid.
	 *
	 * @param mixed $key Key.
	 * @return bool
	 */
	public static function is_valid_key( $key ) {
		return is_string( $key ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $key );
	}

	/**
	 * Whether the key given in the URL matches the stored key.
	 *
	 * @param mixed  $given  Value from the query string.
	 * @param string $stored Stored key.
	 * @return bool
	 */
	public static function matches_key( $given, $stored ) {
		if ( ! self::is_valid_key( $stored ) || ! is_string( $given ) ) {
			return false;
		}
		return hash_equals( $stored, strtolower( trim( $given ) ) );
	}

	/**
	 * Cookie value for a key.
	 *
	 * @param string $key    Stored key.
	 * @param string $secret Site secret (a WordPress salt).
	 * @return string
	 */
	public static function cookie_value( $key, $secret ) {
		return hash_hmac( 'sha256', 'wpmml-bypass|' . $key, (string) $secret );
	}

	/**
	 * Whether a cookie value grants bypass.
	 *
	 * @param mixed  $cookie Cookie value.
	 * @param string $key    Stored key.
	 * @param string $secret Site secret.
	 * @return bool
	 */
	public static function verify_cookie( $cookie, $key, $secret ) {
		if ( ! is_string( $cookie ) || '' === $cookie || ! self::is_valid_key( $key ) ) {
			return false;
		}
		return hash_equals( self::cookie_value( $key, $secret ), $cookie );
	}
}
