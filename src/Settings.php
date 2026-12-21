<?php
/**
 * Settings schema, defaults and sanitizer.
 *
 * Framework-free so it can be unit tested. HTML in the message is filtered
 * through a callback (wp_kses_post in WordPress, strip_tags in tests).
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

defined( 'ABSPATH' ) || exit;

/**
 * All settings live in one array option. The secret bypass key is stored
 * separately (see Bypass::KEY_OPTION) so saving the form never touches it.
 */
final class Settings {

	const OPTION = 'wpmml_settings';

	const RETRY_MIN       = 60;          // One minute.
	const RETRY_MAX       = 604800;      // One week.
	const BYPASS_DAYS_MAX = 365;
	const TEXT_MAX        = 200;
	const MESSAGE_MAX     = 5000;
	const EXCLUDED_MAX    = 50;

	/**
	 * Default values. Empty texts mean "use the translated default".
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'enabled'           => false,
			'mode'              => 'maintenance',
			'retry_after'       => 3600,
			'bypass_capability' => 'manage_options',
			'bypass_days'       => 7,
			'excluded_paths'    => array(),
			'page_title'        => '',
			'heading'           => '',
			'message'           => '',
			'logo_id'           => 0,
			'background_color'  => '#f5f5f4',
			'text_color'        => '#1c1917',
			'accent_color'      => '#2563eb',
			'countdown_end'     => '',
			'show_countdown'    => true,
			'auto_end'          => false,
		);
	}

	/**
	 * Allowed modes.
	 *
	 * - maintenance: 503 Service Unavailable with Retry-After.
	 * - coming_soon: 200 OK with noindex, for a site that has not launched.
	 *
	 * @return string[]
	 */
	public static function modes() {
		return array( 'maintenance', 'coming_soon' );
	}

	/**
	 * Capabilities offered for bypassing. "read" means any logged-in user.
	 *
	 * @return string[]
	 */
	public static function capabilities() {
		return array( 'manage_options', 'edit_others_posts', 'publish_posts', 'edit_posts', 'read' );
	}

	/**
	 * Sanitize a full settings array.
	 *
	 * Idempotent, and missing checkboxes are false.
	 *
	 * @param mixed         $input       Raw input.
	 * @param callable|null $html_filter Filter for the message HTML. Defaults to strip_tags.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input, $html_filter = null ) {
		$defaults = self::defaults();
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$clean = array();

		foreach ( array( 'enabled', 'show_countdown', 'auto_end' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) && self::to_bool( $input[ $key ] );
		}

		$clean['mode']              = self::choice( $input, 'mode', self::modes(), $defaults['mode'] );
		$clean['bypass_capability'] = self::choice( $input, 'bypass_capability', self::capabilities(), $defaults['bypass_capability'] );

		$clean['retry_after'] = self::int_between( $input, 'retry_after', self::RETRY_MIN, self::RETRY_MAX, $defaults['retry_after'] );
		$clean['bypass_days'] = self::int_between( $input, 'bypass_days', 1, self::BYPASS_DAYS_MAX, $defaults['bypass_days'] );
		$clean['logo_id']     = isset( $input['logo_id'] ) && is_numeric( $input['logo_id'] ) ? max( 0, (int) $input['logo_id'] ) : 0;

		$clean['excluded_paths'] = self::sanitize_paths( isset( $input['excluded_paths'] ) ? $input['excluded_paths'] : array() );

		$clean['page_title'] = self::plain_text( isset( $input['page_title'] ) ? $input['page_title'] : '', self::TEXT_MAX );
		$clean['heading']    = self::plain_text( isset( $input['heading'] ) ? $input['heading'] : '', self::TEXT_MAX );

		$message          = isset( $input['message'] ) && is_string( $input['message'] ) ? $input['message'] : '';
		$message          = is_callable( $html_filter ) ? (string) call_user_func( $html_filter, $message ) : strip_tags( $message ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Framework-free fallback; WordPress passes wp_kses_post.
		$clean['message'] = trim( self::truncate( $message, self::MESSAGE_MAX ) );

		foreach ( array( 'background_color', 'text_color', 'accent_color' ) as $key ) {
			$color         = isset( $input[ $key ] ) ? self::hex_color( $input[ $key ] ) : null;
			$clean[ $key ] = null === $color ? $defaults[ $key ] : $color;
		}

		$clean['countdown_end'] = self::datetime( isset( $input['countdown_end'] ) ? $input['countdown_end'] : '' );

		return array_merge( $defaults, $clean );
	}

	/**
	 * Stored value merged over the defaults, then sanitized.
	 *
	 * @param mixed $stored Stored option value.
	 * @return array<string, mixed>
	 */
	public static function from_storage( $stored ) {
		if ( ! is_array( $stored ) ) {
			return self::defaults();
		}
		return self::sanitize( array_merge( self::defaults(), $stored ), 'strval' );
	}

