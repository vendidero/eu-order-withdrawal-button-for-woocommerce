=== EU Order Withdrawal & Contract Termination Button for WooCommerce ===
Contributors: vendidero, vdwoocommercesupport
Tags: woocommerce, withdrawal, termination, cancellation, EU
Requires at least: 5.4
Tested up to: 7.2
WC requires at least: 3.9
WC tested up to: 11.4
Stable tag: 2.5.0
Requires PHP: 7.4
License: GPLv3
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Comply with EU directive 2023/2673 (withdrawal button) and online contract termination rules (e.g. § 312k BGB) within your WooCommerce store.

== Description ==

EU Order Withdrawal & Contract Termination Button for WooCommerce adds compliance with the [EU directive 2023/2673](https://eur-lex.europa.eu/eli/dir/2023/2673/oj/eng) to WooCommerce. With the help of this little plugin you may easily allow your customers to submit (partial) withdrawal requests to their orders. Optionally, offer an online contract termination button for contracts with continuing obligations, e.g. subscriptions, as required by § 312k BGB in Germany or similar national rules.

* *Withdrawal request form* - Use a shortcode to embed a withdrawal request form which works both for guest orders and registered customers.
* *Manage withdrawals* - Easily manage withdrawals from your WooCommerce order page by either confirming or rejecting requests.
* *Record withdrawals manually* - Record (partial) withdrawals received by other means, e.g. by letter or phone, right from the order page.
* *Keep order instead of withdrawing* - Customers may retract a withdrawal request as long as it has not been processed yet.
* *Late withdrawals* - Optionally accept withdrawal requests for a number of days after the withdrawal period and mark them as possibly late.
* *Send confirmation emails* - Automatically confirm receipt of the withdrawal by email including all required information.
* *Partial withdrawals* - Optionally allow customers to submit partial withdrawal requests.
* *Guest order validation* - Select the level of validation for guest withdrawal requests, e.g. none, order existence, order email match etc.
* *Contract termination button* - Offer an online contract termination form (ordinary or extraordinary termination) which customers may use without logging in, including an immediate confirmation of receipt by email.
* *WooCommerce Subscriptions* - Terminations of subscriptions are processed automatically for customers and email-confirmed guests at the end of the prepaid term (or the later date requested).
* *Additional Spam protection* - Prevent spam via a built-in honeypot field and IP limits.
* *GDPR ready* - Comes with privacy policy proposal, support for personal data export and erasure.
* *WPML compatibility* - Comes with built-in compatibility for multilingual shops using WPML.

= Initial setup and withdrawal button placement =

After installation, a new page (withdraw from contract) is created as a draft. This page includes the [eu_owb_order_withdrawal_request_form] shortcode to output the withdrawal form.

1. Review the page created and your settings under WooCommerce > Settings > Advanced > Withdrawals (In case you are using our plugin [Germanized for WooCommerce](https://wordpress.org/plugins/woocommerce-germanized/) find your settings under WooCommerce > Settings > Germanized > General)
2. Publish the page containing the withdrawal form shortcode
3. Make sure that the withdrawal button is shown in your footer on shop-related pages
4. Review the email templates provided to confirm the receipt, confirmation and rejection of withdrawals under WooCommerce > Settings > Emails
5. Test the withdrawal procedure both as a guest and as a customer

If you don't want the button to be injected automatically, disable the related setting and either use the shortcode [eu_owb_order_withdrawal_button] to output the button or manually create a link to your withdrawal page within your theme or pagebuilder.

= Contract termination button =

The contract termination button is disabled by default. Enable it under WooCommerce > Settings > Advanced > Contract termination (In case you are using Germanized find your settings under WooCommerce > Settings > Germanized > General). On activation, a new page (terminate contracts) is created as a draft. This page includes the [eu_owb_contract_cancellation_form] shortcode to output the termination form.

1. Review the page created and your settings
2. Publish the page containing the contract termination form shortcode
3. Make sure that the contract termination button is shown in your footer - by default the button is shown on every page as it needs to be permanently available
4. Review the email templates provided to confirm the receipt, confirmation and rejection of terminations under WooCommerce > Settings > Emails
5. Manage terminations via the Terminations link above the WooCommerce orders list

If you don't want the button to be injected automatically, disable the related setting and either use the shortcode [eu_owb_contract_cancellation_button] to output the button or manually create a link to your contract termination page within your theme or pagebuilder.

= Integrated with Shiptastic for WooCommerce =

Use our plugin [Shiptastic for WooCommerce](https://wordpress.org/plugins/shiptastic-for-woocommerce/) to handle returns with ease. After confirming a withdrawal request, Shiptastic automatically adds a return shipment including all items of the original request. Provide your customer with all the information needed to return the goods to you. Use Shiptastic to exclude certain products from being returnable at all.

== Installation ==

= Minimal Requirements =

* WordPress 4.9 or newer
* WooCommerce 3.9 (newest version recommended)
* PHP Version 7.0 or newer

= Automatic Installation =

We recommend installing EU Order Withdrawal & Contract Termination Button for WooCommerce through the WordPress backend. Please install WooCommerce before installing the plugin.

Follow the [initial setup steps](https://wordpress.org/plugins/eu-order-withdrawal-button-for-woocommerce/) to configure the plugin.

== Frequently Asked Questions ==

= How to render the withdrawal form? =
Place the shortcode [eu_owb_order_withdrawal_request_form] anywhere on a page to render the form.

= How to embed the button within my shop? =
Use the option to embed the button directly within your footer or your theme's options, e.g. a footer menu, to link the withdrawal page.
You may furthermore use the shortcode [eu_owb_order_withdrawal_button] to place the button wherever you want.

= How to render the contract termination form? =
Enable the contract termination button within your settings and place the shortcode [eu_owb_contract_cancellation_form] anywhere on a page to render the form. Use the shortcode [eu_owb_contract_cancellation_button] to place the button wherever you want.

= The embedded button does not show =
Make sure that you've published your withdrawal page or contract termination page (which by default are created as a draft). By default, the embedded withdrawal button does only show on shop-related pages while the contract termination button shows on every page.

= Need help? =
You may ask your questions within our free [WordPress support forum](https://wordpress.org/support/plugin/eu-order-withdrawal-button-for-woocommerce).

= Want to file a bug or improve the plugin? =
Bug reports may be filed via our [GitHub repository](https://github.com/vendidero/eu-order-withdrawal-button-for-woocommerce).

= Where do I report security bugs found in this plugin? =
Please report security bugs found in the source code of the EU Order Withdrawal & Contract Termination Button for WooCommerce plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/155b9a37-427c-4050-aaeb-0bd9ca1f74ab). The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.

== Screenshots ==

1. Withdrawal form
2. Contract termination form
3. Manage withdrawals
4. Manage order
5. Record a withdrawal

== Changelog ==
= 2.5.0 =
* New: Online contract termination button, e.g. as required by § 312k BGB in Germany (disabled by default)
* New: Contract termination form (ordinary/extraordinary termination incl. reason and requested point in time) via [eu_owb_contract_cancellation_form], button via [eu_owb_contract_cancellation_button] or embedded in the footer next to the withdrawal button
* New: Manage terminations (confirm, reject, assign) incl. bulk actions, printable summary and emails for receipt, confirmation, rejection and admin notification
* New: WooCommerce Subscriptions compatibility - process terminations of logged-in owners automatically, double opt-in for guests with a matching email address and an optional link within the customer account
* New: Keep order instead of withdrawing - customers may retract a pending withdrawal request via email link or customer account
* New: Record (partial) withdrawals manually from the order page, setting the order status to withdrawn creates a confirmed withdrawal
* New: Optionally accept late withdrawal requests for a number of days after the withdrawal period
* Improvement: Renamed plugin to EU Order Withdrawal & Contract Termination Button for WooCommerce
* Improvement: Compare email addresses case-insensitively when matching withdrawal requests to orders
* Improvement: Admin order search for manual assignment uses the WooCommerce order search incl. custom order numbers
* Improvement: Require the Jetpack autoloader via a wide version range to not restrict the autoloader version of bundling plugins
* Fix: Do not modify the order's completed date while calculating the withdrawal period

= 2.4.9 =
* Security: Do not attach guest withdrawal requests to an order (and do not add order notes) in case the email submitted does not match the order email. The suspected order is shown in the admin email and preselected for manual assignment instead.
* Improvement: Prefer the order matching the submitted email in case multiple orders match the contract identification
* Fix: Fall back to the country-specific default instead of "none" for unknown guest validation option values

= 2.4.8 =
* Security: Rescanned codebase for wp_kses usage to prevent html-tag rebuilding
* Security: Cross-Site Scripting via (inherited) billing name in admin withdrawal list table (thanks to Mariusz for disclosing)
* Security: Strip markup from customer-controlled email placeholders (e.g. {order_number}, {contract_identification})
* Security: Escape withdrawal rejection reason in admin, order notes and emails
* Fix: Restrict props editable via the admin withdrawal save AJAX action
* Fix: Do not include additional information in customer emails for unverified withdrawal requests
* Fix: Per-email rate limit ignored the eu_owb_woocommerce_max_requests_per_email filter

= 2.4.7 =
* Improvement: Modernize build process
* Security: Cross-Site scripting via User-Agent Header in withdrawal preview modal (thanks to Mohamed Amgad Khater for disclosing)

= 2.4.6 =
* Improvement: Make sure that withdrawal edit flow does not delete the original withdrawal request in case the (linked) order stays the same
* Improvement: Indicate that a withdrawal request has been edited when sending notifications
* Improvement: Honeypot-field id-based CSS-rule as fallback
* Fix: Prevent original status from turning to pending-wdraw

= 2.4.5 =
* Fix: Privacy eraser/exporter overrides

= 2.4.4 =
* Improvement: Explicitly exclude shop_order_withdraw order type from cot-migration to prevent data sync hiccups
* Improvement: Do not set order_number meta for (non-verified) guest withdrawals to prevent possible incompatibilities with sequential order number plugins

= 2.4.3 =
* Improvement: Try to find the order by a custom order number field first as the parsed order number can be numeric too

= 2.4.2 =
* Improvement: Introduce guest order validation setting (set to none after update)

= 2.4.1 =
* Improvement: Prefer searching for custom order number first to prevent finding wrong ids
* Improvement: Restock order items on withdrawal confirmation in case no payment has been made yet

= 2.4.0 =
* Improvement: Edit withdrawal flow
* Improvement: Bulk spam protection
* Security: Remove the partial withdrawal availability check to prevent information leakage (e.g. to check whether a specific email + order exists)
* Fix: Fix a template typo show_imag vs. show_image

= 2.3.2 =
* New: Introduce setting to place a withdrawal link (in case available) within customer account order actions
* Improvement: Override additional abstract order method to prevent compatibility issues
* Improvement: Add a generic error message in case no valid XHR response is received
* Improvement: Show withdrawn/requested labels for order items within view order endpoint
* Improvement: Introduce eu_order_woocommerce_withdrawal_email_show_verification_code filter which allows to hide the verification code from emails

= 2.3.1 =
* New: Withdrawal preview modal
* Improvement: Link withdrawal items with refunds to prevent reducing withdrawable quantity twice
* Fix: Edge-case where edit withdrawal guest links where missing the current order

= 2.3.0 =
* New: WPML compatibility
* New: Privacy additions (export, erase, policy suggestions)
* New: Setting to select which fields to be mandatory
* New: Setting to add an "additional information" textarea
* New: Added sha256 verification code which reflects the data contained within the withdrawal request
* Improvement: Allow setting days to withdraw to 0 to keep order withdrawable indefinitely
* Improvement: Renamed order number field to "Contract identification" and make it mandatory by default
* Improvement: Explicitly exclude checkout-draft status
* Improvement: Add order notes to withdrawals, e.g. on status updates
* Fix: Woo < 10.X backwards compatibility

= 2.2.1 =
* Improvement: Show withdrawal page valid/invalid status in settings
* Improvement: Use a more consistent HTML markup for checkboxes
* Improvement: Do not pass (parent) order object in case existent to emails for consistency

= 2.2.0 =
* Improvement: Use additional content within withdrawal confirmation email to allow for a more customized message
* Improvement: Backwards compatibility with Woo < 8.7
* Improvement: Use woocommerce_form_field to output form fields within withdrawal form
* Improvement: Prevent rejected unverified withdrawal requests from reducing the quantity available to withdraw
* Improvement: Introduce sane first name, order number and last name maxlength
* Improvement: Check whether a new withdrawal request actually has any updates
* Fix: Allow (guest) withdrawal requests to be overridden (in case verified) - thanks to Ilyess Ghalem from fraudless.tech
* Fix: Plaintext email template usage

= 2.1.1 =
* Improvement: Basic spam protection via honeypot field + direct post check
* Improvement: Prevent guests from submitting
* Fix: Performance improvement for legacy withdrawal imports by using direct queries

= 2.1.0 =
* New: Accept withdrawal requests without matching order
* New: Withdrawal admin UI
* New: Store withdrawals as custom order type
* New: Allow choosing a different support email via setting

= 2.0.2 =
* Improvement: List all orders for logged-in users and show non-withdrawable notices on request

= 2.0.1 =
* Fix: Prevent calling customer in admin context

= 2.0.0 =
* Improvement: Allow withdrawal requests without order number and differing email address
* Improvement: Mark withdrawal requests as verified/unverified based on email address
* Improvement: Separately list unverified withdrawal requests by default
* Improvement: Allow verified guests to choose another order in case multiple orders are withdrawable
* Improvement: Allow choosing first + last name

= 1.0.2 =
* Improvement: Inform guest customers about partial withdrawals within original form
* Fix: HPOS order number search

= 1.0.1 =
* Fix: Partial withdrawal request check
* Improvement: Fallback to customer_id in case billing_email differs

= 1.0.0 =
* Initial commit

== Upgrade Notice ==

= 1.0.0 =
no upgrade - just install :)