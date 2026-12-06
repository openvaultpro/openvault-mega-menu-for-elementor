<?php
/**
 * The single custom Elementor widget: OpenVault Mega Menu Bar.
 *
 * @package OpenVault\MegaMenu
 */

namespace OpenVault\MegaMenu\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use OpenVault\MegaMenu\Assets;
use OpenVault\MegaMenu\Category;
use OpenVault\MegaMenu\Controls\Template_Query;
use OpenVault\MegaMenu\Render\Menu_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Mega_Menu_Bar extends Widget_Base {

	public function get_name() {
		return 'openvault-mega-menu';
	}

	public function get_title() {
		return esc_html__( 'OpenVault Mega Menu Bar', 'openvault-mega-menu-for-elementor' );
	}

	public function get_icon() {
		return 'eicon-menu-bar';
	}

	public function get_categories() {
		return [ Category::SLUG ];
	}

	public function get_keywords() {
		return [ 'menu', 'mega', 'nav', 'header', 'openvault' ];
	}

	public function get_style_depends() {
		return [ Assets::HANDLE_CRITICAL, Assets::HANDLE ];
	}

	public function get_script_depends() {
		return [ Assets::HANDLE ];
	}

	protected function register_controls() {
		$this->controls_content();
		$this->controls_accessibility();
		$this->controls_pro_teaser();
		$this->controls_style_bar();
		$this->controls_style_mobile();
		$this->controls_style_panel();
		$this->controls_style_animation();
	}

	/**
	 * One closed section listing what Pro adds, with a link. Nothing in the
	 * free widget is locked: Pro is a separate plugin.
	 */
	private function controls_pro_teaser() {
		$this->start_controls_section(
			'sec_pro',
			[
				'label' => esc_html__( 'More with Pro', 'openvault-mega-menu-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);
		$this->add_control(
			'pro_teaser',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => '<p>' . esc_html__( 'OpenVault Mega Menu Pro adds WooCommerce category grids, grids loaded on demand, drilldown and accordion + grid mobile menus, a logo and template in the drawer, badges, click analytics for GA4 and WPML/Polylang.', 'openvault-mega-menu-for-elementor' ) . '</p><p><a href="https://openvault.pro/plugins/openvault-mega-menu?utm_source=wp-plugin&amp;utm_medium=widget&amp;utm_campaign=mega-menu-free" target="_blank" rel="noopener">' . esc_html__( 'See OpenVault Mega Menu Pro', 'openvault-mega-menu-for-elementor' ) . ' &rarr;</a></p>',
				'content_classes' => 'elementor-descriptor',
			]
		);
		$this->end_controls_section();
	}


	/* ------------------------------------------ Style: mobile drawer --- */

	private function controls_style_mobile() {
		$this->start_controls_section(
			'sec_style_mobile',
			[
				'label' => esc_html__( 'Mobile — Drawer (design)', 'openvault-mega-menu-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'mobile_preview_open',
			[
				'label'        => esc_html__( 'Open the drawer in the editor', 'openvault-mega-menu-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'openvault-mega-menu-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'openvault-mega-menu-for-elementor' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Editor only: keeps the mobile menu open so changes show live. Switch the editor to mobile/tablet view to see it. Does not affect the live site.', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$this->add_control(
			'mobile_preview_open_l2',
			[
				'label'        => esc_html__( 'Also open level 2', 'openvault-mega-menu-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'openvault-mega-menu-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'openvault-mega-menu-for-elementor' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Editor only: opens the panel (level 2) of the first item with a submenu, since clicks do not work in the editor. Does not affect the live site.', 'openvault-mega-menu-for-elementor' ),
				'condition'    => [ 'mobile_preview_open' => 'yes' ],
				'separator'    => 'after',
			]
		);

		$this->add_control(
			'mobile_position',
			[
				'label'       => esc_html__( 'Position', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::CHOOSE,
				'default'     => 'right',
				'options'     => [
					'left'   => [
						'title' => esc_html__( 'Left', 'openvault-mega-menu-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					],
					'center' => [
						'title' => esc_html__( 'Center', 'openvault-mega-menu-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					],
					'right'  => [
						'title' => esc_html__( 'Right', 'openvault-mega-menu-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					],
				],
				'toggle'      => false,
				'description' => esc_html__( 'Side the menu is anchored to and slides from. Center = floating centred panel (always fades).', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$this->add_control(
			'mobile_anim',
			[
				'label'     => esc_html__( 'Enter/exit effect', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'slide',
				'options'   => [
					'slide'      => esc_html__( 'Slide', 'openvault-mega-menu-for-elementor' ),
					'fade'       => esc_html__( 'Fade', 'openvault-mega-menu-for-elementor' ),
					'slide-fade' => esc_html__( 'Slide + fade', 'openvault-mega-menu-for-elementor' ),
				],
				'condition' => [ 'mobile_position!' => 'center' ],
			]
		);

		$this->add_control(
			'mobile_anim_duration',
			[
				'label'      => esc_html__( 'Effect duration (ms)', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'ms' ],
				'range'      => [ 'ms' => [ 'min' => 0, 'max' => 1000, 'step' => 10 ] ],
				'default'    => [ 'unit' => 'ms', 'size' => 250 ],
				'selectors'  => [ '{{WRAPPER}} .omm' => '--omm-drawer-dur: {{SIZE}}ms;' ],
			]
		);

		$this->add_control(
			'mobile_width',
			[
				'label'       => esc_html__( 'Drawer width', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ 'px', '%', 'vw' ],
				'range'       => [
					'px' => [ 'min' => 200, 'max' => 1200 ],
					'%'  => [ 'min' => 20, 'max' => 100 ],
					'vw' => [ 'min' => 20, 'max' => 100 ],
				],
				'description' => esc_html__( 'Empty = automatic (min(86vw, 380px)). Set 100% for full screen.', 'openvault-mega-menu-for-elementor' ),
				'selectors'   => [ '{{WRAPPER}} .omm' => '--omm-drawer-w: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'mobile_height',
			[
				'label'       => esc_html__( 'Drawer height', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ 'px', '%', 'vh' ],
				'range'       => [
					'px' => [ 'min' => 200, 'max' => 1200 ],
					'%'  => [ 'min' => 20, 'max' => 100 ],
					'vh' => [ 'min' => 20, 'max' => 100 ],
				],
				'description' => esc_html__( 'Empty = 100%. On left/right the panel is anchored to the top.', 'openvault-mega-menu-for-elementor' ),
				'selectors'   => [ '{{WRAPPER}} .omm' => '--omm-drawer-h: {{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'mobile_bg',
			[
				'label'     => esc_html__( 'Background colour', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm' => '--omm-drawer-bg: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'mobile_color',
			[
				'label'     => esc_html__( 'Text colour', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm' => '--omm-drawer-color: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'mobile_radius',
			[
				'label'      => esc_html__( 'Container border radius', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [ '{{WRAPPER}} .omm' => '--omm-drawer-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'mobile_padding',
			[
				'label'      => esc_html__( 'Container padding', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'selectors'  => [ '{{WRAPPER}} .omm' => '--omm-drawer-pad: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'mobile_overlay',
			[
				'label'       => esc_html__( 'Background overlay colour', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Use the opacity picker for transparency.', 'openvault-mega-menu-for-elementor' ),
				'selectors'   => [ '{{WRAPPER}} .omm' => '--omm-overlay-bg: {{VALUE}};' ],
			]
		);

		// ----- Botones (hamburguesa / cerrar) -----
		$this->add_control(
			'mobile_buttons_heading',
			[
				'label'     => esc_html__( 'Buttons (hamburger / close)', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		$this->add_control(
			'burger_icon',
			[
				'label'       => esc_html__( 'Hamburger icon', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'description' => esc_html__( 'Empty = default bars icon.', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$this->add_control(
			'close_icon',
			[
				'label'       => esc_html__( 'Close icon', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'description' => esc_html__( 'Empty = default X.', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$this->add_control(
			'mobile_btn_color',
			[
				'label'     => esc_html__( 'Button colour', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .omm' => '--omm-burger-color: {{VALUE}}; --omm-close-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'mobile_btn_size',
			[
				'label'      => esc_html__( 'Button icon size', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 14, 'max' => 48 ] ],
				'selectors'  => [ '{{WRAPPER}} .omm' => '--omm-btn-icon: {{SIZE}}{{UNIT}};' ],
			]
		);


		$this->end_controls_section();
	}

	/* -------------------------------------------------- Content -------- */

	private function controls_content() {
		$this->start_controls_section(
			'sec_menu',
			[
				'label' => esc_html__( 'Menu', 'openvault-mega-menu-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'menu_source',
			[
				'label'   => esc_html__( 'Menu source', 'openvault-mega-menu-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'manual',
				'options' => [
					'manual' => esc_html__( 'Items built here', 'openvault-mega-menu-for-elementor' ),
					'wp'     => esc_html__( 'A WordPress menu', 'openvault-mega-menu-for-elementor' ),
				],
			]
		);

		$this->add_control(
			'wp_menu',
			[
				'label'       => esc_html__( 'WordPress menu', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $this->menu_options(),
				'default'     => '',
				'condition'   => [ 'menu_source' => 'wp' ],
				'description' => esc_html__( 'Top-level items become Level 1 and their children Level 2. Pick each Level 2 grid in Appearance > Menus, in the item\'s "Mega menu grid" field. Deeper levels are ignored.', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$this->add_control(
			'menu_help',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Add the items in order. A Level 2 item belongs to the Level 1 item above it. For each Level 2 item, pick the saved template (image grid) shown in the panel.', 'openvault-mega-menu-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => [ 'menu_source' => 'manual' ],
			]
		);

		$rep = new Repeater();

		$rep->add_control(
			'item_level',
			[
				'label'   => esc_html__( 'Level', 'openvault-mega-menu-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'l1',
				'options' => [
					'l1'  => esc_html__( 'Level 1 (bar)', 'openvault-mega-menu-for-elementor' ),
					'l2'  => esc_html__( 'Level 2 (sidebar + grid)', 'openvault-mega-menu-for-elementor' ),
					'sep' => esc_html__( 'Sidebar separator', 'openvault-mega-menu-for-elementor' ),
				],
				'description' => esc_html__( 'Separator: with text = heading (e.g. "BY TYPE"); without text = divider line.', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$rep->add_control(
			'item_label',
			[
				'label'   => esc_html__( 'Text', 'openvault-mega-menu-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Item', 'openvault-mega-menu-for-elementor' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$rep->add_control(
			'item_link',
			[
				'label'       => esc_html__( 'Link', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => [ 'active' => true ],
				'placeholder' => 'https://...',
				'condition'   => [ 'item_level!' => 'sep' ],
			]
		);

		$tpl_condition = [ 'item_level' => 'l2' ];

		$rep->add_control(
			'item_panel_template',
			[
				'label'       => esc_html__( 'Grid template (panel)', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => Template_Query::options(),
				'label_block' => true,
				'condition'   => $tpl_condition,
				'description' => esc_html__( 'Saved Elementor template rendered in the panel. Empty = plain sidebar link (no grid).', 'openvault-mega-menu-for-elementor' ),
			]
		);


		$rep->add_control(
			'item_css_class',
			[
				'label'       => esc_html__( 'CSS class (optional)', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => [ 'item_level!' => 'sep' ],
				'description' => esc_html__( 'Added to the item <li>. Useful: omm-hide-desktop, omm-hide-mobile.', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$rep->add_control(
			'item_aria_label',
			[
				'label'     => esc_html__( 'Accessible label (optional)', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => [ 'item_level' => 'l2' ],
			]
		);

		$this->add_control(
			'menu_items',
			[
				'label'       => esc_html__( 'Items', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $rep->get_controls(),
				'title_field' => '{{{ item_level === "l2" ? "↳ " : ( item_level === "sep" ? "— " : "" ) }}}{{{ item_label || ( item_level === "sep" ? "———" : "" ) }}}',
				'default'     => [
					[
						'item_level' => 'l1',
						'item_label' => esc_html__( 'Home', 'openvault-mega-menu-for-elementor' ),
					],
				],
				'condition'   => [ 'menu_source' => 'manual' ],
			]
		);


		$this->end_controls_section();
	}

	/**
	 * WordPress menus for the "A WordPress menu" source: [ term_id => name ].
	 */
	private function menu_options(): array {
		$opts = [ '' => esc_html__( '— Select a menu —', 'openvault-mega-menu-for-elementor' ) ];
		foreach ( wp_get_nav_menus() as $menu ) {
			$opts[ (string) $menu->term_id ] = $menu->name;
		}
		return $opts;
	}

	/* -------------------------------------------- Accessibility -------- */

	private function controls_accessibility() {
		$this->start_controls_section(
			'sec_a11y',
			[
				'label' => esc_html__( 'Accessibility and mobile', 'openvault-mega-menu-for-elementor' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'nav_aria_label',
			[
				'label'   => esc_html__( 'Menu aria-label', 'openvault-mega-menu-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Main', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$this->add_control(
			'burger_label',
			[
				'label'   => esc_html__( 'Hamburger button label', 'openvault-mega-menu-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Open menu', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$this->add_control(
			'close_label',
			[
				'label'   => esc_html__( 'Close button label (mobile)', 'openvault-mega-menu-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Close menu', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$this->add_control(
			'skip_text',
			[
				'label'   => esc_html__( '"Skip the menu" link text', 'openvault-mega-menu-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Skip the menu', 'openvault-mega-menu-for-elementor' ),
			]
		);


		$this->end_controls_section();
	}

	/* ------------------------------------------------- Style: bar ------ */

	private function controls_style_bar() {
		$this->start_controls_section(
			'sec_style_bar',
			[
				'label' => esc_html__( 'Bar (Level 1)', 'openvault-mega-menu-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'     => 'bar_bg',
				'selector' => '{{WRAPPER}} .omm-nav',
			]
		);

		$this->add_responsive_control(
			'bar_height',
			[
				'label'      => esc_html__( 'Bar height', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 40, 'max' => 120 ] ],
				'selectors'  => [ '{{WRAPPER}} .omm-l1' => 'min-height:{{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'bar_align',
			[
				'label'       => esc_html__( 'Bar alignment (desktop)', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::CHOOSE,
				'options'     => [
					'flex-start' => [
						'title' => esc_html__( 'Left', 'openvault-mega-menu-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					],
					'center'     => [
						'title' => esc_html__( 'Center', 'openvault-mega-menu-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					],
					'flex-end'   => [
						'title' => esc_html__( 'Right', 'openvault-mega-menu-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					],
				],
				'default'     => 'flex-start',
				'toggle'      => false,
				'description' => esc_html__( 'Alignment of the bar items within the widget width. Desktop only (on mobile the menu stacks).', 'openvault-mega-menu-for-elementor' ),
				// Consumed by .omm-l1 { justify-content } inside the desktop @media,
				// so it never affects the stacked mobile drawer.
				'selectors'   => [ '{{WRAPPER}} .omm' => '--omm-l1-justify:{{VALUE}};' ],
			]
		);

		$this->add_control(
			'l1_gap',
			[
				'label'       => esc_html__( 'Item spacing (bar, desktop)', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ 'px', 'em' ],
				'range'       => [ 'px' => [ 'min' => 0, 'max' => 60 ] ],
				'description' => esc_html__( 'Horizontal spacing between the bar items (Level 1) on desktop.', 'openvault-mega-menu-for-elementor' ),
				// Desktop (horizontal) gap. Written as a var so the mobile drawer
				// can override it with its own vertical gap, never inheriting this.
				'selectors'   => [ '{{WRAPPER}} .omm' => '--omm-l1-gap:{{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_control(
			'l1_gap_mobile',
			[
				'label'       => esc_html__( 'Vertical spacing on mobile (main menu)', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ 'px', 'em' ],
				'range'       => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
				'description' => esc_html__( 'Vertical space between menu items (Level 1) when they stack in the mobile menu. Default 0.', 'openvault-mega-menu-for-elementor' ),
				'selectors'   => [ '{{WRAPPER}} .omm' => '--omm-l1-gap-m:{{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'l1_typo',
				'selector' => '{{WRAPPER}} .omm-l1-link, {{WRAPPER}} .omm button.omm-l1-link',
			]
		);

		$this->start_controls_tabs( 'l1_color_tabs' );

		$this->start_controls_tab( 'l1_color_normal', [ 'label' => esc_html__( 'Normal', 'openvault-mega-menu-for-elementor' ) ] );
		$this->add_control(
			'l1_color',
			[
				'label'     => esc_html__( 'Colour', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm-l1-link, {{WRAPPER}} .omm button.omm-l1-link' => 'color:{{VALUE}};' ],
			]
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'l1_color_hover', [ 'label' => esc_html__( 'Hover / active', 'openvault-mega-menu-for-elementor' ) ] );
		$this->add_control(
			'l1_color_h',
			[
				'label'     => esc_html__( 'Colour', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm-l1-item:hover .omm-l1-link,{{WRAPPER}} .omm-l1-link:focus-visible,{{WRAPPER}} .omm .omm-l1-item:hover button.omm-l1-link,{{WRAPPER}} .omm button.omm-l1-link:focus-visible' => 'color:{{VALUE}};' ],
			]
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}


	/* --------------------------------------------- Style: panel -------- */

	private function controls_style_panel() {
		$this->start_controls_section(
			'sec_style_panel',
			[
				'label' => esc_html__( 'Panel and sidebar (Level 2)', 'openvault-mega-menu-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'panel_full_width',
			[
				'label'        => esc_html__( 'Full-width background', 'openvault-mega-menu-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'description'  => esc_html__( 'The panel background spans the whole screen width; the content (sidebar + grid) stays centred and limited. (Desktop only.)', 'openvault-mega-menu-for-elementor' ),
				'separator'    => 'before',
			]
		);

		$this->add_responsive_control(
			'panel_content_width',
			[
				'label'       => esc_html__( 'Content width', 'openvault-mega-menu-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => [ 'px', '%', 'vw' ],
				'range'       => [
					'px' => [ 'min' => 600, 'max' => 1920 ],
					'%'  => [ 'min' => 40, 'max' => 100 ],
					'vw' => [ 'min' => 40, 'max' => 100 ],
				],
				'selectors'   => [ '{{WRAPPER}} .omm' => '--omm-content-w:{{SIZE}}{{UNIT}};' ],
				'condition'   => [ 'panel_full_width' => 'yes' ],
				'description' => esc_html__( 'Empty = uses the boxed width set in Elementor. Set a value to force another width.', 'openvault-mega-menu-for-elementor' ),
			]
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'     => 'panel_bg',
				'selector' => '{{WRAPPER}} .omm-panel__inner',
			]
		);

		$this->add_responsive_control(
			'panel_padding',
			[
				'label'      => esc_html__( 'Panel padding', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'selectors'  => [ '{{WRAPPER}} .omm-grids' => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .omm-panel__inner',
			]
		);

		$this->add_responsive_control(
			'sidebar_width',
			[
				'label'      => esc_html__( 'Sidebar width', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', '%' ],
				'range'      => [ 'px' => [ 'min' => 160, 'max' => 420 ] ],
				'selectors'  => [ '{{WRAPPER}} .omm' => '--omm-sidebar-w:{{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'l2_gap',
			[
				'label'      => esc_html__( 'Space between items', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px', 'em' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
				'selectors'  => [ '{{WRAPPER}} .omm' => '--omm-l2-gap:{{SIZE}}{{UNIT}};' ],
			]
		);

		$this->add_responsive_control(
			'l2_sidebar_padding',
			[
				'label'      => esc_html__( 'Sidebar padding', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', 'em', 'rem' ],
				'selectors'  => [ '{{WRAPPER}} .omm-l2' => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		// Heading: Group_Control_Background doesn't render its own label as a
		// visible header, so two background groups look identical. Label each.
		$this->add_control(
			'l2_sidebar_bg_heading',
			[
				'label'     => esc_html__( 'Sidebar background (left)', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		// Per-device background COLOUR for the sidebar. Elementor's COLOR control is
		// NOT responsive (no device switcher), so we expose one colour per device
		// and write each to its own CSS var; the stylesheet applies them with a
		// cascade in the matching @media (desktop -> tablet <=1024 -> mobile <=767).
		// Solid colour by design (gradient/image still available via "Fondo del
		// panel" on .omm-panel__inner).
		$this->add_control(
			'l2_bg_color',
			[
				'label'     => esc_html__( 'Background colour — desktop', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm' => '--omm-l2bg:{{VALUE}};' ],
			]
		);


		// Background of the grids column (right of the sidebar). Independent from
		// the sidebar background: each grid column stretches to full panel height,
		// so two solid colours split cleanly at the sidebar edge at ANY width — no
		// fragile percentage gradient needed.
		$this->add_control(
			'grids_bg_heading',
			[
				'label'     => esc_html__( 'Grids area background (right)', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		// Per-device background COLOUR for the grids area (same approach as sidebar).
		$this->add_control(
			'grids_bg_color',
			[
				'label'     => esc_html__( 'Background colour — desktop', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm' => '--omm-gbg:{{VALUE}};' ],
			]
		);


		$this->add_control(
			'l2_divider_color',
			[
				'label'     => esc_html__( 'Sidebar divider colour', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm-l2' => 'border-inline-end-color:{{VALUE}};' ],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'l2_typo',
				'selector' => '{{WRAPPER}} .omm-l2-link, {{WRAPPER}} .omm button.omm-l2-link',
			]
		);

		// Item appearance: tabs for Normal vs Hover/active states.
		$this->start_controls_tabs( 'l2_item_tabs' );

		$this->start_controls_tab( 'l2_item_normal', [ 'label' => esc_html__( 'Normal', 'openvault-mega-menu-for-elementor' ) ] );
		$this->add_control(
			'l2_color',
			[
				'label'     => esc_html__( 'Text colour', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm-l2-link, {{WRAPPER}} .omm button.omm-l2-link' => 'color:{{VALUE}};' ],
			]
		);
		$this->add_control(
			'l2_item_bg',
			[
				'label'     => esc_html__( 'Item background', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm-l2-link, {{WRAPPER}} .omm button.omm-l2-link' => 'background-color:{{VALUE}};' ],
			]
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'l2_item_hover', [ 'label' => esc_html__( 'Hover / active', 'openvault-mega-menu-for-elementor' ) ] );
		$this->add_control(
			'l2_color_active',
			[
				'label'     => esc_html__( 'Text colour', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm-l2-item.is-current .omm-l2-link,{{WRAPPER}} .omm-l2-link:hover,{{WRAPPER}} .omm-l2-link:focus-visible,{{WRAPPER}} .omm .omm-l2-item.is-current button.omm-l2-link,{{WRAPPER}} .omm button.omm-l2-link:hover,{{WRAPPER}} .omm button.omm-l2-link:focus-visible' => 'color:{{VALUE}};' ],
			]
		);
		$this->add_control(
			'l2_item_bg_hover',
			[
				'label'     => esc_html__( 'Background (hover/active)', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm-l2-item.is-current .omm-l2-link,{{WRAPPER}} .omm-l2-link:hover,{{WRAPPER}} .omm-l2-link:focus-visible,{{WRAPPER}} .omm .omm-l2-item.is-current button.omm-l2-link,{{WRAPPER}} .omm button.omm-l2-link:hover,{{WRAPPER}} .omm button.omm-l2-link:focus-visible' => 'background-color:{{VALUE}};' ],
			]
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'      => 'l2_item_border',
				'label'     => esc_html__( 'Item border', 'openvault-mega-menu-for-elementor' ),
				'selector'  => '{{WRAPPER}} .omm-l2-link',
				'separator' => 'before',
			]
		);

		$this->add_responsive_control(
			'l2_item_radius',
			[
				'label'      => esc_html__( 'Item border radius', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [ '{{WRAPPER}} .omm-l2-link' => 'border-radius:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
			]
		);

		// Separators (heading + divider line).
		$this->add_control(
			'l2_sep_heading',
			[
				'label'     => esc_html__( 'Separators', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			]
		);

		// Typography of the heading separators (e.g. "POR TIPO"). Selector carries
		// both classes + {{WRAPPER}} so it outranks the base rule
		// (.omm-l2-sep--label .omm-l2-sep__label) and its 0.72em font-size.
		// Group_Control_Typography is responsive (per-device font-size etc.).
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'l2_sep_typo',
				'label'    => esc_html__( 'Heading typography', 'openvault-mega-menu-for-elementor' ),
				'selector' => '{{WRAPPER}} .omm-l2-sep--label .omm-l2-sep__label',
			]
		);

		$this->add_control(
			'l2_sep_color',
			[
				'label'     => esc_html__( 'Heading colour (text)', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm' => '--omm-sep-color:{{VALUE}};' ],
			]
		);

		$this->add_control(
			'l2_sep_line',
			[
				'label'     => esc_html__( 'Divider line colour', 'openvault-mega-menu-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [ '{{WRAPPER}} .omm' => '--omm-sep-line:{{VALUE}};' ],
			]
		);

		$this->end_controls_section();
	}

	/* ----------------------------------------- Style: animation -------- */

	private function controls_style_animation() {
		$this->start_controls_section(
			'sec_style_anim',
			[
				'label' => esc_html__( 'Animation (stagger)', 'openvault-mega-menu-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'stagger_enable',
			[
				'label'   => esc_html__( 'Turn on stagger', 'openvault-mega-menu-for-elementor' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			]
		);

		$this->add_control(
			'stagger_step',
			[
				'label'      => esc_html__( 'Delay per item (ms)', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '' ],
				'range'      => [ '' => [ 'min' => 0, 'max' => 150 ] ],
				'default'    => [ 'size' => 40 ],
				'selectors'  => [ '{{WRAPPER}} .omm' => '--omm-step:{{SIZE}}ms;' ],
				'condition'  => [ 'stagger_enable' => 'yes' ],
			]
		);

		$this->add_control(
			'stagger_dur',
			[
				'label'      => esc_html__( 'Duration (ms)', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '' ],
				'range'      => [ '' => [ 'min' => 100, 'max' => 800 ] ],
				'default'    => [ 'size' => 300 ],
				'selectors'  => [ '{{WRAPPER}} .omm' => '--omm-dur:{{SIZE}}ms;' ],
			]
		);

		$this->add_control(
			'stagger_cap',
			[
				'label'      => esc_html__( 'Maximum steps', 'openvault-mega-menu-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ '' ],
				'range'      => [ '' => [ 'min' => 1, 'max' => 20 ] ],
				'default'    => [ 'size' => 8 ],
				'selectors'  => [ '{{WRAPPER}} .omm' => '--omm-cap:{{SIZE}};' ],
				'condition'  => [ 'stagger_enable' => 'yes' ],
			]
		);

		$this->end_controls_section();
	}

	/* ---------------------------------------------------- Render ------- */

	protected function render() {
		$settings = $this->get_settings_for_display();

		// Editor-only live preview: force the mobile drawer open while editing
		// THIS header, so the design controls can be tweaked and seen live.
		// Switch the editor to a mobile/tablet view to see it (the drawer only
		// exists under the mobile @media). Never affects the front end.
		$editor_open    = ( 'yes' === ( $settings['mobile_preview_open'] ?? '' ) ) && $this->is_editing_this_document();
		$editor_open_l2 = $editor_open && ( 'yes' === ( $settings['mobile_preview_open_l2'] ?? '' ) );

		$renderer = new Menu_Renderer( $settings, (string) $this->get_id(), $editor_open, $editor_open_l2 );
		echo $renderer->get_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup is escaped in the renderer; panel HTML is trusted Elementor output.
	}

	/**
	 * True while editing THIS widget's document in Elementor — and never on the
	 * front end, nor when the header is rendered as chrome inside another
	 * document's editor. Covers two editor render paths:
	 *   - AJAX re-render (changing a control): targets the edited widget directly,
	 *     so an elementor_ajax render of this widget is always "this document".
	 *   - Full preview iframe load: ?elementor-preview=<id> must match the
	 *     document currently being rendered (else the header is mere chrome).
	 */
	private function is_editing_this_document(): bool {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only mode check.
		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() && isset( $_REQUEST['action'] ) && 'elementor_ajax' === $_REQUEST['action'] ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['elementor-preview'] ) ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$previewed = (int) $_GET['elementor-preview'];
		if ( $previewed <= 0 ) {
			return false;
		}
		$docs = \Elementor\Plugin::$instance->documents ?? null;
		if ( $docs && method_exists( $docs, 'get_current' ) ) {
			$doc = $docs->get_current();
			if ( $doc ) {
				return (int) $doc->get_main_id() === $previewed;
			}
		}
		return false;
	}

	protected function content_template() {
		?>
		<div class="omm-editor-placeholder" style="padding:24px;border:1px dashed #c3c4c7;border-radius:6px;text-align:center;color:#50575e;line-height:1.6;">
			<strong>OpenVault Mega Menu Bar</strong><br>
			<?php echo esc_html__( 'The menu renders on the front end. While editing the header, hover a dropdown to open it and edit its grid.', 'openvault-mega-menu-for-elementor' ); ?>
		</div>
		<?php
	}
}
