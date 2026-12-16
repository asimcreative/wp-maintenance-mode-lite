<?php
/**
 * PHPUnit bootstrap.
 *
 * Only the framework-free classes are tested, so the WordPress test suite is
 * not needed. ABSPATH is defined so the "defined( 'ABSPATH' ) || exit;" guard
 * at the top of each class file passes.
 *
 * @package AsimSaleem\MaintenanceModeLite
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