	/**
	 * Interpret a checkbox value.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function to_bool( $value ) {
		if ( is_string( $value ) ) {
			$value = strtolower( trim( $value ) );
		}
		return in_array( $value, array( true, 1, '1', 'yes', 'on', 'true' ), true );
	}

	/**
	 * A "#rgb" or "#rrggbb" colour, lowercased, or null.
	 *
	 * @param mixed $value Value.
	 * @return string|null
	 */
	public static function hex_color( $value ) {
		if ( ! is_string( $value ) ) {
			return null;
		}
		$value = strtolower( trim( $value ) );
		return preg_match( '/^#(?:[0-9a-f]{3}){1,2}$/', $value ) ? $value : null;
	}

	/**
	 * A local date and time as "Y-m-d H:i", or "" when empty/invalid.
	 * Accepts the "Y-m-d\TH:i" format of <input type="datetime-local">.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function datetime( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = str_replace( 'T', ' ', trim( $value ) );
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})(?::\d{2})?$/', $value, $m ) ) {
			return '';
		}
		if ( ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || (int) $m[4] > 23 || (int) $m[5] > 59 ) {
			return '';
		}
		return sprintf( '%s-%s-%s %s:%s', $m[1], $m[2], $m[3], $m[4], $m[5] );
	}

	/**
	 * Excluded paths: one per line (string) or a list. Each becomes a
	 * lowercase path starting with "/", optionally ending in "*".
	 *
	 * @param mixed $value Value.
	 * @return string[]
	 */
	public static function sanitize_paths( $value ) {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\r\n]+/', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}

		$paths = array();
		foreach ( $value as $line ) {
			if ( ! is_string( $line ) ) {
				continue;
			}
			// Percent-encode letters outside ASCII ("/café/") the way a browser
			// does; the filter below would drop them and open another path.
			$line = preg_replace_callback(
				'/[^\x00-\x7F]+/',
				static function ( $letters ) {
					return rawurlencode( $letters[0] );
				},
				trim( $line )
			);
			$line = strtolower( $line );
			// Allow full URLs pasted from the browser; keep only the path.
			if ( preg_match( '#^https?://#', $line ) ) {
				$line = (string) parse_url( $line, PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Framework-free class.
			}
			$line = preg_replace( '#[^a-z0-9/_\-.~%*]#', '', $line );
			$wild = '*' === substr( $line, -1 );
			$line = str_replace( '*', '', $line );
			$line = '/' . ltrim( $line, '/' );
			if ( '/' === $line && ! $wild ) {
				continue; // Excluding the home page alone is almost always a mistake.
			}
			if ( '/' === $line && $wild ) {
				continue; // "/*" would exclude the whole site.
			}
			$line .= $wild ? '*' : '';
			if ( ! in_array( $line, $paths, true ) ) {
				$paths[] = $line;
			}
			if ( count( $paths ) >= self::EXCLUDED_MAX ) {
				break;
			}
		}
		return $paths;
	}

	/**
	 * Value from a list of allowed strings.
	 *
	 * @param array    $input    Input.
	 * @param string   $key      Key.
	 * @param string[] $allowed  Allowed values.
	 * @param string   $fallback Fallback.
	 * @return string
	 */
	private static function choice( array $input, $key, array $allowed, $fallback ) {
		$value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * Whole number clamped to a range.
	 *
	 * @param array  $input    Input.
	 * @param string $key      Key.
	 * @param int    $min      Minimum.
	 * @param int    $max      Maximum.
	 * @param int    $fallback Value when missing or not numeric.
	 * @return int
	 */
	private static function int_between( array $input, $key, $min, $max, $fallback ) {
		if ( ! isset( $input[ $key ] ) || ! is_numeric( $input[ $key ] ) ) {
			return $fallback;
		}
		return max( $min, min( $max, (int) $input[ $key ] ) );
	}

	/**
	 * Single-line plain text.
	 *
	 * @param mixed $value Value.
	 * @param int   $max   Maximum length in characters.
	 * @return string
	 */
	private static function plain_text( $value, $max ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = strip_tags( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Framework-free class.
		$value = trim( (string) preg_replace( '/\s+/u', ' ', $value ) );
		return self::truncate( $value, $max );
	}

	/**
	 * Truncate to $max characters (multibyte-safe when mbstring exists).
	 *
	 * @param string $value Value.
	 * @param int    $max   Maximum length.
	 * @return string
	 */
	private static function truncate( $value, $max ) {
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, $max );
		}
		return substr( $value, 0, $max );
	}
}
