<?php
/**
 * Builds the options list for the panel-template picker control.
 *
 * @package OpenVault\MegaMenu
 */

namespace OpenVault\MegaMenu\Controls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Template_Query {

	/**
	 * Returns [ template_id => "Title (#id)" ] from the elementor_library CPT.
	 * Preloaded SELECT2; fine for typical sites. For very large libraries an
	 * ajax QUERY control would be preferable (future enhancement).
	 */
	public static function options(): array {
		$opts = [ '' => esc_html__( '— Select a template —', 'openvault-mega-menu-for-elementor' ) ];

		$posts = get_posts(
			[
				'post_type'        => 'elementor_library',
				'post_status'      => 'publish',
				'posts_per_page'   => 200,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			]
		);

		foreach ( $posts as $p ) {
			$opts[ (string) $p->ID ] = $p->post_title . ' (#' . $p->ID . ')';
		}

		return $opts;
	}
}
