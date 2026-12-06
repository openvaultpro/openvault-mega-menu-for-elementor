<?php
/**
 * Renders one L3 panel from a saved Elementor template by ID, server-side,
 * cached, with panel images deferred for LCP.
 *
 * @package OpenVault\MegaMenu
 */

namespace OpenVault\MegaMenu\Render;


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Panel_Renderer {

	public static function render( int $template_id, array $opts = [] ): string {
		if ( $template_id <= 0 ) {
			return '';
		}

		// In the Elementor editor/preview, return a light placeholder BEFORE the
		// cache and the nested render. Two problems otherwise, both leaving the
		// edited document's canvas empty while its Structure panel stays intact:
		//   1. get_builder_content_for_display() renders a nested Elementor
		//      document, corrupting the render state of the document being edited.
		//   2. When the header's mega menu references the very template being
		//      edited (same ID), the panel injects a duplicate .elementor-<id>
		//      subtree with duplicate data-elementor-id's, which the editor's
		//      Marionette views can't mount onto.
		// Must run before the panel cache lookup: a warm cache would otherwise return
		// the full grid HTML and re-introduce both problems. The front end never
		// hits this path, so it still renders and caches the real grid. Instead of
		// inert text, the placeholder is a link that opens the grid template in its
		// own Elementor editor (new tab) — edit, save, close, back to the header.
		if ( self::is_elementor_editor() ) {
			$label = isset( $opts['edit_label'] ) ? trim( (string) $opts['edit_label'] ) : '';
			return self::editor_edit_link( $template_id, $label );
		}

		// Resolve to the current-language translation (WPML / Polylang), unless the
		// caller already did (on-demand grids: the REST request has no page language).
		if ( empty( $opts['resolved'] ) ) {
			/**
			 * Filter the resolved panel template ID (e.g. custom multilingual logic).
			 *
			 * @param int $template_id Resolved elementor_library template ID.
			 */
			$template_id = (int) apply_filters( 'openvault_mm/panel_template_id', $template_id );
		}
		if ( $template_id <= 0 ) {
			return '';
		}

		// Recursion guard: never render the document currently being built.
		$current = self::current_document_id();
		if ( $current && $current === $template_id ) {
			return self::fallback( esc_html__( 'The panel template cannot be the one being edited.', 'openvault-mega-menu-for-elementor' ) );
		}

		$post = get_post( $template_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return self::fallback( esc_html__( 'Panel template not available.', 'openvault-mega-menu-for-elementor' ) );
		}

		self::enqueue_template_styles( $template_id );


		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}

		$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id, true );
		if ( ! is_string( $html ) || '' === trim( $html ) ) {
			return self::fallback( esc_html__( 'Panel template is empty.', 'openvault-mega-menu-for-elementor' ) );
		}


		return $html;
	}

	/**
	 * Enqueue the panel template's own CSS on every render, cached or not.
	 *
	 * get_builder_content_for_display() enqueues post-<id>.css only when it
	 * actually runs (cache miss), and never the Elementor 4 atomic styles of
	 * e-flexbox / e-div-block / e-grid / atomic widgets: Elementor collects
	 * those per post through 'elementor/post/render' and writes them on
	 * 'elementor/frontend/after_enqueue_post_styles', which already fired in
	 * <head>. Declaring the template rendered and re-firing the second hook
	 * makes the atomic styles manager enqueue just the new post (it diffs the
	 * post IDs it already handled). Styles enqueued this late print in the
	 * footer; panels only show on interaction, so there is no flash.
	 */
	private static function enqueue_template_styles( int $template_id ): void {
		if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
			\Elementor\Core\Files\CSS\Post::create( $template_id )->enqueue();
		}
		do_action( 'elementor/post/render', $template_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Elementor core hook.
		do_action( 'elementor/frontend/after_enqueue_post_styles' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Elementor core hook.
	}

	/**
	 * True while Elementor is editing or rendering the preview iframe.
	 *
	 * The editor preview iframe carries ?elementor-preview=<id> on the WHOLE
	 * request, so this is the only reliable signal here: while the header is
	 * rendered as editor chrome, get_the_ID() is not the previewed document, so
	 * Preview::is_preview_mode()/Editor::is_edit_mode() (which compare against
	 * get_the_ID()) return false and the nested-render guard never fires.
	 */
	private static function is_elementor_editor(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only mode check, no state change.
		if ( isset( $_GET['elementor-preview'] ) ) {
			return true;
		}
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$p = \Elementor\Plugin::$instance;
		if ( isset( $p->editor ) && method_exists( $p->editor, 'is_edit_mode' ) && $p->editor->is_edit_mode() ) {
			return true;
		}
		return false;
	}

	private static function current_document_id(): int {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return 0;
		}
		$docs = \Elementor\Plugin::$instance->documents ?? null;
		if ( $docs && method_exists( $docs, 'get_current' ) ) {
			$doc = $docs->get_current();
			if ( $doc ) {
				return (int) $doc->get_main_id();
			}
		}
		return (int) get_the_ID();
	}


	/**
	 * Native lazy loading for a grid that must show without JS: the real src
	 * stays, at low priority so it doesn't compete with the page's LCP. On
	 * desktop the closed panel is visibility:hidden (it has a box), so the browser
	 * loads the images near the viewport before the menu opens.
	 *
	 * The quoting is deliberate:
	 * - data-no-lazy / skip-lazy keep WP Rocket's JS lazy load off these images,
	 *   but Rocket then strips loading="lazy" (quoted) from them, which would
	 *   download them on every page view. Unquoted loading=lazy survives.
	 * - Elementor rewrites header images that have width="…" and height="…":
	 *   it adds a second loading attribute and may count them as above the fold.
	 *   Single quotes keep it away.
	 */
	private static function native_lazy_images( string $html ): string {
		return (string) preg_replace_callback(
			'/<img\b[^>]*>/i',
			function ( $m ) {
				$tag = preg_replace( '/\s(?:loading|fetchpriority|decoding|data-no-lazy)=(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+)/i', '', $m[0] );
				$tag = preg_replace( '/\s(width|height)="(\d+)"/i', " $1='$2'", $tag );
				$tag = preg_replace( '/<img\b/i', '<img loading=lazy fetchpriority="low" decoding="async" data-no-lazy="1"', $tag, 1 );
				if ( preg_match( '/\sclass=(["\'])/i', $tag ) ) {
					return preg_replace( '/\sclass=(["\'])(.*?)\1/i', ' class=$1$2 skip-lazy$1', $tag, 1 );
				}
				return preg_replace( '/<img\b/i', '<img class="skip-lazy"', $tag, 1 );
			},
			$html
		);
	}

	private static function fallback( string $msg ): string {
		return '<div class="omm-panel-fallback" role="note">' . esc_html( $msg ) . '</div>';
	}

	/**
	 * Editor placeholder for a grid: a button that opens the grid template in its
	 * own Elementor editor (new tab) so it can be edited, then closed to return to
	 * the header. Shown only in the editor (the real grid renders on the front
	 * end); avoids the nested render that would blank the edited document.
	 */
	private static function editor_edit_link( int $template_id, string $label ): string {
		$label = '' !== $label ? $label : '#' . $template_id;
		$url   = admin_url( 'post.php?post=' . $template_id . '&action=elementor' );
		$text  = sprintf(
			/* translators: %s: grid label. */
			esc_html__( 'Edit grid: %s', 'openvault-mega-menu-for-elementor' ),
			$label
		);
		$hint = esc_html__( 'Opens in a new tab. The real content shows on the front end.', 'openvault-mega-menu-for-elementor' );

		return '<div class="omm-panel-fallback omm-panel-edit" role="note" style="padding:20px;">'
			. '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border:1px solid #2271b1;border-radius:4px;color:#2271b1;background:#fff;text-decoration:none;font-size:14px;font-weight:600;">'
			. '<span aria-hidden="true">&#9998;</span><span>' . esc_html( $text ) . '</span></a>'
			. '<div style="margin-top:8px;font-size:12px;color:#787c82;">' . $hint . '</div></div>';
	}
}
