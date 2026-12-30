![OpenVault Mega Menu for Elementor](.github/assets/banner.png)

# OpenVault Mega Menu for Elementor

[![WordPress.org](https://img.shields.io/wordpress/plugin/v/openvault-mega-menu-for-elementor?label=wordpress.org)](https://wordpress.org/plugins/openvault-mega-menu-for-elementor/) [![Active installs](https://img.shields.io/wordpress/plugin/installs/openvault-mega-menu-for-elementor)](https://wordpress.org/plugins/openvault-mega-menu-for-elementor/) ![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759b) ![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4) ![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

A fast, SEO-first mega menu for Elementor: a bar, a sidebar of second-level links and image grids built from your own Elementor templates.

**[Install from wordpress.org](https://wordpress.org/plugins/openvault-mega-menu-for-elementor/)** · [Plugin page and docs](https://openvault.pro/plugins/openvault-mega-menu?utm_source=github&utm_medium=readme&utm_campaign=openvault-mega-menu-for-elementor) · [All OpenVault plugins](https://openvault.pro/plugins?utm_source=github&utm_medium=readme&utm_campaign=openvault-mega-menu-for-elementor) · [Reviews](https://wordpress.org/support/plugin/openvault-mega-menu-for-elementor/reviews/) · [Support forum](https://wordpress.org/support/plugin/openvault-mega-menu-for-elementor/)

## Description

Big shops and catalogues need more than a dropdown. OpenVault Mega Menu turns an Elementor header into the kind of menu large stores use: a top bar, a panel with a sidebar of subcategories, and an image grid for each subcategory that changes as you move down the list.

Each grid is an ordinary saved Elementor template, so you design it with the widgets you already know and edit it on its own, without opening the header.

**Built for search engines and for speed**

* Every link of every level is in the page HTML, as a real `<a href>`: crawlers follow the whole menu, not just the top bar.
* Panels open with CSS alone; the small script (no jQuery) only adds the grid switching, keyboard handling and the mobile drawer.
* The CSS and JavaScript load only on pages that show the menu.
* Live preview of the mobile drawer (and its level 2) inside the Elementor editor.

**Accessible**

* Keyboard navigation, `aria-expanded` and `aria-controls` on every toggle, Escape to close.
* A "skip the menu" link and a focus-trapped modal drawer on mobile.
* Respects reduced motion.

**What you get**

* Level 1 bar, Level 2 sidebar with headings and dividers, Level 3 grids from saved templates.
* Build the items in the widget, or use an existing WordPress menu: top-level items become the bar, their children the sidebar, and each child picks its grid in Appearance > Menus.
* Staggered entrance animation for the grid cards, with its speed, delay and step limit.
* Full-width panels, sidebar width and colours, typography, hover states.
* Mobile drawer from the left, right or centre, slide or fade, with your own hamburger and close icons.
* Works with Elementor's free version. Inside an Elementor Pro header (Theme Builder) it becomes your site header.

### OpenVault Mega Menu Pro

[OpenVault Mega Menu Pro](https://openvault.pro/plugins/openvault-mega-menu?utm_source=github&utm_medium=readme&utm_campaign=mega-menu-free) is a separate plugin for larger stores. It includes everything above, plus:

* **WooCommerce category grids**: pick a product category and the panel shows its subcategories with their thumbnails. No template to build or keep in sync.
* **Grids on demand**: the page carries only the links of each grid and downloads the full grid when its panel opens. Much lighter pages on menus with dozens of grids.
* **Deferred panel images** for a better LCP.
* **Drilldown and accordion + grid mobile menus**, with "Back" and "View all" links, like the big shops' apps.
* **Drawer extras**: a logo at the top, a template at the bottom (contact, language switcher), drawer below a sticky header, hamburger that turns into an X.
* **Badges** such as "New" or "Sale" on any item, each with its own colours.
* **Click analytics**: every menu click goes to Google Tag Manager and GA4, with its level, text and URL.
* **WPML and Polylang**: grids, categories and menus follow the page language.
* Highlighted last item (a call-to-action button), per-device panel colours and a panel HTML cache.
* Email support from the people who wrote it.

[See OpenVault Mega Menu Pro, with live examples](https://openvault.pro/plugins/openvault-mega-menu?utm_source=github&utm_medium=readme&utm_campaign=mega-menu-free)

OpenVault Mega Menu is an independent plugin. It is not affiliated with, endorsed by or sponsored by Elementor. Elementor is a trademark of Elementor Ltd.

## Screenshots

![Desktop: a panel with the sidebar of subcategories and the image grid of the hovered one.](.github/assets/screenshot-1.png)
*Desktop: a panel with the sidebar of subcategories and the image grid of the hovered one.*

![A catalogue panel with a large image grid.](.github/assets/screenshot-2.png)
*A catalogue panel with a large image grid.*

![A full-width panel.](.github/assets/screenshot-3.png)
*A full-width panel.*

![The mobile drawer.](.github/assets/screenshot-4.png)
*The mobile drawer.*

## Installation

1. Install the plugin from the Plugins screen, or upload its folder to `/wp-content/plugins/`, and activate it. Elementor must be active.
2. Build each grid as its own saved template: Templates > Saved Templates > Add New (section or container). Publish it.
3. Edit your header (or any page) with Elementor and add the **OpenVault Mega Menu Bar** widget.
4. Add Level 1 items for the bar and, under each, the Level 2 items for its sidebar. For each Level 2 item, pick the grid template.

To use a WordPress menu instead, set **Menu source** to **A WordPress menu**, choose the menu, and pick each child item's grid in Appearance > Menus ("Mega menu grid").

## FAQ

### Does it need Elementor Pro?

No. The widget works with Elementor's free version on any page. To make it the site header you need a header built with Elementor, which Elementor Pro's Theme Builder (or another header builder for Elementor) provides.

### Can I use my existing WordPress menu?

Yes. Choose "A WordPress menu" as the source. Top-level items make the bar and their children the sidebar. Deeper levels are ignored. Block themes hide Appearance > Menus; with them, build the items in the widget instead, or use a classic theme such as Hello Elementor.

### Is the menu visible to search engines?

Yes. All links of all levels are rendered on the server in plain HTML, not injected by JavaScript.

### How do the grid cards animate?

The widget detects the cards of each grid and staggers them in. To control which elements animate, add the CSS class `omm-card` to them.

### What is the difference with the Pro version?

Pro adds WooCommerce category grids, grids loaded on demand, deferred images, drilldown mobile menus, drawer logo and footer, badges, click analytics and WPML/Polylang support. It is sold at [openvault.pro](https://openvault.pro/plugins/openvault-mega-menu?utm_source=github&utm_medium=readme&utm_campaign=mega-menu-free). When Pro is active, this plugin switches itself off: your menus keep working with no changes.

## More from OpenVault

- **[OpenVault Pro](https://openvault.pro/pricing?utm_source=github&utm_medium=readme&utm_campaign=openvault-mega-menu-for-elementor)**: every plugin in the catalogue, updated from your WordPress dashboard.
- **[AI Alt Text & Image Renamer](https://openvault.pro/plugins/openvault-ai-image-renamer?utm_source=github&utm_medium=readme&utm_campaign=openvault-mega-menu-for-elementor)**: alt text and SEO filenames for your media library, written by a vision model (OpenAI, Anthropic or Gemini). Free + Pro.
- **[AI Translator for WPML](https://openvault.pro/plugins/openvault-ai-translator-for-wpml?utm_source=github&utm_medium=readme&utm_campaign=openvault-mega-menu-for-elementor)**: translate your WordPress site with AI through WPML, with translation memory and cost per language.

Also on wordpress.org: [Cloudflare Turnstile for Elementor Forms](https://wordpress.org/plugins/openvault-human-check-for-elementor-forms/), [reCAPTCHA for Elementor Forms](https://wordpress.org/plugins/openvault-spam-shield-with-recaptcha-for-elementor/), [Icon Button for Elementor](https://wordpress.org/plugins/openvault-icon-button-for-elementor/), [Mobile Carousel for Elementor](https://wordpress.org/plugins/openvault-mobile-carousel-for-elementor/), [Read More](https://wordpress.org/plugins/openvault-read-more/), [Security Guard](https://wordpress.org/plugins/openvault-security-guard/).

All our wordpress.org plugins: [profiles.wordpress.org/openvault](https://profiles.wordpress.org/openvault/).

The changelog is in [readme.txt](readme.txt). Issues and pull requests are welcome.

Made by [OpenVault](https://openvault.pro?utm_source=github&utm_medium=readme&utm_campaign=openvault-mega-menu-for-elementor). Not affiliated with WordPress, Elementor or WPML; their names are trademarks of their owners.
