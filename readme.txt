=== Lailson Catalog Mode by Link ===
Contributors: lailsonoliveira
Tags: woocommerce, catalog mode, b2b, whatsapp, quotation
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 1.2.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Catalog mode for WooCommerce activated by a URL parameter.

== Description ==
Lailson Catalog Mode by Link lets you share WooCommerce category (and shop) links in catalog mode via a URL parameter (e.g., ?catalog=1).

When catalog mode is active, the plugin can:
* Hide product prices
* Disable Add to Cart / purchases
* Block cart and checkout pages (with configurable redirect)
* Optionally block single product pages (with configurable redirect)
* Display a configurable WhatsApp quote button
* Work without requiring login

This is ideal for B2B catalogs, wholesalers, sales reps, and quote workflows.

== Installation ==
1. Upload the plugin folder to the `/wp-content/plugins/` directory, or install the ZIP via Plugins > Add New.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to Settings > Lailson Catalog to configure it.

== Frequently Asked Questions ==
= Does this require customer login? =
No. Catalog mode is activated only by the URL parameter.

= Can I change the URL parameter? =
Yes. You can change both key and value in the settings page.

= Can I redirect single product pages to a custom URL? =
Yes. Enable "Block single product pages" and set the redirect URL.

== Changelog ==
= 1.2.1 =
* Updated compatibility information for WordPress 7.1 and WooCommerce 11.3.
* Declared compatibility with WooCommerce HPOS and cart/checkout blocks.
* Corrected the plugin URI and the WordPress.org contributor username.
* Renamed the plugin to Lailson Catalog Mode by Link to avoid name collisions in the directory.

= 1.2.0 =
* Added admin option to block single product pages and configure redirect URL.
* Improved settings and sanitization.

== Upgrade Notice ==
= 1.2.1 =
Compatibility update for WordPress 7.1 and WooCommerce 11.3. No action required.

= 1.2.0 =
Adds configurable single product blocking and redirect.
