<?php
/**
 * Registers front-end CSS/JS. Handles are returned by the widget's
 * get_style_depends()/get_script_depends(), so Elementor only enqueues
 * them on pages where the widget actually renders.
 *
 * @package OpenVault\MegaMenu
 */

namespace OpenVault\MegaMenu;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Assets {

	const HANDLE              = 'openvault-mm';
	const HANDLE_CRITICAL     = 'openvault-mm-critical';
	const HANDLE_EDITOR       = 'openvault-mm-editor';
	const HANDLE_EDITOR_PREV  = 'openvault-mm-editor-preview';

	public static function register_styles(): void {
		// Critical CSS: no file, content inlined. Prints only when the widget
		// lists this handle in get_style_depends() (i.e. menu is on the page).
		wp_register_style( self::HANDLE_CRITICAL, false, [], OPENVAULT_MM_VER );
		$critical = self::get_critical_css();
		if ( '' !== $critical ) {
			wp_add_inline_style( self::HANDLE_CRITICAL, $critical );
		}

		// Full structural CSS (external, cacheable). Depends on critical for order.
		wp_register_style(
			self::HANDLE,
			OPENVAULT_MM_URL . 'assets/css/megamenu.css',
			[ self::HANDLE_CRITICAL ],
			OPENVAULT_MM_VER
		);
	}

	public static function register_scripts(): void {
		wp_register_script(
			self::HANDLE,
			OPENVAULT_MM_URL . 'assets/js/megamenu.js',
			[],
			OPENVAULT_MM_VER,
			[
				'strategy'  => 'defer',
				'in_footer' => true,
			]
		);
	}

	/**
	 * Editor-only script: adds an "Editar plantilla" link under each Level-2
	 * grid-template control in the widget's repeater. Enqueued in the editor's
	 * top frame (the controls panel), never on the front end.
	 */
	public static function enqueue_editor_scripts(): void {
		wp_enqueue_script(
			self::HANDLE_EDITOR,
			OPENVAULT_MM_URL . 'assets/js/editor.js',
			[],
			OPENVAULT_MM_VER,
			true
		);
		wp_localize_script(
			self::HANDLE_EDITOR,
			'OpenVaultMMEditor',
			[
				'editBase' => admin_url( 'post.php' ),
				'label'    => __( 'Edit template', 'openvault-mega-menu-for-elementor' ),
			]
		);
	}

	/**
	 * Editor PREVIEW-iframe script: frees the forced-open mobile drawer from any
	 * editor wrapper that traps position:fixed, so the live preview overlays the
	 * viewport like it does on the front end. Enqueued only in the preview iframe.
	 */
	public static function enqueue_editor_preview_scripts(): void {
		wp_enqueue_script(
			self::HANDLE_EDITOR_PREV,
			OPENVAULT_MM_URL . 'assets/js/editor-preview.js',
			[],
			OPENVAULT_MM_VER,
			true
		);
	}

	private static function get_critical_css(): string {
		$path = OPENVAULT_MM_PATH . 'assets/css/critical.css';
		if ( ! is_readable( $path ) ) {
			return '';
		}
		$css = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return is_string( $css ) ? self::minify( $css ) : '';
	}

	/**
	 * Conservative minifier. Strips comments and collapses whitespace, but
	 * never touches spaces around + or - (required by calc()).
	 */
	private static function minify( string $css ): string {
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		$css = preg_replace( '/\s+/', ' ', $css );
		$css = preg_replace( '/\s*([{}:;,>])\s*/', '$1', $css );
		$css = str_replace( ';}', '}', $css );
		return trim( (string) $css );
	}
}
