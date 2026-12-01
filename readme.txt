=== VLideas Download Ticket ===
Contributors: vlideas
Tags: woocommerce, downloads, support
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Inspect order download permissions and outdated file associations locally, without changing orders.

== Description ==
A local, read-only order download-permission summary for WooCommerce store administrators. It reports order status, whether downloads are permitted, and whether each permission references a download currently listed on its product. It does not test the customer's signed link, file contents, server transport, or browser.

No telemetry, network requests, order changes, or permission regeneration. The report omits customer identity, download identifiers, URLs, and file paths. Use the redacted facts to guide further investigation; they do not establish the cause of a failed download.

== Installation ==
1. Install and activate WooCommerce.
2. Upload this plugin directory and activate it.
3. Open Tools > Download Ticket and enter an order ID.

== Privacy ==
The plugin itself sends no network requests or telemetry. Reports stay in the administration area. Never paste signed customer links or personal data into public support forums.

== Tested environment ==
WordPress Playground 7.1.5 / WooCommerce 11.3.1 / PHP 8.3.36 on SQLite with synthetic orders. Nine cases passed with legacy order storage; nine cases passed with HPOS. This does not guarantee every host, transport method or file type.

== Optional feedback ==
The plugin is free. We are exploring batch checks and history at a possible future EUR 9/month per site; no paid product or subscription is available. You may voluntarily contact vlab.incubator@gmail.com. Clicking the mailto link opens your email app; the plugin does not send anything. Do not send customer identity or signed links. Sending feedback does not enroll you in a mailing list.

== Screenshots ==
1. Local read-only report for a synthetic order, including an outdated file association, exhausted limit and expired permission.
2. Order-not-found state with no customer data.

== Changelog ==
= 0.1.0 =
Initial local read-only download-permission report.
