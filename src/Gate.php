<?php
/**
 * Decides who sees the maintenance page and serves it.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end gate.
 *
 * Hooked to template_redirect, which only runs for theme-rendered front-end
 * requests. wp-login.php, wp-admin, admin-ajax.php, the REST API, wp-cron.php
 * and XML-RPC never reach it; the explicit checks in Rules::is_exempt() are a
 * second line of defence for unusual setups.
 */
final class Gate {

	/**
	 * Effective settings.
	 *
	 * @var array<string, mixed>
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $settings Effective settings.
	 */
	public function __construct( array $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'template_redirect', array( $this, 'maybe_handle_bypass_link' ), 0 );
		add_action( 'template_redirect', array( $this, 'maybe_block' ), 1 );
	}

	/**
	 * The secret bypass key, created on first use.
	 *
	 * @return string
	 */
	public static function bypass_key() {
		$key = get_option( Bypass::KEY_OPTION, '' );
		if ( ! Bypass::is_valid_key( $key ) ) {
			$key = Bypass::generate_key();
			update_option( Bypass::KEY_OPTION, $key, false );
		}
		return $key;
	}

	/**
	 * The shareable bypass URL.
	 *
	 * @return string
	 */
	public static function bypass_url() {
		return add_query_arg( Bypass::QUERY_ARG, self::bypass_key(), home_url( '/' ) );
	}

	/**
	 * Visiting the secret link sets the bypass cookie and redirects to the
	 * same URL without the key, so it does not linger in the address bar,
	 * browser history or analytics.
	 *
	 * @return void
	 */
	public function maybe_handle_bypass_link() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The secret key is the credential; nothing is changed on the site.
		if ( ! isset( $_GET[ Bypass::QUERY_ARG ] ) || ! self::is_active( $this->settings ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- See above.
		$given = sanitize_text_field( wp_unslash( $_GET[ Bypass::QUERY_ARG ] ) );
		if ( ! Bypass::matches_key( $given, self::bypass_key() ) ) {
			return; // Wrong key: the visitor simply sees the maintenance page.
		}

		setcookie(
			Bypass::COOKIE,
			Bypass::cookie_value( self::bypass_key(), wp_salt( 'auth' ) ),
			array(
				'expires'  => time() + (int) $this->settings['bypass_days'] * DAY_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);

		nocache_headers();
		wp_safe_redirect( remove_query_arg( Bypass::QUERY_ARG ) );
		exit;
	}

	/**
	 * Whether the visitor holds a valid bypass cookie.
	 *
	 * @return bool
	 */
	private function has_bypass_cookie() {
		if ( empty( $_COOKIE[ Bypass::COOKIE ] ) ) {
			return false;
		}
		$cookie = sanitize_text_field( wp_unslash( $_COOKIE[ Bypass::COOKIE ] ) );
		return Bypass::verify_cookie( $cookie, self::bypass_key(), wp_salt( 'auth' ) );
	}

	/**
	 * Countdown end as a Unix timestamp (the setting is in the site's time
	 * zone), or null when not set.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return int|null
	 */
	public static function countdown_timestamp( array $settings ) {
		if ( empty( $settings['countdown_end'] ) ) {
			return null;
		}
		$date = date_create_immutable_from_format( 'Y-m-d H:i', $settings['countdown_end'], wp_timezone() );
		return $date ? $date->getTimestamp() : null;
	}

	/**
	 * Whether maintenance mode is in effect right now.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return bool
	 */
	public static function is_active( array $settings ) {
		$active = Rules::is_active(
			(bool) $settings['enabled'],
			(bool) $settings['auto_end'],
			self::countdown_timestamp( $settings ),
			time()
		);

		/**
		 * Filter whether maintenance mode is active for this request.
		 *
		 * @param bool                 $active   Whether it is active.
		 * @param array<string, mixed> $settings Settings.
		 */
		return (bool) apply_filters( 'wpmml_is_active', $active, $settings );
	}

	/**
	 * Request flags for Rules::is_exempt().
	 *
	 * @return array<string, mixed>
	 */
	private function context() {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$home_path   = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		return array(
			'is_admin'   => is_admin(),
			'is_ajax'    => wp_doing_ajax(),
			'is_cron'    => wp_doing_cron(),
			'is_rest'    => defined( 'REST_REQUEST' ) && REST_REQUEST,
			'is_cli'     => defined( 'WP_CLI' ) && WP_CLI,
			'is_login'   => function_exists( 'is_login' ) && is_login(),
			'is_robots'  => is_robots(),
			'is_favicon' => is_favicon(),
			'path'       => Rules::relative_path( $request_uri, $home_path ),
		);
	}

	/**
	 * Whether the current visitor may see the real site.
	 *
	 * @return bool
	 */
	public function can_bypass() {
		$can = ( is_user_logged_in() && current_user_can( $this->settings['bypass_capability'] ) )
			|| $this->has_bypass_cookie();

		/**
		 * Filter whether the current visitor bypasses maintenance mode.
		 *
		 * @param bool                 $can      Whether they bypass it.
		 * @param array<string, mixed> $settings Settings.
		 */
		return (bool) apply_filters( 'wpmml_can_bypass', $can, $this->settings );
	}

	/**
	 * Serve the maintenance page when needed.
	 *
	 * @return void
	 */
	public function maybe_block() {
		if ( $this->is_preview() ) {
			$this->serve( true );
			exit;
		}

		if ( ! self::is_active( $this->settings ) ) {
			return;
		}
		if ( Rules::is_exempt( $this->context(), $this->settings['excluded_paths'] ) ) {
			return;
		}
		if ( $this->can_bypass() ) {
			return;
		}

		$this->serve();
		exit;
	}

	/**
	 * Preview URL for administrators: shows the page even while maintenance
	 * mode is off, with a 200 status and noindex.
	 *
	 * @return string
	 */
	public static function preview_url() {
		return add_query_arg( 'wpmml_preview', '1', home_url( '/' ) );
	}

	/**
	 * Whether this request is an administrator previewing the page.
	 *
	 * @return bool
	 */
	private function is_preview() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview, guarded by a capability check.
		return isset( $_GET['wpmml_preview'] ) && is_user_logged_in() && current_user_can( 'manage_options' );
	}

	/**
	 * Send headers and the page.
	 *
	 * Maintenance: 503 + Retry-After, which tells search engines the outage
	 * is temporary so rankings are kept. Coming soon: 200 + noindex, for a
	 * site that is not public yet.
	 *
	 * @param bool $preview Administrator preview: always 200 + noindex.
	 * @return void
	 */
	private function serve( $preview = false ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// Shared constant understood by most page-cache plugins, so it cannot carry our prefix.
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}

		nocache_headers();

		if ( 'maintenance' === $this->settings['mode'] && ! $preview ) {
			status_header( 503 );
			$retry = Rules::retry_after( self::countdown_timestamp( $this->settings ), time(), (int) $this->settings['retry_after'] );
			header( 'Retry-After: ' . $retry );
		} else {
			status_header( 200 );
			header( 'X-Robots-Tag: noindex, nofollow' );
		}

		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );

		/**
		 * Fires right before the maintenance page is printed.
		 *
		 * @param array<string, mixed> $settings Settings.
		 */
		do_action( 'wpmml_before_page', $this->settings );

		( new Renderer( $this->settings ) )->output();
	}
}
