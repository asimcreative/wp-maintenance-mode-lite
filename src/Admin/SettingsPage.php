<?php
/**
 * Settings → Maintenance Mode screen.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite\Admin;

use AsimSaleem\MaintenanceModeLite\Bypass;
use AsimSaleem\MaintenanceModeLite\Gate;
use AsimSaleem\MaintenanceModeLite\Plugin;
use AsimSaleem\MaintenanceModeLite\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen built on the Settings API.
 *
 * Saving goes through options.php: settings_fields() prints the nonce and
 * WordPress checks it plus the "manage_options" capability before calling
 * sanitize(). Regenerating the bypass key is a separate admin-post action
 * with its own nonce and capability check.
 */
final class SettingsPage {

	const SLUG  = 'wp-maintenance-mode-lite';
	const GROUP = 'wpmml';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_wpmml_regenerate_key', array( $this, 'regenerate_key' ) );
	}

	/**
	 * Add the page under Settings.
	 *
	 * @return void
	 */
	public function add_page() {
		add_options_page(
			__( 'Maintenance Mode Lite', 'wp-maintenance-mode-lite' ),
			__( 'Maintenance Mode', 'wp-maintenance-mode-lite' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Media library and the small picker script, only on this screen.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( $hook_suffix ) {
		if ( 'settings_page_' . self::SLUG !== $hook_suffix ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script(
			'wpmml-admin',
			plugins_url( 'assets/admin.js', WPMML_FILE ),
			array( 'jquery' ),
			WPMML_VERSION,
			true
		);
		wp_localize_script(
			'wpmml-admin',
			'wpmmlAdmin',
			array(
				'chooseLogo' => __( 'Choose a logo', 'wp-maintenance-mode-lite' ),
				'useLogo'    => __( 'Use this image', 'wp-maintenance-mode-lite' ),
				'copied'     => __( 'Copied', 'wp-maintenance-mode-lite' ),
			)
		);
	}

	/**
	 * Register the option, sections and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => Settings::defaults(),
				'show_in_rest'      => false,
			)
		);

		foreach ( $this->sections() as $section_id => $section ) {
			add_settings_section( $section_id, $section['title'], array( $this, 'render_section' ), self::SLUG );
			foreach ( $section['fields'] as $key => $field ) {
				add_settings_field(
					'wpmml_' . $key,
					$field['label'],
					array( $this, 'render_field' ),
					self::SLUG,
					$section_id,
					array_merge(
						$field,
						array(
							'key'       => $key,
							'label_for' => in_array( $field['type'], array( 'checkbox', 'logo' ), true ) ? null : 'wpmml_' . $key,
						)
					)
				);
			}
		}
	}

	/**
	 * Sanitize callback: the framework-free sanitizer plus WordPress-only
	 * checks (allowed HTML, attachment type).
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize( $input ) {
		$clean = Settings::sanitize( $input, 'wp_kses_post' );
		if ( $clean['logo_id'] && ! wp_attachment_is_image( $clean['logo_id'] ) ) {
			$clean['logo_id'] = 0;
		}
		return $clean;
	}

	/**
	 * Section and field definitions.
	 *
	 * @return array<string, array{title: string, description: string, fields: array<string, array>}>
	 */
	public function sections() {
		$capabilities = array(
			'manage_options'    => __( 'Administrators (manage_options)', 'wp-maintenance-mode-lite' ),
			'edit_others_posts' => __( 'Editors and above (edit_others_posts)', 'wp-maintenance-mode-lite' ),
			'publish_posts'     => __( 'Authors and above (publish_posts)', 'wp-maintenance-mode-lite' ),
			'edit_posts'        => __( 'Contributors and above (edit_posts)', 'wp-maintenance-mode-lite' ),
			'read'              => __( 'Any logged-in user (read)', 'wp-maintenance-mode-lite' ),
		);

		return array(
			'wpmml_status' => array(
				'title'       => __( 'Status', 'wp-maintenance-mode-lite' ),
				'description' => __( 'While enabled, visitors see the maintenance page. The dashboard, login page, REST API, admin-ajax and WP-Cron keep working.', 'wp-maintenance-mode-lite' ),
				'fields'      => array(
					'enabled'     => array(
						'type'        => 'checkbox',
						'label'       => __( 'Maintenance mode', 'wp-maintenance-mode-lite' ),
						'description' => __( 'Close the site to visitors. If you use a page cache or CDN, purge it after switching this on or off.', 'wp-maintenance-mode-lite' ),
					),
					'mode'        => array(
						'type'        => 'select',
						'label'       => __( 'Mode', 'wp-maintenance-mode-lite' ),
						'description' => __( 'Maintenance sends "503 Service Unavailable" with a Retry-After header, so search engines keep your rankings during short outages. Coming soon sends "200 OK" with noindex, for a site that has not launched yet.', 'wp-maintenance-mode-lite' ),
						'options'     => array(
							'maintenance' => __( 'Maintenance (503)', 'wp-maintenance-mode-lite' ),
							'coming_soon' => __( 'Coming soon (200, noindex)', 'wp-maintenance-mode-lite' ),
						),
					),
					'retry_after' => array(
						'type'        => 'number',
						'label'       => __( 'Retry-After (seconds)', 'wp-maintenance-mode-lite' ),
						'description' => __( 'Used when no countdown is set. With a countdown, the time left is sent instead. 3600 = one hour.', 'wp-maintenance-mode-lite' ),
						'min'         => Settings::RETRY_MIN,
						'max'         => Settings::RETRY_MAX,
					),
				),
			),
			'wpmml_access' => array(
				'title'       => __( 'Who can see the site', 'wp-maintenance-mode-lite' ),
				'description' => __( 'Logged-in users with the chosen capability, and anyone who opened the secret bypass link, see the real site.', 'wp-maintenance-mode-lite' ),
				'fields'      => array(
					'bypass_capability' => array(
						'type'    => 'select',
						'label'   => __( 'Logged-in users', 'wp-maintenance-mode-lite' ),
						'options' => $capabilities,
					),
					'bypass_days'       => array(
						'type'        => 'number',
						'label'       => __( 'Bypass link lasts (days)', 'wp-maintenance-mode-lite' ),
						'description' => __( 'How long the cookie set by the secret link stays valid. Regenerating the link signs everyone out immediately.', 'wp-maintenance-mode-lite' ),
						'min'         => 1,
						'max'         => Settings::BYPASS_DAYS_MAX,
					),
					'excluded_paths'    => array(
						'type'        => 'textarea',
						'label'       => __( 'Always open paths', 'wp-maintenance-mode-lite' ),
						'description' => __( 'One path per line, for example /webhook/payments or /landing/* (the * includes everything below). These stay reachable for everyone.', 'wp-maintenance-mode-lite' ),
					),
				),
			),
			'wpmml_page'   => array(
				'title'       => __( 'Page', 'wp-maintenance-mode-lite' ),
				'description' => __( 'Leave texts empty to use the defaults. The page loads no external fonts or scripts.', 'wp-maintenance-mode-lite' ),
				'fields'      => array(
					'page_title'       => array(
						'type'        => 'text',
						'label'       => __( 'Browser title', 'wp-maintenance-mode-lite' ),
						'placeholder' => __( 'Site name | heading', 'wp-maintenance-mode-lite' ),
					),
					'heading'          => array(
						'type'        => 'text',
						'label'       => __( 'Heading', 'wp-maintenance-mode-lite' ),
						'placeholder' => __( 'We will be back soon', 'wp-maintenance-mode-lite' ),
					),
					'message'          => array(
						'type'        => 'textarea',
						'label'       => __( 'Message', 'wp-maintenance-mode-lite' ),
						'description' => __( 'Basic HTML is allowed (links, bold, lists). Line breaks become paragraphs.', 'wp-maintenance-mode-lite' ),
					),
					'logo_id'          => array(
						'type'  => 'logo',
						'label' => __( 'Logo', 'wp-maintenance-mode-lite' ),
					),
					'background_color' => array(
						'type'  => 'color',
						'label' => __( 'Background colour', 'wp-maintenance-mode-lite' ),
					),
					'text_color'       => array(
						'type'  => 'color',
						'label' => __( 'Text colour', 'wp-maintenance-mode-lite' ),
					),
					'accent_color'     => array(
						'type'  => 'color',
						'label' => __( 'Accent colour', 'wp-maintenance-mode-lite' ),
					),
					'countdown_end'    => array(
						'type'        => 'datetime',
						'label'       => __( 'Back online at', 'wp-maintenance-mode-lite' ),
						'description' => sprintf(
							/* translators: %s: site time zone, e.g. "Asia/Karachi" or "UTC+5". */
							__( 'Optional. In the site time zone (%s).', 'wp-maintenance-mode-lite' ),
							wp_timezone_string()
						),
					),
					'show_countdown'   => array(
						'type'        => 'checkbox',
						'label'       => __( 'Show countdown', 'wp-maintenance-mode-lite' ),
						'description' => __( 'Displays days, hours, minutes and seconds until the time above.', 'wp-maintenance-mode-lite' ),
					),
					'auto_end'         => array(
						'type'        => 'checkbox',
						'label'       => __( 'End automatically', 'wp-maintenance-mode-lite' ),
						'description' => __( 'Reopen the site when the countdown reaches zero, without changing the setting above.', 'wp-maintenance-mode-lite' ),
					),
				),
			),
		);
	}

	/**
	 * Section intro text.
	 *
	 * @param array $args Section args (id, title, callback).
	 * @return void
	 */
	public function render_section( $args ) {
		$sections = $this->sections();
		if ( isset( $args['id'], $sections[ $args['id'] ] ) ) {
			printf( '<p>%s</p>', esc_html( $sections[ $args['id'] ]['description'] ) );
		}
	}

	/**
	 * Render a field.
	 *
	 * @param array $field Field definition plus "key".
	 * @return void
	 */
	public function render_field( $field ) {
		$settings = Settings::from_storage( get_option( Settings::OPTION, array() ) );
		$key      = $field['key'];
		$id       = 'wpmml_' . $key;
		$name     = Settings::OPTION . '[' . $key . ']';
		$value    = isset( $settings[ $key ] ) ? $settings[ $key ] : '';

		switch ( $field['type'] ) {
			case 'checkbox':
				printf(
					'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( (bool) $value, true, false ),
					esc_html__( 'Enabled', 'wp-maintenance-mode-lite' )
				);
				break;

			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['options'] as $option_value => $label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( (string) $option_value ),
						selected( (string) $value, (string) $option_value, false ),
						esc_html( $label )
					);
				}
				echo '</select>';
				break;

			case 'number':
				printf(
					'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$s" min="%4$d" max="%5$d" step="1" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					(int) $field['min'],
					(int) $field['max']
				);
				break;

			case 'textarea':
				printf(
					'<textarea class="large-text" rows="5" id="%1$s" name="%2$s">%3$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_textarea( is_array( $value ) ? implode( "\n", $value ) : (string) $value )
				);
				break;

			case 'color':
				printf(
					'<input type="color" id="%1$s" name="%2$s" value="%3$s" /> <code>%4$s</code>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( strlen( $value ) === 4 ? '#' . str_repeat( $value[1], 2 ) . str_repeat( $value[2], 2 ) . str_repeat( $value[3], 2 ) : $value ),
					esc_html( $value )
				);
				break;

			case 'datetime':
				printf(
					'<input type="datetime-local" id="%1$s" name="%2$s" value="%3$s" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( str_replace( ' ', 'T', (string) $value ) )
				);
				break;

			case 'logo':
				$this->render_logo_field( $name, (int) $value );
				break;

			case 'text':
			default:
				printf(
					'<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' )
				);
				break;
		}

		if ( ! empty( $field['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $field['description'] ) );
		}
	}

	/**
	 * Media library picker for the logo.
	 *
	 * @param string $name     Input name.
	 * @param int    $logo_id  Attachment ID.
	 * @return void
	 */
	private function render_logo_field( $name, $logo_id ) {
		$preview = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';

		echo '<div class="wpmml-logo-field">';
		printf( '<input type="hidden" class="wpmml-logo-id" name="%1$s" value="%2$d" />', esc_attr( $name ), (int) $logo_id );
		printf(
			'<img class="wpmml-logo-preview" src="%1$s" alt="" style="max-width:220px;max-height:120px;display:%2$s;margin-bottom:8px;background:#f0f0f1;padding:4px;" />',
			esc_url( $preview ? $preview : '' ),
			$preview ? 'block' : 'none'
		);
		printf( '<button type="button" class="button wpmml-logo-choose">%s</button> ', esc_html__( 'Choose image', 'wp-maintenance-mode-lite' ) );
		printf(
			'<button type="button" class="button-link wpmml-logo-remove" style="display:%1$s;">%2$s</button>',
			$preview ? 'inline-block' : 'none',
			esc_html__( 'Remove', 'wp-maintenance-mode-lite' )
		);
		echo '</div>';
	}

	/**
	 * Regenerate the secret bypass key (admin-post handler).
	 *
	 * @return void
	 */
	public function regenerate_key() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wp-maintenance-mode-lite' ), 403 );
		}
		check_admin_referer( 'wpmml_regenerate_key' );

		update_option( Bypass::KEY_OPTION, Bypass::generate_key(), false );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'          => self::SLUG,
					'wpmml_notice'  => 'key-regenerated',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = Plugin::settings();

		echo '<div class="wrap">';
		printf(
			'<h1 class="wp-heading-inline">%s</h1> <a href="%s" class="page-title-action" target="_blank" rel="noopener">%s</a><hr class="wp-header-end">',
			esc_html__( 'Maintenance Mode Lite', 'wp-maintenance-mode-lite' ),
			esc_url( Gate::preview_url() ),
			esc_html__( 'Preview page', 'wp-maintenance-mode-lite' )
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only flag set by our own redirect.
		if ( isset( $_GET['wpmml_notice'] ) && 'key-regenerated' === sanitize_key( wp_unslash( $_GET['wpmml_notice'] ) ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html__( 'A new bypass link was created. The old link and every cookie it set no longer work.', 'wp-maintenance-mode-lite' )
			);
		}

		if ( Gate::is_active( $settings ) ) {
			printf(
				'<div class="notice notice-warning inline"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'Maintenance mode is on.', 'wp-maintenance-mode-lite' ),
				esc_html__( 'Visitors see the maintenance page.', 'wp-maintenance-mode-lite' )
			);
		} elseif ( $settings['enabled'] ) {
			printf(
				'<div class="notice notice-info inline"><p>%s</p></div>',
				esc_html__( 'Maintenance mode is enabled, but the countdown has ended and "End automatically" is on, so the site is open.', 'wp-maintenance-mode-lite' )
			);
		}

		echo '<form action="options.php" method="post">';
		settings_fields( self::GROUP );
		do_settings_sections( self::SLUG );
		submit_button();
		echo '</form>';

		$this->render_bypass_box();
		$this->render_footer();
		echo '</div>';
	}

	/**
	 * Secret link with copy and regenerate buttons. Kept outside the settings
	 * form because regenerating is its own request.
	 *
	 * @return void
	 */
	private function render_bypass_box() {
		$url = Gate::bypass_url();

		printf( '<h2>%s</h2>', esc_html__( 'Secret bypass link', 'wp-maintenance-mode-lite' ) );
		printf(
			'<p>%s</p>',
			esc_html__( 'Share this link with clients or testers who do not have an account. Opening it lets that browser see the real site; the key is removed from the address bar right away.', 'wp-maintenance-mode-lite' )
		);
		printf(
			'<p><input type="text" readonly class="large-text code wpmml-bypass-url" value="%1$s" onfocus="this.select();" aria-label="%2$s" /></p>',
			esc_attr( $url ),
			esc_attr__( 'Secret bypass link', 'wp-maintenance-mode-lite' )
		);

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:flex;gap:8px;align-items:center;">';
		echo '<input type="hidden" name="action" value="wpmml_regenerate_key" />';
		wp_nonce_field( 'wpmml_regenerate_key' );
		printf( '<button type="button" class="button wpmml-copy" data-target=".wpmml-bypass-url">%s</button>', esc_html__( 'Copy link', 'wp-maintenance-mode-lite' ) );
		printf(
			'<button type="submit" class="button" onclick="return window.confirm(this.getAttribute(\'data-confirm\'));" data-confirm="%1$s">%2$s</button>',
			esc_attr__( 'Create a new link? The current link and all cookies it set stop working.', 'wp-maintenance-mode-lite' ),
			esc_html__( 'Regenerate link', 'wp-maintenance-mode-lite' )
		);
		echo '</form>';
	}

	/**
	 * Credit line.
	 *
	 * @return void
	 */
	private function render_footer() {
		printf(
			'<p class="wpmml-footer" style="margin-top:2em;color:#646970;">%s</p>',
			wp_kses(
				sprintf(
					/* translators: %s: author link. */
					__( 'Developed by %s', 'wp-maintenance-mode-lite' ),
					'<a href="https://www.asimsaleem.dev" target="_blank" rel="noopener noreferrer">Asim Saleem</a>'
				),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			)
		);
	}
}
