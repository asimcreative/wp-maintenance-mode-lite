<?php
/**
 * Plugin bootstrap.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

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
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'wp-maintenance-mode-lite', false, dirname( plugin_basename( WPMML_FILE ) ) . '/languages' );
	}
}
