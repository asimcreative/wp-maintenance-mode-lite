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
		add_action( 'template_redirect', array( $this, 'maybe_block' ), 1 );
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
		$can = is_user_logged_in() && current_user_can( $this->settings['bypass_capability'] );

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
	 * Send headers and the page.
	 *
	 * Maintenance: 503 + Retry-After, which tells search engines the outage
	 * is temporary so rankings are kept. Coming soon: 200 + noindex, for a
	 * site that is not public yet.
	 *
	 * @return void
	 */
	private function serve() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // Respected by most page-cache plugins.
		}

		nocache_headers();

		if ( 'maintenance' === $this->settings['mode'] ) {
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
