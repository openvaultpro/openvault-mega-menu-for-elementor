<?php
/**
 * Builds the server-rendered mega-menu markup (bar + sidebar + panels).
 *
 * Output model (SEO-friendly: every link is in the HTML):
 *   <div class="omm">
 *     <a class="omm-skip">…</a>
 *     <button class="omm-burger">…</button>          (mobile)
 *     <nav class="omm-nav" aria-label>
 *       <ul class="omm-l1">
 *         <li class="omm-l1-item omm-has-panel">
 *           <a class="omm-l1-link" href>…</a>
 *           <button class="omm-toggle" aria-expanded aria-controls>…</button>
 *           <div class="omm-panel"><div class="omm-panel__inner"><div class="omm-panel__content">
 *             <ul class="omm-l2"> … L2 links/triggers … </ul>
 *             <div class="omm-grids"> … L3 grids (templates by ID) … </div>
 *           </div></div></div>
 *         </li>
 *       </ul>
 *     </nav>
 *   </div>
 *
 * @package OpenVault\MegaMenu
 */

namespace OpenVault\MegaMenu\Render;

use OpenVault\MegaMenu\Admin\Nav_Menu_Fields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Menu_Renderer {

	/** @var array */
	private $settings;
	/** @var string */
	private $widget_id;
	/** @var bool */
	private $defer_images = false;
	/** @var bool Force the mobile drawer open (editor preview only). */
	private $editor_open;
	/** @var bool Force the first L1 panel (level 2) open (editor preview only). */
	private $editor_open_l2;
	/** @var bool L3 grids on demand: the first of each panel in full, the rest as link lists. */
	private $lazy = false;

	public function __construct( array $settings, string $widget_id, bool $editor_open = false, bool $editor_open_l2 = false ) {
		$this->settings       = $settings;
		$this->widget_id      = $widget_id;
		$this->editor_open    = $editor_open;
		$this->editor_open_l2 = $editor_open_l2;
	}

	/**
	 * The item rows, from the widget repeater or from a WordPress menu.
	 */
	private function items(): array {
		if ( 'wp' === ( $this->settings['menu_source'] ?? 'manual' ) ) {
			$menu_id = (int) ( $this->settings['wp_menu'] ?? 0 );
			return Nav_Menu_Fields::items( $menu_id );
		}
		return isset( $this->settings['menu_items'] ) && is_array( $this->settings['menu_items'] )
			? $this->settings['menu_items']
			: [];
	}

	public function get_html(): string {
		$groups = $this->build_tree( $this->items() );

		if ( empty( $groups ) ) {
			return '<!-- OpenVault Mega Menu: no items -->';
		}

		$nav_label    = $this->settings['nav_aria_label'] ?? __( 'Main', 'openvault-mega-menu-for-elementor' );
		$burger_label = $this->settings['burger_label'] ?? __( 'Open menu', 'openvault-mega-menu-for-elementor' );
		$close_label  = $this->settings['close_label'] ?? __( 'Close menu', 'openvault-mega-menu-for-elementor' );
		$skip_text    = $this->settings['skip_text'] ?? __( 'Skip the menu', 'openvault-mega-menu-for-elementor' );
		$stagger      = ( 'yes' === ( $this->settings['stagger_enable'] ?? 'yes' ) ) ? '1' : '0';
		$fullwidth    = ( 'yes' === ( $this->settings['panel_full_width'] ?? '' ) ) ? '1' : '0';
		$drawer_mode  = 'modal';
		$mobile_mode  = 'accordion';
		$morph        = false;
		$extra_attrs  = '';

		// Mobile drawer design (consumed in the @media block via CSS vars/attrs).
		$m_pos  = $this->settings['mobile_position'] ?? 'right';
		$m_pos  = in_array( $m_pos, [ 'left', 'right', 'center' ], true ) ? $m_pos : 'right';
		$m_anim = $this->settings['mobile_anim'] ?? 'slide';
		$m_anim = in_array( $m_anim, [ 'slide', 'fade', 'slide-fade' ], true ) ? $m_anim : 'slide';

		// Custom burger/close icons (fall back to the CSS-drawn bars/X).
		$burger_inner = $this->icon_html( $this->settings['burger_icon'] ?? [], '<span class="omm-burger__bars" aria-hidden="true"></span>' );
		$close_inner  = $this->icon_html( $this->settings['close_icon'] ?? [], '<span class="omm-close__x" aria-hidden="true"></span>' );

		$root   = 'omm-' . $this->widget_id;
		$nav_id = $root . '-nav';
		$end_id = $root . '-end';

		$omm_class = 'omm' . ( $this->editor_open ? ' is-open' : '' );
		$burger_x  = $this->editor_open ? 'true' : 'false';

		$out  = '<div class="' . $omm_class . '" data-omm data-drawer="' . esc_attr( $drawer_mode ) . '" data-mobile="' . esc_attr( $mobile_mode ) . '" data-stagger="' . esc_attr( $stagger ) . '" data-fullwidth="' . esc_attr( $fullwidth ) . '" data-m-pos="' . esc_attr( $m_pos ) . '" data-m-anim="' . esc_attr( $m_anim ) . '"' . $extra_attrs . '>';
		$out .= '<a class="omm-skip" href="#' . esc_attr( $end_id ) . '">' . esc_html( $skip_text ) . '</a>';
		// Morph: the burger doubles as the close button, so it also carries the
		// close icon (shown while open via CSS).
		$burger_html = $morph ? '<span class="omm-burger__open">' . $burger_inner . '</span><span class="omm-burger__close">' . $close_inner . '</span>' : $burger_inner;
		$out .= '<button type="button" class="omm-burger" aria-expanded="' . $burger_x . '" aria-controls="' . esc_attr( $nav_id ) . '" aria-label="' . esc_attr( $burger_label ) . '" data-label-close="' . esc_attr( $close_label ) . '">' . $burger_html . '</button>';
		$out .= '<nav id="' . esc_attr( $nav_id ) . '" class="omm-nav" aria-label="' . esc_attr( $nav_label ) . '">';
		$out .= $this->render_mobile_logo();
		$out .= '<button type="button" class="omm-close" aria-label="' . esc_attr( $close_label ) . '">' . $close_inner . '</button>';
		$out .= '<ul class="omm-l1">';

		$pi        = 0;
		$l2_opened = false; // Open only the FIRST L1 that has a panel.
		foreach ( $groups as $g ) {
			$open_l2 = false;
			if ( $this->editor_open_l2 && ! $l2_opened && ! empty( $g['children'] ) ) {
				$open_l2   = true;
				$l2_opened = true;
			}
			$out .= $this->render_l1( $g, $pi, $open_l2 );
			++$pi;
		}

		$out .= '</ul>';
		$out .= $this->render_drawer_footer();
		$out .= '</nav>';
		$out .= '<span id="' . esc_attr( $end_id ) . '" class="omm-end" tabindex="-1"></span>';
		$out .= '</div>';

		return $out;
	}


	/**
	 * Flatten the ordered rows into L1 groups, each with its L2 children.
	 */
	private function build_tree( array $items ): array {
		$groups = [];
		foreach ( $items as $row ) {
			$level = $row['item_level'] ?? 'l1';
			if ( 'l1' === $level ) {
				$groups[] = [
					'item'     => $row,
					'children' => [],
				];
			} elseif ( ! empty( $groups ) ) {
				$groups[ count( $groups ) - 1 ]['children'][] = $row;
			}
		}
		return $groups;
	}

	private function render_l1( array $g, int $pi, bool $open_l2 = false ): string {
		$item      = $g['item'];
		$children  = $g['children'];
		$label     = $item['item_label'] ?? '';
		$has_panel = ! empty( $children );
		$link      = $item['item_link'] ?? [];
		$has_url   = ! empty( $link['url'] );
		$text      = esc_html( $label ) . $this->badge( $item );

		// Editor preview: force this item's panel (level 2) open. is-open shows it
		// in accordion mode; render_panel adds omm-dd-open for drilldown.
		$open     = $has_panel && $open_l2;
		$expanded = $open ? 'true' : 'false';

		$li = '<li class="omm-l1-item' . ( $has_panel ? ' omm-has-panel' : '' ) . ( $open ? ' is-open' : '' ) . $this->extra_class( $item ) . '">';

		if ( $has_panel ) {
			$panel_id = 'omm-' . $this->widget_id . '-panel-' . $pi;

			if ( $has_url ) {
				$li .= '<a class="omm-l1-link"' . $this->link_attrs( $link ) . '>' . $text . '</a>';
				$li .= '<button type="button" class="omm-toggle" aria-expanded="' . $expanded . '" aria-controls="' . esc_attr( $panel_id ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: menu item label. */ __( 'Show submenu for %s', 'openvault-mega-menu-for-elementor' ), $label ) ) . '"><span class="omm-chevron" aria-hidden="true"></span></button>';
			} else {
				$li .= '<button type="button" class="omm-l1-link omm-toggle" aria-expanded="' . $expanded . '" aria-controls="' . esc_attr( $panel_id ) . '">' . $text . '<span class="omm-chevron" aria-hidden="true"></span></button>';
			}

			$li .= $this->render_panel( $panel_id, $children, $open );
		} elseif ( $has_url ) {
			$li .= '<a class="omm-l1-link"' . $this->link_attrs( $link ) . '>' . $text . '</a>';
		} else {
			$li .= '<span class="omm-l1-link">' . $text . '</span>';
		}

		$li .= '</li>';
		return $li;
	}

	private function render_panel( string $panel_id, array $children, bool $open = false ): string {
		$opts = [ 'defer_images' => $this->defer_images ];
		// Editor preview of level 2: omm-dd-open slides the panel in (drilldown);
		// omm-l2-only hides the grids column so only the sidebar (level 2) shows,
		// not the level-3 grid placeholder. The grid is edited via "Edit
		// template". Both classes are inert on the front end.
		$pcls     = 'omm-panel' . ( $open ? ' omm-dd-open omm-l2-only' : '' );
		$out      = '<div id="' . esc_attr( $panel_id ) . '" class="' . $pcls . '"><div class="omm-panel__inner"><div class="omm-panel__content">';
		$side     = '<ul class="omm-l2">';
		$grids    = '<div class="omm-grids">';
		$lazy_ids = [];

		$gi = 0; // Grid index — advances only for real L2 rows, not separators.
		foreach ( $children as $child ) {
			if ( 'sep' === ( $child['item_level'] ?? 'l2' ) ) {
				$side .= $this->render_l2_separator( $child );
				continue;
			}

			$clabel  = $child['item_label'] ?? '';
			$aria    = $child['item_aria_label'] ?? '';
			$clink   = $child['item_link'] ?? [];
			$tpl_id  = isset( $child['item_panel_template'] ) ? (int) $child['item_panel_template'] : 0;
			$wc_term = 0;
			$has_url = ! empty( $clink['url'] );
			$extra   = $this->extra_class( $child );
			$badge   = $this->badge( $child );

			// No grid: a plain sidebar link. No data-omm-grid (the JS ignores it,
			// so hovering never blanks the grids area), no chevron, no grid
			// column, and the grid index does not advance.
			if ( ! $tpl_id && ! $wc_term ) {
				$plain = '<span class="omm-l2-label">' . esc_html( $clabel ) . '</span>' . $badge;
				$aattr = $aria ? ' aria-label="' . esc_attr( $aria ) . '"' : '';
				$side .= '<li class="omm-l2-item omm-l2-item--link' . $extra . '">'
					. ( $has_url
						? '<a class="omm-l2-link"' . $this->link_attrs( $clink ) . $aattr . '>' . $plain . '</a>'
						: '<span class="omm-l2-link">' . $plain . '</span>' )
					. '</li>';
				continue;
			}

			$grid_id = $panel_id . '-grid-' . $gi;
			$active  = ( 0 === $gi );

			$trigger_attrs  = ' data-omm-grid="' . esc_attr( $grid_id ) . '"';
			$trigger_attrs .= $aria ? ' aria-label="' . esc_attr( $aria ) . '"' : '';

			$label_html = '<span class="omm-l2-label">' . esc_html( $clabel ) . '</span>' . $badge . '<span class="omm-chevron omm-chevron--sm" aria-hidden="true"></span>';

			if ( $has_url ) {
				$inner = '<a class="omm-l2-link"' . $this->link_attrs( $clink ) . $trigger_attrs . '>' . $label_html . '</a>';
			} else {
				$inner = '<button type="button" class="omm-l2-link"' . $trigger_attrs . '>' . $label_html . '</button>';
			}

			$side .= '<li class="omm-l2-item' . ( $active ? ' is-current' : '' ) . $extra . '">' . $inner . '</li>';

			$grid_attr = '';
			$grid_html = '';
			if ( '' === $grid_html && $tpl_id ) {
				// Pass the L2 label so the editor placeholder can show a friendly
				// "Edit grid: <label>" link instead of a bare template ID.
				$grid_html = Panel_Renderer::render( $tpl_id, $opts + [ 'edit_label' => $clabel ] );
			}

			$grids .= '<div id="' . esc_attr( $grid_id ) . '" class="omm-grid' . ( $active ? ' is-active' : '' ) . '" role="region" aria-label="' . esc_attr( $clabel ) . '"' . $grid_attr . '>' . $grid_html . '</div>';

			++$gi;
		}

		$side  .= '</ul>';
		$grids .= '</div>';

		$out .= $side . $grids . '</div></div></div>';
		return $out;
	}

	/**
	 * Optional highlighted badge after an item's label ("New", "Sale").
	 */
	private function badge( array $row ): string {
		return '';
	}

	/**
	 * Render an Elementor Icons-control value to HTML, or a fallback when no icon
	 * is chosen. Used for the burger and close buttons.
	 *
	 * @param mixed  $icon     The control value (array with value/library).
	 * @param string $fallback Markup to use when no custom icon is set.
	 */
	private function icon_html( $icon, string $fallback ): string {
		if ( is_array( $icon ) && ! empty( $icon['value'] ) && class_exists( '\Elementor\Icons_Manager' ) ) {
			$html = \Elementor\Icons_Manager::try_get_icon_html( $icon, [ 'aria-hidden' => 'true' ] );
			if ( is_string( $html ) && '' !== $html ) {
				return '<span class="omm-icon" aria-hidden="true">' . $html . '</span>';
			}
		}
		return $fallback;
	}

	/**
	 * Optional logo/image shown at the top of the mobile drawer.
	 * Hidden on desktop via CSS; rendered server-side so it is crawlable.
	 */
	private function render_mobile_logo(): string {
		return '';
	}

	/**
	 * Optional template under the menu in the mobile drawer (contact block,
	 * language switcher…). Rendered uncached on purpose: its content may depend
	 * on the current URL (e.g. WPML switcher links), which the panel cache key
	 * (template + modified date + language) does not capture.
	 */
	private function render_drawer_footer(): string {
		return '';
	}

	/**
	 * Per-item "CSS class" field, sanitized, plus Elementor's repeater item class
	 * (so per-item style controls reach it), with a leading space (or '').
	 */
	private function extra_class( array $row ): string {
		$raw = isset( $row['item_css_class'] ) ? (string) $row['item_css_class'] : '';
		$cls = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', trim( $raw ) ) ) );
		if ( ! empty( $row['_id'] ) ) {
			$cls[] = 'elementor-repeater-item-' . sanitize_html_class( (string) $row['_id'] );
		}
		return $cls ? ' ' . implode( ' ', $cls ) : '';
	}

	/**
	 * Sidebar separator: a heading (when it has text) or a plain divider line.
	 */
	private function render_l2_separator( array $child ): string {
		$label = trim( (string) ( $child['item_label'] ?? '' ) );
		if ( '' !== $label ) {
			return '<li class="omm-l2-sep omm-l2-sep--label"><span class="omm-l2-sep__label">' . esc_html( $label ) . '</span></li>';
		}
		return '<li class="omm-l2-sep omm-l2-sep--line" role="separator"></li>';
	}

	private function link_attrs( array $link ): string {
		$url   = isset( $link['url'] ) ? $link['url'] : '';
		$attrs = ' href="' . esc_url( $url ? $url : '#' ) . '"';

		$rel = [];
		if ( ! empty( $link['is_external'] ) ) {
			$attrs .= ' target="_blank"';
			$rel[]  = 'noopener';
		}
		if ( ! empty( $link['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}
		if ( $rel ) {
			$attrs .= ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
		}
		return $attrs;
	}
}
