<?php
/**
 * Maintenance page markup.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

defined( 'ABSPATH' ) || exit;

/**
 * Prints a self-contained page: inline CSS and JavaScript, system fonts, the
 * logo from your own media library. No theme, no wp_head(), no external
 * requests from the visitor's browser.
 *
 * A theme can replace the page entirely by shipping "wpmml-page.php"; it
 * receives the prepared data in $wpmml (see data()).
 */
final class Renderer {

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
	 * Texts with translated fallbacks for empty settings.
	 *
	 * @return array{title: string, heading: string, message: string}
	 */
	public function texts() {
		$s         = $this->settings;
		$site      = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$is_launch = 'coming_soon' === $s['mode'];

		$heading = '' !== $s['heading'] ? $s['heading'] : (
			$is_launch
				? __( 'Coming soon', 'wp-maintenance-mode-lite' )
				: __( 'We will be back soon', 'wp-maintenance-mode-lite' )
		);

		$message = '' !== $s['message'] ? $s['message'] : (
			$is_launch
				? __( 'Something new is on the way. Please check back soon.', 'wp-maintenance-mode-lite' )
				: __( 'We are doing some scheduled maintenance. Please check back shortly.', 'wp-maintenance-mode-lite' )
		);

		$title = '' !== $s['page_title'] ? $s['page_title'] : ( '' !== $site ? $site . ' | ' . $heading : $heading );

		return array(
			'title'   => $title,
			'heading' => $heading,
			'message' => $message,
		);
	}

	/**
	 * Everything the page needs, also handed to theme templates.
	 *
	 * @return array<string, mixed>
	 */
	public function data() {
		$end  = Gate::countdown_timestamp( $this->settings );
		$data = array(
			'settings'      => $this->settings,
			'texts'         => $this->texts(),
			'site_name'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'logo_html'     => $this->logo_html(),
			'countdown_end' => Rules::show_countdown( (bool) $this->settings['show_countdown'], $end, time() ) ? $end : null,
		);

		/**
		 * Filter the data used to render the maintenance page.
		 *
		 * @param array<string, mixed> $data Page data.
		 */
		return (array) apply_filters( 'wpmml_page_data', $data );
	}

	/**
	 * Logo <img> from the media library, or an empty string.
	 *
	 * @return string
	 */
	private function logo_html() {
		$id = (int) $this->settings['logo_id'];
		if ( $id <= 0 || ! wp_attachment_is_image( $id ) ) {
			return '';
		}
		return (string) wp_get_attachment_image(
			$id,
			'medium',
			false,
			array(
				'class'   => 'wpmml-logo',
				'alt'     => get_bloginfo( 'name' ),
				'loading' => 'eager',
			)
		);
	}

	/**
	 * Print the page, or include the theme's template when it has one.
	 *
	 * @return void
	 */
	public function output() {
		$wpmml = $this->data();

		/**
		 * Filter the template file used for the maintenance page. Return an
		 * absolute path to a PHP file; it receives the page data in $wpmml.
		 *
		 * @param string $file Template path, or "" for the built-in page.
		 */
		$template = (string) apply_filters( 'wpmml_template_file', (string) locate_template( 'wpmml-page.php' ) );
		if ( '' !== $template && is_readable( $template ) ) {
			include $template;
			return;
		}

		$this->print_page( $wpmml );
	}

