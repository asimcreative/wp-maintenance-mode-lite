<?php
/**
 * Uninstall: remove the plugin's settings and bypass key.
 *
 * Bypass cookies already set in visitors' browsers stop working because the
 * key they were signed for is gone.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete the options for the current site.
 *
 * @return void
 */
function wpmml_uninstall_site() {
	delete_option( 'wpmml_settings' );
	delete_option( 'wpmml_bypass_key' );
}

if ( is_multisite() ) {
	$wpmml_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wpmml_site_ids as $wpmml_site_id ) {
		switch_to_blog( (int) $wpmml_site_id );
		wpmml_uninstall_site();
		restore_current_blog();
	}
} else {
	wpmml_uninstall_site();
}
