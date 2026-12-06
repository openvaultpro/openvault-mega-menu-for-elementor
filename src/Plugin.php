<?php
/**
 * Plugin bootstrap (singleton).
 *
 * @package OpenVault\MegaMenu
 */

namespace OpenVault\MegaMenu;

use OpenVault\MegaMenu\Admin\Nav_Menu_Fields;
use OpenVault\MegaMenu\Widgets\Mega_Menu_Bar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	/** @var Plugin|null */
	private static $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {

		// "Mega menu grid" field on WordPress menu items (used by the "A WordPress
		// menu" source). Works without Elementor loaded, so it goes first.
		Nav_Menu_Fields::init();

		if ( ! $this->is_compatible() ) {
			return;
		}

		// Editor / widget registration.
		add_action( 'elementor/elements/categories_registered', [ Category::class, 'register' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );

		// Register (not enqueue) assets so get_*_depends() gates them per-page.
		add_action( 'elementor/frontend/after_register_styles', [ Assets::class, 'register_styles' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ Assets::class, 'register_scripts' ] );

		// Editor controls panel: "Edit template" shortcut on each grid control.
		add_action( 'elementor/editor/after_enqueue_scripts', [ Assets::class, 'enqueue_editor_scripts' ] );

		// Editor preview iframe: free the forced-open mobile drawer from trapping
		// containing blocks so the live preview overlays the viewport.
		add_action( 'elementor/preview/enqueue_scripts', [ Assets::class, 'enqueue_editor_preview_scripts' ] );

	}


	public function is_compatible(): bool {
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_missing_elementor' ] );
			return false;
		}
		if ( ! version_compare( ELEMENTOR_VERSION, OPENVAULT_MM_MIN_ELEMENTOR, '>=' ) ) {
			add_action( 'admin_notices', [ $this, 'notice_elementor_version' ] );
			return false;
		}
		return true;
	}

	public function register_widgets( $widgets_manager ): void {
		$widgets_manager->register( new Mega_Menu_Bar() );
	}

	public function notice_missing_elementor(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html__( 'OpenVault Mega Menu requires Elementor to be installed and active.', 'openvault-mega-menu-for-elementor' )
		);
	}

	public function notice_elementor_version(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			sprintf(
				/* translators: %s: minimum Elementor version. */
				esc_html__( 'OpenVault Mega Menu requires Elementor %s or later.', 'openvault-mega-menu-for-elementor' ),
				esc_html( OPENVAULT_MM_MIN_ELEMENTOR )
			)
		);
	}
}
