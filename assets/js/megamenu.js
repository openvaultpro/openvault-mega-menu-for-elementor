/* OpenVault Mega Menu — front-end behaviour (deferred, vanilla, ~no deps).
 * The reveal itself works with CSS alone (:hover / :focus-within); this script
 * only adds: ARIA sync, L2 grid swap, deferred image loading, Escape/focus
 * handling, and the mobile modal drawer with focus trap.
 */
(function () {
	"use strict";

	var roots = document.querySelectorAll("[data-omm]");
	if (!roots.length) {
		return;
	}

	var mqMobile = window.matchMedia("(max-width: 1024px)");
	var supportsSiblingIndex =
		!!(window.CSS && CSS.supports && CSS.supports("animation-delay", "calc(sibling-index() * 1ms)"));

	// Full-width panels: break out of whatever (possibly off-centre) container
	// the menu sits in. Instead of assuming the menu is centred in the viewport,
	// measure each root's left offset and the visible viewport width, so the
	// panel can anchor at viewport x=0 and span the full visible width. Updated
	// on resize, load, and right before a panel opens (catches layout drift).
	function updateBleed(root) {
		if (root.getAttribute("data-fullwidth") !== "1") {
			return;
		}
		var vw = document.documentElement.clientWidth;
		var left = root.getBoundingClientRect().left;
		root.style.setProperty("--omm-bleed-left", left + "px");
		root.style.setProperty("--omm-bleed-w", vw + "px");
		// Default content width = the Elementor boxed container the menu lives in
		// (nearest container narrower than the viewport). Exposed as a fallback;
		// the panel_content_width control, when set, still overrides it.
		var bw = boxedWidth(root, vw);
		if (bw) {
			root.style.setProperty("--omm-content-auto", Math.round(bw) + "px");
		}
	}

	function boxedWidth(root, vw) {
		var el = root.parentElement;
		while (el && el !== document.body) {
			if (el.matches && el.matches(".e-con-inner, .elementor-container")) {
				var w = el.getBoundingClientRect().width;
				if (w > 0 && w < vw - 1) {
					return w;
				}
			}
			el = el.parentElement;
		}
		return 0;
	}
	function updateAllBleed() {
		// Query live: Elementor's sticky header clones the widget on scroll, so
		// new [data-omm] roots can appear after load.
		document.querySelectorAll("[data-omm]").forEach(updateBleed);
	}
	updateAllBleed();
	window.addEventListener("resize", updateAllBleed);
	window.addEventListener("load", updateAllBleed);

	// A fixed-position drawer only behaves as a true overlay if no ancestor
	// interferes in two distinct ways:
	//
	//  1. CONTAINING BLOCK — an ancestor with transform, translate/scale/rotate,
	//     perspective, filter, backdrop-filter (e.g. a blur), will-change,
	//     contain, or content-visibility re-anchors `position:fixed` to that
	//     ancestor's box, so the drawer collapses to the header's height and
	//     gets clipped.
	//  2. STACKING CONTEXT — an ancestor that creates its own stacking context
	//     (a positioned element with a z-index, opacity < 1, isolation:isolate,
	//     or a blend mode) TRAPS the drawer's z-index inside it. A sibling
	//     subtree with a higher z-index (a sticky topbar, say) then paints over
	//     the whole drawer no matter how large the drawer's own z-index is.
	//     Elementor containers routinely carry position:relative + z-index, so
	//     the header bar wins over the menu.
	//
	// We can't escape either by portaling to <body> without losing the widget's
	// Elementor-scoped styles ({{WRAPPER}} selectors). Instead, while the drawer
	// is open we temporarily suspend BOTH classes of property up the ancestor
	// chain (the header is hidden behind the modal overlay anyway) and restore
	// them on close. The nav stays in place, keeping all its styling intact.
	var CB_PROPS = ["transform", "translate", "scale", "rotate", "perspective", "filter", "backdropFilter", "webkitBackdropFilter"];

	function suspendContainingBlocks(start) {
		var saved = [];
		var el = start;
		while (el && el !== document.body && el !== document.documentElement) {
			var cs = window.getComputedStyle(el);
			for (var p = 0; p < CB_PROPS.length; p++) {
				var prop = CB_PROPS[p];
				var val = cs[prop];
				if (val && val !== "none") {
					saved.push({ el: el, prop: prop, prev: el.style[prop] });
					el.style[prop] = "none";
				}
			}
			if (cs.willChange && /transform|filter|perspective|backdrop|opacity/.test(cs.willChange)) {
				saved.push({ el: el, prop: "willChange", prev: el.style.willChange });
				el.style.willChange = "auto";
			}
			if (cs.contain && /paint|layout|strict|content/.test(cs.contain)) {
				saved.push({ el: el, prop: "contain", prev: el.style.contain });
				el.style.contain = "none";
			}
			if (cs.contentVisibility && cs.contentVisibility !== "visible") {
				saved.push({ el: el, prop: "contentVisibility", prev: el.style.contentVisibility });
				el.style.contentVisibility = "visible";
			}
			// Stacking-context creators.
			if (cs.position === "fixed" || cs.position === "sticky") {
				// fixed/sticky ALWAYS form a stacking context — it can't be
				// dissolved by zeroing z-index (the position alone creates it, e.g.
				// an Elementor sticky header). The drawer lives inside it, so raise
				// the WHOLE context above the page instead, taking the drawer with
				// it. Without this the page content (later in the DOM) paints over
				// the drawer and it looks transparent.
				saved.push({ el: el, prop: "zIndex", prev: el.style.zIndex });
				el.style.zIndex = "2147483000";
			} else if (cs.position !== "static" && cs.zIndex !== "auto") {
				// Dissolvable context (positioned + z-index): remove it so the
				// drawer's own z-index floats up to the root context and beats
				// sibling subtrees (e.g. a sticky topbar with a higher z-index).
				saved.push({ el: el, prop: "zIndex", prev: el.style.zIndex });
				el.style.zIndex = "auto";
			}
			if (cs.isolation === "isolate") {
				saved.push({ el: el, prop: "isolation", prev: el.style.isolation });
				el.style.isolation = "auto";
			}
			if (parseFloat(cs.opacity) < 1) {
				saved.push({ el: el, prop: "opacity", prev: el.style.opacity });
				el.style.opacity = "1";
			}
			if (cs.mixBlendMode && cs.mixBlendMode !== "normal") {
				saved.push({ el: el, prop: "mixBlendMode", prev: el.style.mixBlendMode });
				el.style.mixBlendMode = "normal";
			}
			el = el.parentElement;
		}
		return saved;
	}

	function restoreContainingBlocks(saved) {
		if (!saved) {
			return;
		}
		for (var i = 0; i < saved.length; i++) {
			saved[i].el.style[saved[i].prop] = saved[i].prev || "";
		}
	}

	function escId(id) {
		return window.CSS && CSS.escape ? CSS.escape(id) : id;
	}

	// Element children, ignoring injected <style>/<script> (Elementor inlines a
	// <style> block inside each rendered template).
	function elementChildren(el) {
		var out = [];
		var c = el.children;
		for (var k = 0; k < c.length; k++) {
			var tag = c[k].tagName;
			if (tag !== "STYLE" && tag !== "SCRIPT") {
				out.push(c[k]);
			}
		}
		return out;
	}


	// Boot every root once. Elementor's sticky header CLONES the whole widget on
	// scroll, producing a second [data-omm] subtree (its own burger/nav/grids)
	// that wasn't present at load — so we also watch the DOM and boot clones as
	// they appear. Without this, tapping the burger in the sticky (cloned) header
	// does nothing and the menu seems broken.
	function boot(root) {
		if (root.__ommBooted) {
			return;
		}
		root.__ommBooted = true;
		initRoot(root);
		updateBleed(root);
	}

	document.querySelectorAll("[data-omm]").forEach(boot);

	if (window.MutationObserver) {
		var ommObserver = new MutationObserver(function (mutations) {
			for (var m = 0; m < mutations.length; m++) {
				var added = mutations[m].addedNodes;
				for (var a = 0; a < added.length; a++) {
					var node = added[a];
					if (node.nodeType !== 1) {
						continue;
					}
					if (node.matches && node.matches("[data-omm]")) {
						boot(node);
					}
					if (node.querySelectorAll) {
						node.querySelectorAll("[data-omm]").forEach(boot);
					}
				}
			}
		});
		ommObserver.observe(document.body, { childList: true, subtree: true });
	}

	function initRoot(root) {
		var burger = root.querySelector(".omm-burger");
		var nav = root.querySelector(".omm-nav");
		var closeBtn = root.querySelector(".omm-close");
		var lastFocused = null;
		var trapHandler = null;
		var outsideHandler = null;
		var cbSuspended = null;
		var prevHtmlOverflow = "";
		var prevBodyOverflow = "";

		// Auto-tag cards so the per-item stagger works without the editor having
		// to add the `.omm-card` class by hand. For each grid with no tagged
		// card, descend through single-child wrappers (Elementor nests the
		// content several layers deep) until the first element that branches —
		// its children are the cards. A manually tagged grid is left untouched.
		function tagCards(grid) {
			if (grid.querySelector(".omm-card")) {
				return;
			}
			var cur = grid;
			var guard = 0;
			while (cur && guard++ < 10) {
				var kids = elementChildren(cur);
				if (kids.length === 1) {
					cur = kids[0];
					continue;
				}
				break;
			}
			var cards = cur ? elementChildren(cur) : [];
			if (cards.length > 1) {
				cards.forEach(function (c) {
					c.classList.add("omm-card");
				});
			}
			// sibling-index() fallback: set --omm-i on each tagged card.
			if (!supportsSiblingIndex) {
				grid.querySelectorAll(":scope .omm-card").forEach(function (card, idx) {
					card.style.setProperty("--omm-i", idx);
				});
			}
		}

		root.querySelectorAll(".omm-grid:not([data-omm-tpl])").forEach(tagCards);

		// ----- L1 items with panels -----
		root.querySelectorAll(".omm-l1-item.omm-has-panel").forEach(function (li) {
			var toggle = li.querySelector(".omm-toggle");
			var panel = li.querySelector(".omm-panel");
			if (!toggle || !panel) {
				return;
			}


			// Desktop hover/focus -> sync ARIA + lazy-load active grid.
			li.addEventListener("mouseenter", function () {
				if (!mqMobile.matches) {
					openPanel(li, toggle);
				}
			});
			li.addEventListener("mouseleave", function () {
				if (!mqMobile.matches) {
					closePanel(li, toggle);
				}
			});
			li.addEventListener("focusin", function () {
				if (!mqMobile.matches) {
					openPanel(li, toggle);
				}
			});
			li.addEventListener("focusout", function (e) {
				if (!mqMobile.matches && !li.contains(e.relatedTarget)) {
					closePanel(li, toggle);
				}
			});

			// Click toggles (touch / mobile accordion / keyboard).
			toggle.addEventListener("click", function (e) {
				e.preventDefault();
				if (toggle.getAttribute("aria-expanded") === "true") {
					closePanel(li, toggle);
				} else {
					openPanel(li, toggle);
				}
			});


			// L2 triggers swap the active grid (desktop) or drill into it (mobile).
			li.querySelectorAll(".omm-l2-link").forEach(function (trigger) {
				var gid = trigger.getAttribute("data-omm-grid");
				if (!gid) {
					return;
				}
				var activate = function () {
					activateGrid(li, gid);
				};
				trigger.addEventListener("mouseenter", activate);
				trigger.addEventListener("focus", activate);
				trigger.addEventListener("click", function (e) {
					if (trigger.tagName === "BUTTON") {
						e.preventDefault();
						activate();
					}
				});
			});
		});


		// ----- Mobile burger -----
		if (burger && nav) {
			burger.addEventListener("click", function () {
				if (root.classList.contains("is-open")) {
					closeDrawer();
				} else {
					openDrawer();
				}
			});
		}

		// ----- Close (X) -----
		if (closeBtn) {
			closeBtn.addEventListener("click", function () {
				closeDrawer();
				if (burger) {
					burger.focus();
				}
			});
		}

		// ----- Escape -----
		root.addEventListener("keydown", function (e) {
			if (e.key !== "Escape") {
				return;
			}
			if (root.classList.contains("is-open")) {
				closeDrawer();
				if (burger) {
					burger.focus();
				}
				return;
			}
			var openLi = root.querySelector(".omm-l1-item.is-open");
			if (openLi) {
				var t = openLi.querySelector(".omm-toggle");
				closePanel(openLi, t);
				if (t) {
					t.focus();
				}
			}
		});

		// ---------- helpers ----------

		function openPanel(li, toggle) {
			updateBleed(root);
			li.classList.add("is-open");
			toggle.setAttribute("aria-expanded", "true");
			var active = li.querySelector(".omm-grid.is-active");
			if (active) {
				swapImages(active);
			}
		}


		function closePanel(li, toggle) {
			var pnl = li.querySelector(".omm-panel");
			if (pnl) {
				pnl.classList.remove("omm-ad-grid");
			}
			li.classList.remove("is-open");
			if (toggle) {
				toggle.setAttribute("aria-expanded", "false");
			}
		}

		function activateGrid(li, gid) {
			li.querySelectorAll(".omm-grid").forEach(function (g) {
				g.classList.toggle("is-active", g.id === gid);
			});
			li.querySelectorAll(".omm-l2-item").forEach(function (it) {
				var link = it.querySelector(".omm-l2-link");
				it.classList.toggle(
					"is-current",
					!!link && link.getAttribute("data-omm-grid") === gid
				);
			});
			// Scope to this root (sticky clone duplicates grid IDs).
			var grid = root.querySelector("#" + escId(gid));
			if (grid) {
				swapImages(grid);
			}
		}

		// srcset first: setting src first would also download the fallback size.
		function swapImages(scope) {
			scope.querySelectorAll("img[data-src], img[data-srcset]").forEach(function (img) {
				if (img.dataset.srcset) {
					img.srcset = img.dataset.srcset;
					img.removeAttribute("data-srcset");
				}
				if (img.dataset.src) {
					img.src = img.dataset.src;
					img.removeAttribute("data-src");
				}
			});
		}


		function openDrawer() {
			lastFocused = document.activeElement;
			// Free the fixed drawer from any ancestor containing block (transform/
			// filter/backdrop-filter/etc.) so it covers the full viewport, not just
			// the header box. Restored in closeDrawer.
			if (nav) {
				cbSuspended = suspendContainingBlocks(nav.parentElement);
			}
			// Lock background scroll so the page behind doesn't move; only the
			// drawer scrolls internally (overscroll-behavior keeps it contained).
			prevHtmlOverflow = document.documentElement.style.overflow;
			prevBodyOverflow = document.body.style.overflow;
			document.documentElement.style.overflow = "hidden";
			document.body.style.overflow = "hidden";
			root.classList.add("is-open");
			if (burger) {
				burger.setAttribute("aria-expanded", "true");
			}
			if (root.getAttribute("data-drawer") === "modal" && nav) {
				nav.setAttribute("role", "dialog");
				nav.setAttribute("aria-modal", "true");
				trapHandler = makeTrap(nav);
				root.addEventListener("keydown", trapHandler);
			}
			outsideHandler = function (e) {
				if (nav && !nav.contains(e.target) && e.target !== burger && !burger.contains(e.target)) {
					closeDrawer();
				}
			};
			// Defer so the opening click itself doesn't immediately close it.
			window.setTimeout(function () {
				document.addEventListener("click", outsideHandler);
			}, 0);

			var focusable = nav ? nav.querySelector("a[href],button:not([disabled])") : null;
			if (focusable) {
				focusable.focus();
			}
		}

		function closeDrawer() {
			root.classList.remove("is-open");
			if (burger) {
				burger.setAttribute("aria-expanded", "false");
			}
			if (nav) {
				nav.removeAttribute("aria-modal");
				nav.removeAttribute("role");
			}
			if (trapHandler) {
				root.removeEventListener("keydown", trapHandler);
				trapHandler = null;
			}
			if (outsideHandler) {
				document.removeEventListener("click", outsideHandler);
				outsideHandler = null;
			}
			restoreContainingBlocks(cbSuspended);
			cbSuspended = null;
			document.documentElement.style.overflow = prevHtmlOverflow;
			document.body.style.overflow = prevBodyOverflow;
			if (lastFocused && typeof lastFocused.focus === "function") {
				lastFocused.focus();
			}
		}


		function makeTrap(container) {
			return function (e) {
				if (e.key !== "Tab") {
					return;
				}
				var f = container.querySelectorAll(
					'a[href],button:not([disabled]),input:not([disabled]),select,textarea,[tabindex]:not([tabindex="-1"])'
				);
				if (!f.length) {
					return;
				}
				var first = f[0];
				var last = f[f.length - 1];
				if (e.shiftKey && document.activeElement === first) {
					e.preventDefault();
					last.focus();
				} else if (!e.shiftKey && document.activeElement === last) {
					e.preventDefault();
					first.focus();
				}
			};
		}
	}
})();