	/**
	 * Built-in page.
	 *
	 * @param array<string, mixed> $wpmml Page data.
	 * @return void
	 */
	private function print_page( array $wpmml ) {
		$s     = $wpmml['settings'];
		$texts = $wpmml['texts'];
		$end   = $wpmml['countdown_end'];

		// Colours come from the sanitized settings, but page data is filterable.
		$defaults = Settings::defaults();
		$colors   = array();
		foreach ( array( 'background_color', 'text_color', 'accent_color' ) as $key ) {
			$color          = isset( $s[ $key ] ) ? Settings::hex_color( $s[ $key ] ) : null;
			$colors[ $key ] = null === $color ? $defaults[ $key ] : $color;
		}
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php echo esc_attr( get_option( 'blog_charset' ) ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $texts['title'] ); ?></title>
		<?php
		$icon = get_site_icon_url( 64 );
		if ( $icon ) {
			printf( '<link rel="icon" href="%s">' . "\n", esc_url( $icon ) );
		}
		?>
<style>
:root {
	--wpmml-bg: <?php echo esc_html( $colors['background_color'] ); ?>;
	--wpmml-text: <?php echo esc_html( $colors['text_color'] ); ?>;
	--wpmml-accent: <?php echo esc_html( $colors['accent_color'] ); ?>;
}
*, *::before, *::after { box-sizing: border-box; }
html, body { height: 100%; margin: 0; }
body {
	display: flex;
	align-items: center;
	justify-content: center;
	padding: 2rem 1.25rem;
	background: var(--wpmml-bg);
	color: var(--wpmml-text);
	font: 400 1.0625rem/1.65 system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
	text-align: center;
	-webkit-font-smoothing: antialiased;
}
main { width: 100%; max-width: 40rem; }
.wpmml-logo { display: block; max-width: 220px; max-height: 120px; width: auto; height: auto; margin: 0 auto 2rem; }
h1 { margin: 0 0 1rem; font-size: clamp(1.75rem, 5vw, 2.75rem); line-height: 1.15; font-weight: 700; letter-spacing: -0.01em; }
.wpmml-message { opacity: .85; }
.wpmml-message p { margin: 0 0 1em; }
.wpmml-message a { color: var(--wpmml-accent); }
.wpmml-countdown { display: flex; justify-content: center; gap: .75rem; margin: 2rem 0 0; padding: 0; list-style: none; }
.wpmml-countdown li { min-width: 4.5rem; padding: .75rem .5rem; border: 1px solid color-mix(in srgb, var(--wpmml-text) 15%, transparent); border-radius: .75rem; }
.wpmml-countdown strong { display: block; color: var(--wpmml-accent); font-size: 1.75rem; line-height: 1.1; font-variant-numeric: tabular-nums; }
.wpmml-countdown span { font-size: .75rem; text-transform: uppercase; letter-spacing: .08em; opacity: .7; }
.wpmml-until { margin-top: .75rem; font-size: .875rem; opacity: .7; }
@media (prefers-reduced-motion: no-preference) { main { animation: wpmml-in .4s ease-out both; } }
@keyframes wpmml-in { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
</style>
</head>
<body>
<main>
		<?php
		if ( '' !== $wpmml['logo_html'] ) {
			echo wp_kses_post( $wpmml['logo_html'] );
		}
		?>
	<h1><?php echo esc_html( $texts['heading'] ); ?></h1>
	<div class="wpmml-message"><?php echo wp_kses_post( wpautop( $texts['message'] ) ); ?></div>
		<?php
		if ( null !== $end ) {
			$this->print_countdown( (int) $end );
		}
		?>
</main>
</body>
</html>
		<?php
	}

	/**
	 * Countdown markup and its inline script.
	 *
	 * The server renders the starting values, so the countdown is correct
	 * without JavaScript; the script only keeps it ticking. It counts from
	 * the seconds left on the server, not from the visitor's clock: a clock
	 * that runs ahead would show the wrong time and reload the page in a loop
	 * once it passed the end.
	 *
	 * @param int $end Countdown end timestamp.
	 * @return void
	 */
	private function print_countdown( $end ) {
		$left  = max( 0, $end - time() );
		$parts = array(
			'days'    => array( intdiv( $left, 86400 ), __( 'Days', 'wp-maintenance-mode-lite' ) ),
			'hours'   => array( intdiv( $left % 86400, 3600 ), __( 'Hours', 'wp-maintenance-mode-lite' ) ),
			'minutes' => array( intdiv( $left % 3600, 60 ), __( 'Minutes', 'wp-maintenance-mode-lite' ) ),
			'seconds' => array( $left % 60, __( 'Seconds', 'wp-maintenance-mode-lite' ) ),
		);

		printf( '<ul class="wpmml-countdown" data-left="%d" aria-hidden="true">', (int) $left );
		foreach ( $parts as $unit => $part ) {
			printf(
				'<li><strong data-unit="%1$s">%2$s</strong><span>%3$s</span></li>',
				esc_attr( $unit ),
				esc_html( str_pad( (string) $part[0], 2, '0', STR_PAD_LEFT ) ),
				esc_html( $part[1] )
			);
		}
		echo '</ul>';

		printf(
			'<p class="wpmml-until">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: date and time the site is expected back. */
					__( 'Expected back: %s', 'wp-maintenance-mode-lite' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end )
				)
			)
		);
		?>
<script>
(function () {
	var list = document.querySelector('.wpmml-countdown');
	if (!list) { return; }
	var end = Date.now() + parseInt(list.getAttribute('data-left'), 10) * 1000;
	var cells = {};
	['days', 'hours', 'minutes', 'seconds'].forEach(function (u) { cells[u] = list.querySelector('[data-unit="' + u + '"]'); });
	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function tick() {
		var left = Math.max(0, Math.floor((end - Date.now()) / 1000));
		cells.days.textContent = pad(Math.floor(left / 86400));
		cells.hours.textContent = pad(Math.floor(left % 86400 / 3600));
		cells.minutes.textContent = pad(Math.floor(left % 3600 / 60));
		cells.seconds.textContent = pad(left % 60);
		if (left === 0) {
			clearInterval(timer);
			setTimeout(function () { window.location.reload(); }, 5000);
		}
	}
	var timer = setInterval(tick, 1000);
	tick();
})();
</script>
		<?php
	}
}
