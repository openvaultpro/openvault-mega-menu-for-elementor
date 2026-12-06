<?php
/**
 * Plugin Name:       OpenVault Mega Menu for Elementor
 * Description:       SEO-first, fast mega menu for Elementor: a bar, a sidebar of second-level links and image grids built from saved templates, with a staggered animation and an accessible mobile drawer.
 * Version:           2.1.0
 * Author:            OpenVault
 * Author URI:        https://openvault.pro
 * Text Domain:       openvault-mega-menu-for-elementor
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Elementor tested up to: 4.3
 *
 * @package OpenVault\MegaMenu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

// Free and Pro share this code: only the first one loaded runs.
if ( defined( 'OPENVAULT_MM_VER' ) ) {
	return;
}

// The Pro version includes everything this one does: stay idle while it is active.
if ( in_array( 'openvault-mega-menu/openvault-mega-menu.php', (array) get_option( 'active_plugins', array() ), true ) ) {
	return;
}

define( 'OPENVAULT_MM_VER', '2.1.0' );
define( 'OPENVAULT_MM_FILE', __FILE__ );
define( 'OPENVAULT_MM_PATH', plugin_dir_path( __FILE__ ) );
define( 'OPENVAULT_MM_URL', plugin_dir_url( __FILE__ ) );
define( 'OPENVAULT_MM_MIN_ELEMENTOR', '3.5.0' );

/**
 * PSR-4 autoloader: OpenVault\MegaMenu\Foo\Bar => src/Foo/Bar.php
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'OpenVault\\MegaMenu\\';
		$len    = strlen( $prefix );
		if ( 0 !== strncmp( $prefix, $class, $len ) ) {
			return;
		}
		$relative = substr( $class, $len );
		$file     = OPENVAULT_MM_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		\OpenVault\MegaMenu\Plugin::instance();
	}
);
