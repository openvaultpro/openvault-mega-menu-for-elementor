/* OpenVault Mega Menu — Elementor editor panel enhancement.
 *
 * Adds an "Editar plantilla" link right under the "Plantilla del grid (panel)"
 * SELECT2 control in each Level-2 repeater item, opening the chosen grid
 * template in its own Elementor editor (new tab). The grids are separate
 * Elementor templates referenced by ID; this is the Loop-Grid-style shortcut to
 * jump in, edit, save and come back. Runs in the editor's top frame only (the
 * controls panel), never on the front end.
 */
( function () {
	"use strict";

	var CFG       = window.OpenVaultMMEditor || {};
	var EDIT_BASE = CFG.editBase || ( location.origin + "/wp-admin/post.php" );
	var LABEL     = CFG.label || "Editar plantilla";
	var CONTROL   = "elementor-control-item_panel_template";

	function buildUrl( id ) {
		var sep = EDIT_BASE.indexOf( "?" ) > -1 ? "&" : "?";
		return EDIT_BASE + sep + "post=" + encodeURIComponent( id ) + "&action=elementor";
	}

	function enhance( control ) {
		if ( control.__ommDone ) {
			return;
		}
		var select = control.querySelector( "select" );
		if ( ! select ) {
			return;
		}
		control.__ommDone = true;

		var wrap = document.createElement( "div" );
		wrap.className = "omm-edit-tpl";
		wrap.style.marginTop = "8px";

		var a = document.createElement( "a" );
		a.target = "_blank";
		a.rel = "noopener";
		a.style.display = "inline-flex";
		a.style.alignItems = "center";
		a.style.gap = "6px";
		a.style.padding = "6px 12px";
		a.style.border = "1px solid #2271b1";
		a.style.borderRadius = "3px";
		a.style.color = "#2271b1";
		a.style.textDecoration = "none";
		a.style.fontSize = "12px";
		a.style.fontWeight = "600";

		var icon = document.createElement( "span" );
		icon.setAttribute( "aria-hidden", "true" );
		icon.textContent = "✎"; // pencil
		var text = document.createElement( "span" );

		a.appendChild( icon );
		a.appendChild( text );
		wrap.appendChild( a );
		control.appendChild( wrap );

		function sync() {
			var id = select.value;
			if ( id ) {
				a.href = buildUrl( id );
				text.textContent = LABEL;
				wrap.style.display = "";
			} else {
				wrap.style.display = "none";
			}
		}

		sync();
		select.addEventListener( "change", sync );
		// SELECT2 may set the value asynchronously after first render; poll briefly.
		var ticks = 0;
		var iv = setInterval( function () {
			sync();
			if ( ++ticks > 12 ) {
				clearInterval( iv );
			}
		}, 200 );
	}

	function scan( root ) {
		var nodes = ( root || document ).querySelectorAll( "." + CONTROL );
		for ( var i = 0; i < nodes.length; i++ ) {
			enhance( nodes[ i ] );
		}
	}

	if ( window.MutationObserver ) {
		var obs = new MutationObserver( function ( muts ) {
			for ( var m = 0; m < muts.length; m++ ) {
				var added = muts[ m ].addedNodes;
				for ( var i = 0; i < added.length; i++ ) {
					var node = added[ i ];
					if ( node.nodeType !== 1 ) {
						continue;
					}
					if ( node.classList && node.classList.contains( CONTROL ) ) {
						enhance( node );
					} else if ( node.querySelectorAll ) {
						scan( node );
					}
				}
			}
		} );
		obs.observe( document.body, { childList: true, subtree: true } );
	}

	scan( document );
}() );
