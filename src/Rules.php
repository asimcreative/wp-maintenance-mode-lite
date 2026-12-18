<?php
/**
 * Request and schedule rules.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free decisions: is maintenance active, is this request exempt,
 * what Retry-After value to send.
 */
final class Rules {

	/**
	 * Whether maintenance mode is in effect right now.
	 *
	 * @param bool     $enabled  Setting.
	 * @param bool     $auto_end End automatically when the countdown reaches zero.
	 * @param int|null $end      Countdown end as a Unix timestamp, or null.
	 * @param int      $now      Current Unix timestamp.
	 * @return bool
	 */
	public static function is_active( $enabled, $auto_end, $end, $now ) {
		if ( ! $enabled ) {
			return false;
		}
		if ( $auto_end && null !== $end && $end <= $now ) {
			return false;
		}
		return true;
	}

	/**
	 * Retry-After in seconds: time left on the countdown when there is one,
	 * otherwise the configured fallback. Never less than 60 seconds, so
	 * crawlers do not hammer the site in the last minute.
	 *
	 * @param int|null $end      Countdown end timestamp, or null.
	 * @param int      $now      Current timestamp.
	 * @param int      $fallback Seconds to use without a countdown.
	 * @return int
	 */
	public static function retry_after( $end, $now, $fallback ) {
		if ( null !== $end && $end > $now ) {
			return max( 60, (int) ( $end - $now ) );
		}
		return max( 60, (int) $fallback );
	}

	/**
	 * Whether the countdown should be displayed.
	 *
	 * @param bool     $show Setting.
	 * @param int|null $end  Countdown end timestamp.
	 * @param int      $now  Current timestamp.
	 * @return bool
	 */
	public static function show_countdown( $show, $end, $now ) {
		return $show && null !== $end && $end > $now;
	}

	/**
	 * Request path relative to the site's home path, lowercased, always
	 * starting with "/". Query strings and fragments are dropped.
	 *
	 * @param string $request_uri REQUEST_URI.
	 * @param string $home_path   Path of the home URL, e.g. "/blog".
	 * @return string
	 */
	public static function relative_path( $request_uri, $home_path ) {
		$path = (string) parse_url( (string) $request_uri, PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Framework-free class.
		$path = strtolower( rawurldecode( $path ) );
		$home = rtrim( strtolower( (string) $home_path ), '/' );

		if ( '' !== $home && ( $path === $home || 0 === strpos( $path, $home . '/' ) ) ) {
			$path = substr( $path, strlen( $home ) );
		}

		return '/' . ltrim( $path, '/' );
	}

	/**
	 * Whether a path matches one of the excluded patterns.
	 *
	 * "/landing/*" matches "/landing/" and anything below it. Without "*",
	 * the path must match exactly (a trailing slash is ignored).
	 *
	 * Patterns are percent-decoded before matching, because relative_path()
	 * decodes the request path: a URL pasted from the browser, such as a
	 * page with an Urdu or accented slug, is saved as "/%d8%b1.../".
	 *
	 * @param string   $path     Relative path from relative_path().
	 * @param string[] $patterns Patterns from Settings::sanitize_paths().
	 * @return bool
	 */
	public static function path_is_excluded( $path, array $patterns ) {
		$path = rtrim( $path, '/' );
		foreach ( $patterns as $pattern ) {
			$pattern = strtolower( rawurldecode( (string) $pattern ) );
			if ( '*' === substr( $pattern, -1 ) ) {
				$prefix = rtrim( substr( $pattern, 0, -1 ), '/' );
				if ( $path === $prefix || 0 === strpos( $path . '/', $prefix . '/' ) ) {
					return true;
				}
			} elseif ( rtrim( $pattern, '/' ) === $path ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether the request is one maintenance mode never blocks.
	 *
	 * Keys in $context (all optional, default false):
	 * is_admin, is_ajax, is_cron, is_rest, is_cli, is_login, is_robots,
	 * is_favicon, plus "path" for the excluded-paths check.
	 *
	 * @param array<string, mixed> $context  Request flags.
	 * @param string[]             $patterns Excluded path patterns.
	 * @return bool
	 */
	public static function is_exempt( array $context, array $patterns = array() ) {
		foreach ( array( 'is_admin', 'is_ajax', 'is_cron', 'is_rest', 'is_cli', 'is_login', 'is_robots', 'is_favicon' ) as $flag ) {
			if ( ! empty( $context[ $flag ] ) ) {
				return true;
			}
		}
		if ( isset( $context['path'] ) && $patterns ) {
			return self::path_is_excluded( (string) $context['path'], $patterns );
		}
		return false;
	}
}
