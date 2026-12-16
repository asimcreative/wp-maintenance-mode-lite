<?php
/**
 * Maintenance page markup.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

namespace AsimSaleem\MaintenanceModeLite;

defined( 'ABSPATH' ) || exit;

/**
 * Prints a self-contained page: inline CSS, no theme, no wp_head(), no
 * external fonts or scripts.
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
	 * Print the page.
	 *
	 * @return void
	 */
	public function output() {
		$texts = $this->texts();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php echo esc_attr( get_option( 'blog_charset' ) ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $texts['title'] ); ?></title>
</head>
<body>
<main>
	<h1><?php echo esc_html( $texts['heading'] ); ?></h1>
	<div class="wpmml-message"><?php echo wp_kses_post( wpautop( $texts['message'] ) ); ?></div>
</main>
</body>
</html>
		<?php
	}
}
