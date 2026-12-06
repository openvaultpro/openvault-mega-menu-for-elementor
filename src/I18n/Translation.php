<?php
/**
 * Multilingual helpers (WPML / Polylang, with a sensible fallback).
 *
 * @package OpenVault\MegaMenu
 */

namespace OpenVault\MegaMenu\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Translation {

	/**
	 * Current language code. WPML first, then Polylang, else the WP locale.
	 */
	public static function current_lang(): string {
		if ( defined( 'ICL_LANGUAGE_CODE' ) && ICL_LANGUAGE_CODE ) {
			return (string) ICL_LANGUAGE_CODE; // WPML.
		}
		if ( function_exists( 'pll_current_language' ) ) {
			$l = pll_current_language();
			if ( $l ) {
				return (string) $l; // Polylang.
			}
		}
		return determine_locale();
	}

}
