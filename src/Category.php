<?php
/**
 * Registers the "OpenVault" widget category.
 *
 * @package OpenVault\MegaMenu
 */

namespace OpenVault\MegaMenu;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Category {

	const SLUG = 'openvault';

	public static function register( $elements_manager ): void {
		$elements_manager->add_category(
			self::SLUG,
			[
				'title' => esc_html__( 'OpenVault', 'openvault-mega-menu-for-elementor' ),
				'icon'  => 'eicon-menu-bar',
			]
		);
	}
}
