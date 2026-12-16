<?php
/**
 * Minimal WordPress function stubs for the uninstall test.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

if ( ! function_exists( 'is_multisite' ) ) {
	function is_multisite() {
		return ! empty( $GLOBALS['wpmml_test_multisite'] );
	}
}

if ( ! function_exists( 'get_sites' ) ) {
	function get_sites( $args = array() ) {
		return array( 1, 2 );
	}
}

if ( ! function_exists( 'switch_to_blog' ) ) {
	function switch_to_blog( $id ) {
		$GLOBALS['wpmml_test_blog'] = $id;
		return true;
	}
}

if ( ! function_exists( 'restore_current_blog' ) ) {
	function restore_current_blog() {
		$GLOBALS['wpmml_test_blog'] = 0;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $option ) {
		$blog = isset( $GLOBALS['wpmml_test_blog'] ) ? $GLOBALS['wpmml_test_blog'] : 0;
		$GLOBALS['wpmml_test_deleted_options'][] = $blog . ':' . $option;
		return true;
	}
}
