=== Destaca Imagen Pago a Plazos para Redsys ===
Contributors: destacaimagen
Donate link: https://shop.destacaimagen.com/producto/plugin-redsys-woocommerce/
Tags: redsys, woocommerce, installments, split payments, virtual pos
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Installment payments with your own Redsys virtual POS in WooCommerce, with no extra fees on top of your Redsys rate. Terms in days or months.

== Description ==

**Destaca Imagen Pago a Plazos para Redsys** lets you split the payment for a WooCommerce product into several charges, using your own Redsys Virtual POS. You decide in how many days or months the product must be paid, and the plugin takes care of charging each installment.

**No commissions or extra fees on top of your Redsys rate.**

This is the lite version of the **Destaca Imagen Pago a Plazos para Redsys** plugin by [Destaca Imagen](https://shop.destacaimagen.com/producto/plugin-redsys-woocommerce/).

👉 **Try the demo and check out the PRO version:** https://shop.destacaimagen.com/producto/plugin-redsys-woocommerce/

= What can you do with the lite version? =

* Enable installment payments on WooCommerce **simple products**.
* Set **in how many days or months** the product must be paid.
* Split the total into installments using your own Redsys Virtual POS, **with no commissions or extra fees on top of your Redsys rate**.
* Configure installment payments product by product from the WooCommerce product screen.
* Show the customer the **split price and the charge dates** on the product page and in the cart.
* **Advanced order management**: "partially paid" and "partially paid with errors" statuses, and a payment schedule visible in the order.
* **Retry the payment** from the order when a charge fails.
* **Automatic email notifications** for every charge.

Example: a €300 product paid in 3 installments of €100, one per month.

= How does it work? =

1. The customer makes the first payment in your store with Redsys.
2. The card is tokenized: it is the bank, through Redsys, that stores it securely and encrypted. Your website does not store card data.
3. The following installments are charged on the configured dates.

= Important: this is not bank financing =

The plugin is **not a financing system**. It is a way of splitting the charge into several parts.

= Requirements =

* WooCommerce installed and active.
* A Redsys Virtual POS contracted with your bank.
* Card tokenization and MIT (Merchant Initiated Transactions) operations enabled on your POS. Ask your bank for them, or write directly to Redsys stating your merchant number.
* Ask Redsys to enable the mixed payments operation.

= Lite version vs. PRO version =

**Lite version**

* Installment payments on simple products.
* Terms configurable in days or months.
* Advanced order management ("partially paid" and "partially paid with errors" statuses and a payment schedule visible in the order).
* Retry of failed payments from the order.
* Automatic email notifications for every charge.

**PRO version** (includes everything above, plus):

* **All product types**, including variable products: a different payment type and price for each variation (for example: 1 payment of €100, 3 months at €120, 6 months at €150).
* **Payment calendar** with exact dates (for example: €30 today, €80 on May 13 and €50 on December 21).
* **Bookings and deposits**: charge a percentage or a down payment and the rest later or on a specific date.
* **Charge now**: trigger manual charges with one click (percentage, fixed amount or remaining amount).
* **Cancellation charges**: save the card with a €1 product and charge the penalty if the customer does not show up.
* **Subscriptions and memberships** with Redsys, compatible with YITH Subscription (free and paid versions).
* **Shortcode** to display the prices of each variation in card format.
* **Email support** and access to all updates for the duration of the license.
* **30-day money-back guarantee.**

👉 More information, demo and purchase of the PRO version: https://shop.destacaimagen.com/producto/plugin-redsys-woocommerce/

= Documentation and support =

* Documentation and video tutorials: https://shop.destacaimagen.com/documentacion/pago-a-plazos-para-redsys/
* Lite version support: the plugin forum on WordPress.org.
* Email support for PRO licenses: through shop.destacaimagen.com.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install it from **Plugins > Add New** by searching for "Redsys 360".
2. Activate the plugin from the **Plugins** menu in WordPress. WooCommerce must be active.
3. Enter your Redsys Virtual POS details in the WooCommerce settings.
4. Make sure card tokenization and MIT operations are enabled with your bank.
5. Run the card tokenization test to make sure everything works correctly.
6. Edit a simple product and, in the new installment payments tab, enable installment payments and set the terms in days or months.

If you need help with the POS, see the [documentation](https://shop.destacaimagen.com/documentacion/pago-a-plazos-para-redsys/).

== Frequently Asked Questions ==

= Is this plugin a bank financing system? =

No. It is a way of splitting the payment into parts (for example, a first payment and a later second payment), charged to the customer's card through your Redsys POS. No financial institutions are involved and no credit is granted.

= What do I need to use the plugin? =

WooCommerce, a Redsys Virtual POS with your bank, and card tokenization and MIT operations enabled on that POS. You must also ask Redsys to enable the mixed payments operation.

= Do I need to talk to my bank before installing it? =

Yes. Before charging the following installments, your bank must enable card tokenization and MIT operations on your POS. You can also write to Redsys stating your merchant number and that you need them enabled to operate with recurring payments through a plugin.

= What are MIT operations? =

MIT stands for Merchant Initiated Transactions: charges initiated by the merchant. They allow your store to charge the following installments without the customer having to enter their card again.

= What is card tokenization? =

It is a technology that replaces the real card data with a unique identifier (token). It is the bank, through Redsys, that stores the card securely and encrypted.

= Is card data stored on my website? =

No. The plugin does not store card numbers on your website. The whole process is done through tokens managed by Redsys.

= Can I choose in how many installments an order is split? =

Yes. For each product you can set in how many days or months it must be paid. The configuration is done product by product.

= Does it work with variable products? =

The lite version works with simple products. The PRO version is compatible with variable products and lets you set a different price and payment type for each variation.

= Can I charge on specific dates instead of every month? =

In the lite version you define the term in days or months. The payment calendar with exact dates is available in the PRO version.

= Can I charge a deposit or down payment and the rest later? =

Deposits and bookings are part of the PRO version.

= Does it work for subscriptions or recurring payments? =

Subscriptions and memberships with Redsys are available in the PRO version, together with YITH Subscription (free or paid version).

= What happens if the customer's card expires or the charge fails? =

The next payment cannot be processed automatically. The order will change to "partially paid with errors" and you can retry the charge from the order itself.

= How do I refund or cancel an installment payment? =

Mark the order as cancelled in WooCommerce and make the refund manually from your Redsys panel.

= Can I sell in other currencies or to international customers? =

Yes, as long as your Redsys Virtual POS has those currencies enabled and they are allowed by the card networks.

= Which cards does the Virtual POS support? =

National and international cards from the main brands (Visa, Mastercard, American Express, JCB, Diners and UnionPay), with 3D Secure strong authentication.

= How does the PRO license work? =

The PRO license is annual, valid for one website, and renews automatically every year. You can cancel it whenever you want from your account: the plugin will keep working, but you will stop receiving updates and support. It includes a 30-day money-back guarantee.

= How do I get it? =

You can buy it at https://shop.destacaimagen.com/producto/plugin-redsys-woocommerce/ and you will find the license in your user account.

= Can I install it myself or do I need a developer? =

You can install it yourself. You have [documentation and video tutorials](https://shop.destacaimagen.com/documentacion/pago-a-plazos-para-redsys/), and if you prefer you can hire the professional setup service.

= Is there support if I get stuck? =

Yes. Lite version support is provided in the plugin forum on WordPress.org. PRO customers get email support.

== Screenshots ==

1. New "Installment payment" tab on the WooCommerce product screen, where you choose whether the payment is split into months or days and how many installments you want.
2. Product page with the split price and the charge dates visible to the customer.
3. Cart with the split price and the charge dates of each installment.
4. Payment schedule in the order details, visible to the administrator.
5. "Retry" button in the order to charge an installment that has failed.
6. WooCommerce orders list with the new "Partially paid" status.
7. WooCommerce orders list with the new "Partially paid with errors" status.

== Changelog ==

= 1.0.0 =
* First public release.
* Installment payments on simple products.
* Terms configurable in days or months.

== Upgrade Notice ==

= 1.0.0 =
First public release of the plugin.

== External services ==

This plugin relies on the following external services.

= Redsys (payment gateway) =

Redsys is the Spanish card payment platform used by banks to provide their Virtual POS. This plugin cannot work without it: it is used to take the first payment of an order, to save the customer's card as a token and to charge the following installments. You need a Redsys Virtual POS contract with your bank.

The plugin connects to these Redsys addresses:

* `https://sis.redsys.es/sis/realizarPago/utf-8` (production) and `https://sis-t.redsys.es:25443/sis/realizarPago/utf-8` (test environment): the customer's browser is sent here to pay when they place an order or add a payment method. The customer types the card details directly on the Redsys page; the plugin never sees or stores them.
* `https://sis.redsys.es/sis/rest/trataPeticionREST` (production) and `https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST` (test environment): your server calls it to charge each pending installment with the saved card token, and when the administrator runs the connection test on the plugin's diagnostic page.

Data sent: amount, currency, order number, product description, merchant code, terminal and merchant name, return URLs, language, the card token for installment payments and, for 3D Secure (PSD2) authentication, the customer's email, phone, billing and shipping address, and account age and activity on the store.

Redsys legal notice / terms: https://redsys.es/aviso-legal
Redsys privacy policy: https://redsys.es/politica-de-privacidad

= YouTube (installation video) =

The plugin's diagnostic page in the WordPress admin embeds an installation tutorial video from YouTube (youtube-nocookie.com). The video is loaded only when an administrator opens that page; YouTube receives the visitor's IP address and browser information. No customer or store data is sent.

YouTube terms of service: https://www.youtube.com/t/terms
Google privacy policy: https://policies.google.com/privacy

== Source code ==

The block checkout script `blocks/assets/js/frontend/blocks.js` is compiled with @wordpress/scripts (webpack). Its human-readable source is included in this plugin at `blocks/resources/js/frontend/index.js`, together with `blocks/package.json` and `blocks/webpack.config.js`.

To rebuild it:

1. `cd blocks`
2. `npm install`
3. `npx wp-scripts build`

Third-party libraries included in minified form (source code):

* jQuery Validation 1.22.1: https://github.com/jquery-validation/jquery-validation
* jquery-modal 0.9.2: https://github.com/kylefox/jquery-modal
* toastr 2.1.3: https://github.com/CodeSeven/toastr
