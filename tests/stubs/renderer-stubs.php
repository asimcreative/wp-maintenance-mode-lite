<?php
/**
 * The few WordPress functions Renderer::print_countdown() calls, defined in
 * the plugin's namespace so they never clash with other stubs.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

// phpcs:disable

function __( $text ) {
	return $text;
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}

function get_option( $name ) {
	return 'time_format' === $name ? 'H:i' : 'Y-m-d';
}

function wp_date( $format, $timestamp ) {
	return gmdate( $format, $timestamp );
}
