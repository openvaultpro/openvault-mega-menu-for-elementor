/* OpenVault Mega Menu — editor preview helper (runs inside Elementor's preview
 * iframe only). When the mobile drawer is forced open in the editor (the
 * "Abrir drawer en el editor" switch adds .omm.is-open), the fixed-position
 * drawer/overlay would be trapped inside whatever editor wrapper creates a
 * containing block (transform/filter/contain/will-change on .elementor-element
 * edit-mode wrappers). On the front end megamenu.js neutralises those ancestors
 * when the user opens the drawer; here there is no click, so we do the same
 * while .omm.is-open is present and restore the styles when it closes.
 *
 * Editor-only: enqueued via elementor/preview/enqueue_scripts; never on the site.
 */
( function () {
	"use strict";

	var PROPS = [ "transform", "translate", "scale", "rotate", "perspective", "filter", "backdrop-filter", "-webkit-backdrop-filter" ];
	var CAMEL = { "backdrop-filter": "backdropFilter", "-webkit-backdrop-filter": "webkitBackdropFilter" };
	var saved = [];
	var scheduled = false;

	function set( el, prop, to ) {
		saved.push( { el: el, prop: prop, prev: el.style.getPropertyValue( prop ), pri: el.style.getPropertyPriority( prop ) } );
		el.style.setProperty( prop, to, "important" );
	}

	function restore() {
		for ( var i = saved.length - 1; i >= 0; i-- ) {
			var s = saved[ i ];
			if ( s.prev ) {
				s.el.style.setProperty( s.prop, s.prev, s.pri );
			} else {
				s.el.style.removeProperty( s.prop );
			}
		}
		saved = [];
	}

	function suspend( start ) {
		var el = start ? start.parentElement : null;
		while ( el && el !== document.body && el !== document.documentElement ) {
			var cs = window.getComputedStyle( el );

			// 1) Containing block: free position:fixed from transform/filter/etc.
			for ( var i = 0; i < PROPS.length; i++ ) {
				var prop = PROPS[ i ];
				var val = cs[ CAMEL[ prop ] || prop ];
				if ( val && "none" !== val ) {
					set( el, prop, "none" );
				}
			}
			if ( cs.contain && /paint|layout|strict|content/.test( cs.contain ) ) {
				set( el, "contain", "none" );
			}
			if ( cs.contentVisibility && "visible" !== cs.contentVisibility ) {
				set( el, "content-visibility", "visible" );
			}
			if ( cs.willChange && /transform|filter|perspective|backdrop/.test( cs.willChange ) ) {
				set( el, "will-change", "auto" );
			}

			// 2) Stacking context: let the drawer's huge z-index reach the root so
			// it paints over siblings (e.g. a sticky topbar). fixed/sticky form a
			// context that can't be dissolved by zeroing z-index, so raise the
			// whole context instead; a dissolvable positioned+z-index context is
			// flattened so the drawer floats up.
			if ( "fixed" === cs.position || "sticky" === cs.position ) {
				set( el, "z-index", "2147483000" );
			} else if ( "static" !== cs.position && "auto" !== cs.zIndex ) {
				set( el, "z-index", "auto" );
			}
			if ( "isolate" === cs.isolation ) {
				set( el, "isolation", "auto" );
			}
			if ( parseFloat( cs.opacity ) < 1 ) {
				set( el, "opacity", "1" );
			}
			if ( cs.mixBlendMode && "normal" !== cs.mixBlendMode ) {
				set( el, "mix-blend-mode", "normal" );
			}

			el = el.parentElement;
		}
	}

	function sync() {
		scheduled = false;
		restore();
		var open = document.querySelector( ".omm.is-open" );
		if ( open ) {
			suspend( open.querySelector( ".omm-nav" ) || open );
		}
	}

	function schedule() {
		if ( scheduled ) {
			return;
		}
		scheduled = true;
		( window.requestAnimationFrame || window.setTimeout )( sync );
	}

	sync();

	if ( window.MutationObserver ) {
		new MutationObserver( schedule ).observe( document.body, {
			childList: true,
			subtree: true,
			attributes: true,
			attributeFilter: [ "class" ],
		} );
	}
}() );
