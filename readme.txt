=== Syzenlabs Order Return for WooCommerce ===
Contributors: syzenlabs
Tags: woocommerce, returns, refunds, rma
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Self-hosted customer return requests, private evidence, merchant review and explicit native WooCommerce refunds.

== Description ==

Syzenlabs Order Return for WooCommerce adds a logged-in customer return portal and a React Returns workspace inside WordPress.

Free features:

* Request returns from eligible My Account orders and follow their status.
* Select whole remaining product lines, one reason and optional notes.
* Attach up to three optional private JPEG, PNG or WebP photos on supported hosting.
* Configure a 1–365-day window, order-created or explicitly recorded delivery date, Processing/Completed statuses, exclusions, reasons and merchant instructions.
* Approve, reject with a public reason, mark received, issue an explicit refund, or close without a refund with a public resolution.
* Bulk approve/reject; private staff notes and an audit timeline.
* Native WooCommerce product/tax refunds, including partial money amounts, an optional one-time restock, and separate recording of money already paid outside the gateway. Shipping and fees are excluded.
* Durable command claims, stale preview protection and staff reconciliation of uncertain outcomes.
* Seven independently configurable WooCommerce emails with HTML/plain formats and delivery history.
* A reusable, merchant-reviewable return policy draft.
* WordPress privacy tools, configurable terminal retention and data preservation by default on deactivation/uninstall.

Requires WooCommerce 8.0 or later. Supports legacy orders and HPOS without synchronization. The portal uses the WooCommerce My Account shortcode; custom account applications need their own integration. Guest requests use the store's support channel. Customer quantity-level partial returns, exchanges, credits, shipping labels and tracking integrations are outside this Free release.

The installable ZIP includes prebuilt admin assets, a bundled font and library license notices. No license key, SaaS account, telemetry, paid API or JavaScript build step is required to install it. Editable JavaScript/JSX and the WordPress Scripts/webpack configuration are maintained in the development checkout. The runtime autoloader is bundled; Composer and Node are not needed on the host.

== Installation ==

1. Install and activate WooCommerce.
2. Upload and activate this plugin ZIP.
3. Open Returns, then the Settings tab inside the workspace. Configure eligibility, reasons, instructions and the merchant return address.
4. Verify the My Account page uses WooCommerce's account shortcode. Endpoint rules are flushed only at activation/deactivation.
5. Verify private photo storage. If needed, define SYZERMA_PRIVATE_UPLOAD_DIR in wp-config.php as a dedicated writable directory outside the actual web server document root.
6. Configure return emails under WooCommerce → Settings → Emails. Generate and review the policy draft before publishing it.

Network-wide activation is not supported. Activate on individual sites.

== Frequently Asked Questions ==

= Does approval send money? =
No. Approval sends instructions only. The merchant must mark goods received, preview the refund, and explicitly confirm a separate refund command.

= What does the externally paid option do? =
It creates a native WooCommerce manual refund record after staff confirm: "I have already refunded this amount outside the payment gateway". It does not send a gateway payment.

= Are refunds guaranteed exactly once? =
Plugin claims prevent tested repeated/concurrent plugin commands. WooCommerce does not provide universal gateway idempotency, and unrelated refund writers cannot share this plugin's lock. A timeout or uncertain result blocks further plugin commands until staff verify the gateway and reconcile records. Never send another payment just because a result is unclear.

= Are photos public media attachments? =
No. Photos are stored outside the public document root and served only to the owner or authorized staff with private/no-store headers. Each image must fit the lower of 2 MiB and the host limit and no more than 20 megapixels. Uploads are disabled if safe storage cannot be verified; requests still work without photos.

= How are delivery windows calculated? =
The default is exactly 30 days from order-created time, inclusive at the final timestamp. Delivery mode requires the dedicated merchant-recorded delivery timestamp; it never falls back to completion or order time.

= How are taxes and partial amounts handled? =
Quotes use the order's recorded discounted product totals, recorded tax rates and remaining refundable balances. Staff enter product amounts excluding tax. Current catalog prices/tax settings do not recalculate the historical refund. Zero-money outcomes use Close without refund.

= What happens to data on uninstall? =
Data is retained by default. Opt-in cleanup removes plugin-owned data and verified private files only, preserving WooCommerce orders/refunds and merchant policy pages. Review unresolved payments and export needed history first. If file safety cannot be verified, cleanup preserves mappings for administrator review.

= What does retention remove? =
The default daily cleanup anonymizes eligible terminal evidence/notes after 180 days; 0 disables that cleanup. Open/unresolved returns are protected. WordPress privacy tools provide verified export/erasure. Hosting backups require separate handling, and erasure requests must be reapplied after a restore.

= Can email templates be overridden? =
Yes. Copy the relevant templates to your theme's woocommerce/syzenlabs-order-return/ directory, retaining their emails/plain paths. Templates are versioned. Internal notes and photo URLs are excluded from the supplied public email data.

== External services ==

The plugin has no returns SaaS, telemetry, CDN assets or direct external API client. Explicit gateway refunds use the merchant's existing WooCommerce payment gateway, which may contact its configured provider. Emails use the store's configured WordPress/WooCommerce mail transport. Those providers' account, terms, privacy and delivery behavior remain merchant-controlled.

== Screenshots ==

1. Customer return request and private evidence in My Account.
2. React merchant workspace, status filters, allowed actions and private notes.
3. Explicit refund preview and reconciliation.
4. Settings, policy draft and privacy controls.
5. Seven configurable WooCommerce return emails.

== Changelog ==

= 1.0.0 =
* Modern JavaScript/JSX staff workspace built with React, shadcn/ui, React Router, Motion and WordPress Scripts/webpack.
* One Returns menu entry, streamlined settings, conditional delivery-date controls and verified prebuilt distribution assets.
* Initial Free implementation: customer returns, private evidence, merchant workflow, native refund recovery, notifications, policy drafts and privacy lifecycle.
