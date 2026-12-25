=== Sepordeh Payment Gateway for WooCommerce ===
Contributors: sepordeh
Tags: woocommerce, payment gateway, sepordeh, iran, checkout
Requires at least: 4.5
Tested up to: 7.2
Stable tag: 2.1.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Accept online payments in your WooCommerce store through Sepordeh, an Iranian payment gateway.

== Description ==

This plugin adds the [Sepordeh](https://sepordeh.com) payment method to WooCommerce. WooCommerce and a Sepordeh merchant code are required.

Features:

* Classic checkout and Checkout Block support
* Sandbox (test) mode
* Direct redirect to the bank page (optional)
* Show, hide or replace the checkout logo
* Custom success and failure messages

Supported currencies are Iranian Toman and Rial (IRT, IRR, IRHT, IRHR).

== External services ==

This plugin connects to the Sepordeh API to create and verify payments. It is required for the gateway to work.

* Live mode: `https://api.sepordeh.com`
* Sandbox mode: `https://sandbox.sepordeh.com`

When a customer places an order with this gateway, the plugin sends the merchant code, order amount, order ID, the customer's name, phone number and email, the names and quantities of the purchased items, and a return URL (which contains the order ID and order key). The customer is then redirected to the payment page. When the customer returns, the plugin sends the merchant code and the transaction authority code to verify the payment.

This service is provided by Sepordeh: [Terms of use](https://sepordeh.com/blog/60/%D9%82%D9%88%D8%A7%D9%86%DB%8C%D9%86-%D9%81%D8%B9%D8%A7%D9%84%DB%8C%D8%AA-%DA%A9%D8%A7%D8%B1%D8%A8%D8%B1%D8%A7%D9%86/), [Privacy policy](https://sepordeh.com/blog/88/%D8%AD%D8%B1%DB%8C%D9%85-%D8%AE%D8%B5%D9%88%D8%B5%DB%8C/).

== Installation ==

1. Install and activate WooCommerce.
2. Upload and activate this plugin.
3. Go to WooCommerce > Settings > Payments and enable the Sepordeh gateway.
4. Enter your merchant code and save.

To test without real money, enable sandbox mode. Disable it before accepting real orders.

== Frequently Asked Questions ==

= Where do I get a merchant code? =

From your account at [sepordeh.com](https://sepordeh.com).

= Are orders marked as paid in sandbox mode? =

Yes. No real money is received, so do not leave sandbox mode enabled on a live store.

= Is this the official plugin? =

Yes. The source code is on [GitHub](https://github.com/sepordeh/sepordeh-woocommerce).

== Changelog ==

= 2.1.0 =
* Security: verify that each payment belongs to its order and amount.
* Security: protect the return URL with the order key.
* New: sandbox mode.
* New: hide the logo or choose a custom one.
* Fix: fatal error when the Sepordeh server is unreachable.
* Fix: phone number and decimal amount conversion.
* Fix: Checkout Block settings and logo.
* Improvement: use WooCommerce order APIs and translatable strings.

= 2.0.0 =
* Blocks compatibility
* Support for latest WooCommerce versions

= 1.4.0 =
* Optimized performance

= 1.2.0 =
* Upgraded to WP HTTP API
* Fixed some payment bugs

== Upgrade Notice ==

= 2.1.0 =
Security update. Payments started before updating cannot be verified automatically, so update at a quiet time and check pending orders.