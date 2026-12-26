=== Vortiqo Chat Order ===
Contributors: sibsyed
Tags: whatsapp, catalog, order, product catalog, whatsapp order
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A product catalog with an order basket. Customers pick products and options, and the full order is sent to your WhatsApp. No WooCommerce needed.

== Description ==

**Vortiqo Chat Order** turns any WordPress site into a simple shop that takes orders on WhatsApp. It is made for small businesses that sell through chat: clothing and shawl shops, bakeries, restaurants, florists, electronics, home businesses and more.

Customers browse your catalog, choose size or color, add several products to a basket, fill in their name and address, and press one button. WhatsApp opens with a neat, complete order message ready to send to you. No WooCommerce, no payment gateway, no complicated setup.

= Main features =

* **Product catalog** with images, gallery, price, sale price, SKU, badges, stock status and categories.
* **Product options** such as Size, Color or Fabric, each value can change the price (e.g. "Large | +200").
* **Order basket** in a slide-out panel with quantity controls. The basket is saved in the browser, so it works with page caching.
* **Customer details form** with name, phone, email, address, city and note. Choose which fields to show and which are required.
* **Delivery charges**: a flat charge, free delivery over an amount, or different charges per city/area.
* **Minimum order amount.**
* **Several WhatsApp numbers**: always use one, rotate between agents, or let the customer choose a branch.
* **Direct "Order on WhatsApp" button** for single products.
* **Order log** in WordPress with statuses (New, Confirmed, Shipped, Completed, Cancelled), bulk status changes, CSV export and optional email copies.
* **Message templates** with placeholders. Write the order message your way, with WhatsApp *bold* text.
* **Product pages** with gallery, options, quantity and related products.
* **Search, category filter, sorting and pagination**, all working without page reloads breaking caching.

= Works with your theme =

* **Design settings**: colors, corner roundness, card style, button style, spacing, text size, image shape, columns for desktop, tablet and mobile.
* **"Blend with theme" mode** uses your theme's own fonts and button styles.
* **CSS variables** for every color and size, ready to override from your theme.
* **Template overrides**: copy any file from `/templates` to `yourtheme/vortiqo-chat-order/` to change the HTML safely.
* All elements use `.cobw-` classes so they do not clash with your theme.
* RTL ready (Urdu, Arabic, Persian, Hebrew) and translation ready.
* Accessible: keyboard friendly dialogs, focus handling, labels and screen reader text.

= Use it anywhere =

* **Gutenberg blocks**: Product Catalog, Single Product, Basket & Checkout, Basket Button, Product Categories.
* **Elementor widgets** (works with free Elementor) with style controls for colors, fonts, corners and spacing.
* **Shortcodes** for any other page builder or theme.

= Shortcodes =

* `[cobw_catalog]` – full catalog. Options: category, ids, exclude, featured, on_sale, columns, columns_tablet, columns_mobile, per_page, limit, orderby, search, filter, sort, pagination, class.
* `[cobw_product id="12"]` – one product with gallery and buttons.
* `[cobw_add_button id="12"]` – only the Add to basket button.
* `[cobw_order_button id="12" text="Buy now"]` – only the direct WhatsApp order button.
* `[cobw_basket]` – basket and checkout inside a page.
* `[cobw_basket_button]` – basket icon with item count for headers and menus.
* `[cobw_categories columns="4"]` – category grid.

= For developers =

Filters: `cobw_product_data`, `cobw_catalog_query_args`, `cobw_whatsapp_message`, `cobw_message_vars`, `cobw_price_html`, `cobw_format_price`, `cobw_js_config`, `cobw_settings_fields`, `cobw_order_statuses`, `cobw_load_assets`, `cobw_locate_template`.
Actions: `cobw_order_created`, `cobw_before_catalog`, `cobw_after_catalog`, `cobw_single_after_buttons`.
JavaScript events on `document`: `cobw:added`, `cobw:direct_order`, `cobw:order_sent`, `cobw:opened` (useful for analytics). Public API: `window.COBW.open()`, `COBW.items()`, `COBW.clear()`.

= Privacy =

This plugin does not send any data to the plugin author or any third party. Orders are created as a WhatsApp message on the customer's own device; the customer decides to send it. If "Save orders in WordPress" is on, the order details the customer entered are stored in your own WordPress database. The basket and the customer's details (to prefill the form next time) are kept in the visitor's browser (localStorage). No cookies are set.

= About the author =

Vortiqo Chat Order is developed by Sibtain Shah at [Sync Vortex Technologies](https://syncvortex.com/).

WhatsApp is a trademark of WhatsApp LLC. This plugin is not affiliated with or endorsed by WhatsApp LLC or Meta Platforms, Inc.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install it from Plugins > Add New.
2. Activate the plugin.
3. Go to **Vortiqo Chat Order > Settings** and add your WhatsApp number with country code (for example 923001234567).
4. Add products under **Vortiqo Chat Order > Add Product**.
5. Create a page and add the **Product Catalog** block, the Elementor **Vortiqo Chat Order Catalog** widget, or the `[cobw_catalog]` shortcode.
6. Optional: choose that page as "Main catalog page" in Settings > Catalog.

== Frequently Asked Questions ==

= Do I need WooCommerce? =

No. The plugin has its own lightweight product system.

= Does the customer pay online? =

No. The order is sent to you on WhatsApp and you agree on payment and delivery in the chat (cash on delivery, bank transfer, etc.).

= Will it work with my theme? =

It is built to work with any theme, classic or block theme. If something looks different from your theme, try "Blend with theme" in Settings > Design, adjust colors there, or use WordPress Additional CSS.

= The floating basket button covers my chat widget. =

Change its side and distance in Settings > Basket & Checkout, or hide it and place the Basket Button block or `[cobw_basket_button]` in your header.

= Can products have no price? =

Yes. Leave the price empty and "Price on request" is shown. Such products can still be ordered.

= Does it work with caching plugins? =

Yes. The basket is stored in the browser and orders are sent through the WordPress REST API, so cached pages work.

= Why does WhatsApp Web open on my computer? =

On computers the plugin opens WhatsApp Web by default and on phones the WhatsApp app. You can change this in Settings > WhatsApp & Currency.

= How do I change the product page design? =

Use the Design settings, or copy `templates/single-product.php` into `yourtheme/vortiqo-chat-order/` and edit it.

== Screenshots ==

1. Product catalog with search, category filter and sorting.
2. Basket panel with quantities and free delivery progress.
3. Checkout form with delivery areas.
4. The order message in WhatsApp.
5. Product page with gallery and options.
6. Settings – Design tab.
7. Orders list with statuses and CSV export.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
