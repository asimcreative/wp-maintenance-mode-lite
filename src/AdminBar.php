<?php
/**
 * Admin bar indicator.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

use AsimSaleem\MaintenanceModeLite\Admin\SettingsPage;
use WP_Admin_Bar;

defined( 'ABSPATH' ) || exit;

/**
 * Shows a highlighted "Maintenance mode" item in the toolbar while the site
 * is closed, so nobody forgets to switch it off.
 */
final class AdminBar {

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
		add_action( 'admin_bar_menu', array( $this, 'add_node' ), 100 );
		add_action( 'wp_enqueue_scripts', array( $this, 'add_style' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'add_style' ) );
	}

	/**
	 * Whether the indicator is shown to the current user.
	 *
	 * @return bool
	 */
	private function visible() {
		if ( ! is_user_logged_in() || ! Gate::is_active( $this->settings ) ) {
			return false;
		}
		return current_user_can( 'manage_options' ) || current_user_can( $this->settings['bypass_capability'] );
	}

	/**
	 * Add the toolbar item.
	 *
	 * @param WP_Admin_Bar $admin_bar Toolbar.
	 * @return void
	 */
	public function add_node( $admin_bar ) {
		if ( ! $admin_bar instanceof WP_Admin_Bar || ! $this->visible() ) {
			return;
		}

		$label = 'coming_soon' === $this->settings['mode']
			? __( 'Coming soon mode', 'wp-maintenance-mode-lite' )
			: __( 'Maintenance mode', 'wp-maintenance-mode-lite' );

		$admin_bar->add_node(
			array(
				'id'    => 'wpmml',
				'title' => '<span class="ab-icon dashicons dashicons-hammer" aria-hidden="true"></span><span class="ab-label">' . esc_html( $label ) . '</span>',
				'href'  => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=' . SettingsPage::SLUG ) : false,
				'meta'  => array(
					'class' => 'wpmml-active',
					'title' => __( 'Visitors see the maintenance page. You are seeing the real site.', 'wp-maintenance-mode-lite' ),
				),
			)
		);

		if ( current_user_can( 'manage_options' ) ) {
			$admin_bar->add_node(
				array(
					'parent' => 'wpmml',
					'id'     => 'wpmml-preview',
					'title'  => esc_html__( 'Preview what visitors see', 'wp-maintenance-mode-lite' ),
					'href'   => Gate::preview_url(),
					'meta'   => array( 'target' => '_blank' ),
				)
			);
		}
	}

	/**
	 * Highlight the item.
	 *
	 * @return void
	 */
	public function add_style() {
		if ( ! is_admin_bar_showing() || ! $this->visible() ) {
			return;
		}
		wp_add_inline_style(
			'admin-bar',
			'#wpadminbar #wp-admin-bar-wpmml > .ab-item{background:#b32d2e;color:#fff}'
			. '#wpadminbar #wp-admin-bar-wpmml > .ab-item:hover,#wpadminbar #wp-admin-bar-wpmml:hover > .ab-item{background:#8a2424;color:#fff}'
			. '#wpadminbar #wp-admin-bar-wpmml .ab-icon:before{color:#fff;top:2px}'
		);
	}
}
