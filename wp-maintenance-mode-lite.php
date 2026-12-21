<?php
/**
 * Plugin Name:       WP Maintenance Mode Lite
 * Plugin URI:        https://github.com/asimcreative/wp-maintenance-mode-lite
 * Description:       Lightweight maintenance and coming-soon mode: 503 status with Retry-After for visitors, bypass by capability or secret link, a customisable page with logo, colours and countdown, and no external assets.
 * Version:           1.0.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Muhammad Asim Saleem
 * Author URI:        https://www.asimsaleem.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-maintenance-mode-lite
 * Domain Path:       /languages
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WPMML_VERSION' ) ) {
	return;
}

define( 'WPMML_VERSION', '1.0.1' );
define( 'WPMML_FILE', __FILE__ );
define( 'WPMML_DIR', __DIR__ . '/' );

/*
 * Small PSR-4 autoloader for the plugin's own classes. Composer is only used
 * for development tooling, so the plugin runs without a vendor directory.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'AsimSaleem\\MaintenanceModeLite\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = WPMML_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( \AsimSaleem\MaintenanceModeLite\Plugin::class, 'activate' ) );
add_action( 'plugins_loaded', array( \AsimSaleem\MaintenanceModeLite\Plugin::class, 'boot' ) );
