<?php
/**
 * Plugin bootstrap.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

use AsimSaleem\MaintenanceModeLite\Admin\SettingsPage;

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything together.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Boot on plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		$settings = self::settings();

		( new Gate( $settings ) )->register();
		( new AdminBar( $settings ) )->register();

		if ( is_admin() ) {
			( new SettingsPage() )->register();
			add_filter( 'plugin_action_links_' . plugin_basename( WPMML_FILE ), array( __CLASS__, 'action_links' ) );
		}
	}

	/**
	 * Effective settings: stored values merged over defaults, then the
	 * "wpmml_settings" filter.
	 *
	 * @return array<string, mixed>
	 */
	public static function settings() {
		$settings = Settings::from_storage( get_option( Settings::OPTION, array() ) );

		/**
		 * Filter the effective settings. Values are sanitized again afterwards.
		 *
		 * @param array<string, mixed> $settings Settings.
		 */
		$filtered = apply_filters( 'wpmml_settings', $settings );

		return Settings::from_storage( is_array( $filtered ) ? $filtered : $settings );
	}

	/**
	 * Activation: make sure a bypass key exists. Maintenance mode itself stays
	 * off until it is switched on in the settings.
	 *
	 * @return void
	 */
	public static function activate() {
		Gate::bypass_key();
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'wp-maintenance-mode-lite', false, dirname( plugin_basename( WPMML_FILE ) ) . '/languages' );
	}

	/**
	 * Add a "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . SettingsPage::SLUG ) ),
				esc_html__( 'Settings', 'wp-maintenance-mode-lite' )
			)
		);
		return $links;
	}
}
