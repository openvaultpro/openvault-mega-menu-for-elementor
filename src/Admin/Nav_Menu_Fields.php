<?php
/**
 * "Mega menu grid" field on WordPress menu items (Appearance > Menus).
 *
 * With the widget's "A WordPress menu" source, the second-level items take
 * their panel grid from this field, so a site can keep managing its menu where
 * it always has.
 *
 * @package OpenVault\MegaMenu
 */

namespace OpenVault\MegaMenu\Admin;

use OpenVault\MegaMenu\Controls\Template_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Nav_Menu_Fields {

	const META = '_openvault_mm_grid_template';

	public static function init(): void {
		add_action( 'wp_nav_menu_item_custom_fields', [ __CLASS__, 'field' ], 10, 2 );
		add_action( 'wp_update_nav_menu_item', [ __CLASS__, 'save' ], 10, 2 );
	}

	/**
	 * @param int      $item_id   Menu item ID.
	 * @param \WP_Post $menu_item Menu item.
	 */
	public static function field( $item_id, $menu_item ): void {
		$item_id = (int) $item_id;
		$current = self::template( $item_id );
		static $options = null; // One query for the whole menu screen, not one per item.
		if ( null === $options ) {
			$options       = Template_Query::options();
			$options['']   = __( '— None —', 'openvault-mega-menu-for-elementor' );
		}
		$name    = 'openvault_mm_grid_template[' . $item_id . ']';
		$id      = 'openvault-mm-grid-template-' . $item_id;
		?>
		<p class="field-openvault-mm-grid description description-wide">
			<label for="<?php echo esc_attr( $id ); ?>">
				<?php esc_html_e( 'Mega menu grid', 'openvault-mega-menu-for-elementor' ); ?><br>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="widefat">
					<?php foreach ( $options as $value => $label ) : ?>
						<option value="<?php echo esc_attr( (string) $value ); ?>" <?php selected( $current, (string) $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<span class="description"><?php esc_html_e( 'Saved Elementor template shown in the OpenVault Mega Menu panel when this is a second-level item.', 'openvault-mega-menu-for-elementor' ); ?></span>
		</p>
		<?php
	}

	/**
	 * @param int $menu_id         Menu ID.
	 * @param int $menu_item_db_id Menu item ID.
	 */
	public static function save( $menu_id, $menu_item_db_id ): void {
		// Only the classic menu screen posts this field; programmatic updates
		// (imports, the Customizer) leave the stored value alone.
		if ( ! isset( $_POST['openvault_mm_grid_template'], $_POST['update-nav-menu-nonce'] ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_theme_options' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['update-nav-menu-nonce'] ) ), 'update-nav_menu' ) ) {
			return;
		}
		$values = wp_unslash( $_POST['openvault_mm_grid_template'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per item below.
		if ( ! is_array( $values ) || ! array_key_exists( $menu_item_db_id, $values ) ) {
			return;
		}
		$tpl = absint( $values[ $menu_item_db_id ] );
		if ( $tpl > 0 ) {
			update_post_meta( (int) $menu_item_db_id, self::META, $tpl );
		} else {
			delete_post_meta( (int) $menu_item_db_id, self::META );
		}
	}

	private static function template( int $item_id ): string {
		$tpl = (string) get_post_meta( $item_id, self::META, true );
		return $tpl;
	}

	/**
	 * Turn a WordPress menu into the widget's item rows: top-level items become
	 * Level 1, their children Level 2 (with the grid from the field above).
	 * Deeper levels are skipped.
	 *
	 * @param int $menu_id Nav menu term ID.
	 */
	public static function items( int $menu_id ): array {
		$menu_items = $menu_id > 0 ? wp_get_nav_menu_items( $menu_id, [ 'update_post_term_cache' => false ] ) : [];
		if ( ! is_array( $menu_items ) || ! $menu_items ) {
			return [];
		}

		$top  = [];
		$kids = [];
		foreach ( $menu_items as $mi ) {
			$parent = (int) $mi->menu_item_parent;
			if ( 0 === $parent ) {
				$top[] = $mi;
			} else {
				$kids[ $parent ][] = $mi;
			}
		}

		$rows = [];
		foreach ( $top as $mi ) {
			$rows[] = self::row( $mi, 'l1' );
			foreach ( $kids[ (int) $mi->ID ] ?? [] as $child ) {
				$row                        = self::row( $child, 'l2' );
				$row['item_panel_template'] = self::template( (int) $child->ID );
				$rows[]                     = $row;
			}
		}
		return $rows;
	}

	private static function row( $mi, string $level ): array {
		$classes = is_array( $mi->classes ) ? array_filter( $mi->classes ) : [];
		$rel     = (string) $mi->xfn;
		return [
			'_id'             => 'wp' . (int) $mi->ID,
			'item_level'      => $level,
			'item_label'      => wp_specialchars_decode( (string) $mi->title, ENT_QUOTES ), // Escaped again on output.
			'item_link'       => [
				'url'         => (string) $mi->url,
				'is_external' => '_blank' === $mi->target ? 'on' : '',
				'nofollow'    => false !== strpos( $rel, 'nofollow' ) ? 'on' : '',
			],
			'item_css_class'  => implode( ' ', $classes ),
			'item_aria_label' => (string) $mi->attr_title,
		];
	}
}
