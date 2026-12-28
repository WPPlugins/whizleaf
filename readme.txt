=== Whizleaf – Promotional Leaflets ===
Contributors: whizartmedia
Tags: flyer, leaflet, brochure, catalog, promotion
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn your WooCommerce products into a printable promotional leaflet, a share page and social images in minutes.

== Description ==

Whizleaf makes the weekly offers leaflet for you. Pick products in WooCommerce, click once, and they arrive in Whizleaf with names, prices, sale prices, photos and links. Whizleaf lays them out on a professional leaflet that you can:

* print or send to a print shop as a PDF,
* share as a link that opens on every phone,
* post as ready-made images on Facebook and Instagram.

Sale prices show the crossed-out regular price and the discount. Prices follow your shop's setting for showing tax.

**Why a plugin?** Whizleaf can also read shops by their address, but security plugins and firewalls often turn such visits away. With this plugin your shop sends the products itself, so there is nothing to allow in your firewall.

**How it works**

1. Install the plugin and open WooCommerce → Whizleaf leaflets.
2. Click "Connect to Whizleaf" and sign in or sign up (free).
3. In Products → All Products, tick products and choose "Make a Whizleaf leaflet" from the Bulk actions menu. Or send all products from the plugin's page.
4. Whizleaf opens with your products. Tick what goes in and make the leaflet.

The first leaflet is free. After that you pay per published leaflet, with no subscription. See the prices at https://www.whizleaf.com/.

== External services ==

This plugin connects your shop to Whizleaf (https://www.whizleaf.com), a service run by Whiz Art Media Ltd, to make leaflets from your products.

* When you click "Connect to Whizleaf", your browser opens Whizleaf with your site's address and this page's address, so Whizleaf can send you back after you approve the link. Your server then sends Whizleaf a one-time code and receives a key that is stored in your WordPress database.
* When you send products (bulk action or "Send all products"), your server sends Whizleaf, for each chosen product: name, price, regular price, main photo address, product page address, SKU, barcode (GTIN/EAN), brand, first category and short description, plus your shop's currency. Nothing is sent automatically or in the background.
* When you click "Disconnect", your server tells Whizleaf to end the link.

No customer or order data is ever sent. Whizleaf's terms: https://www.whizleaf.com/en/terms. Privacy policy: https://www.whizleaf.com/en/privacy.

== Frequently Asked Questions ==

= Do I need a Whizleaf account? =

Yes. You create one for free when you connect. The first leaflet is free.

= Can Whizleaf change my shop? =

No. The plugin only sends the products you choose. Whizleaf cannot read or change anything else in your shop.

= Which prices are sent? =

The price shoppers see today and, for products on sale, the regular price. Variable products send their lowest price. Prices include tax when your shop shows prices with tax.

= Where do the photos come from? =

Whizleaf downloads each product's main photo from your site. If your firewall also blocks images, add your own photos in Whizleaf or allow Whizleaf's image requests: https://www.whizleaf.com/bot

== Screenshots ==

1. The plugin's page: connect once, then send products.
2. "Make a Whizleaf leaflet" in the Bulk actions menu.
3. A finished leaflet in Whizleaf.

== Changelog ==

= 1.0.0 =
* First version: connect, send chosen products or the whole shop, disconnect.
