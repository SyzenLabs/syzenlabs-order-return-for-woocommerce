# Free version user guide

Requires WordPress 6.5+, WooCommerce 8.0+, PHP 7.4+ and transactional InnoDB storage. Install the ZIP through Plugins → Add New → Upload Plugin. Activate WooCommerce first. Network activation is unsupported; activate individually per site. The runtime has no Composer, Node, license server or SaaS requirement.

## Configure returns

Open Returns → Settings. Choose a return window (1–365 days, default 30), allowed paid order statuses, and creation or recorded-delivery date. Delivery-based windows require a delivery timestamp on the native WooCommerce order editor; missing dates fail eligibility. Order status changes do not imply delivery. Store timezone applies to entry and display; comparisons use timestamps.

Edit the ordered request-wide reason list one line at a time; move lines to reorder. Previously submitted labels remain snapshots. Add plain-text return address and permitted formatted instructions. Instructions/address become a snapshot on approval and are hidden from pending customers. Set product or individual variation “Not returnable” in the native product editor; either parent or variation exclusion applies.

## Private photos and hosting

The optional evidence field accepts up to three JPEG, PNG or WebP images. Each is limited to the smaller of 2 MiB and the host upload limit; decoding, image dimension and aggregate checks also apply. Images are decoded and re-encoded with generated identifiers. They never become public media attachments or email attachments.

The default evidence directory is outside the WordPress root. A host can instead define `SYZERMA_PRIVATE_UPLOAD_DIR` in wp-config.php, pointing to a dedicated absolute directory outside every public document root. The web/PHP user must be able to create/write it, and PHP needs a working GD or Imagick decoder/encoder. Do not alias, map or expose that directory through another virtual host/CDN. Do not share it between sites or databases. The plugin refuses public roots, symlinks, ownership mismatches and nonempty unmarked directories. An unavailable-storage message explains configuration; requests without photos remain available. Migrations need an administrator-controlled move of evidence and ownership markers; do not edit markers to adopt unknown files.

Authenticated owners and authorized staff retrieve evidence through WordPress with private/no-store and nosniff headers. Protect backups too. Set up a real system cron if traffic is too low for WordPress scheduled cleanup. A host unable to establish this boundary should keep photos disabled.

## Customer and staff workflow

A signed-in owning customer opens My Account → Orders → Request return. Select whole remaining product lines, one reason, optional notes and photos. Quantities cannot be edited. Guests cannot submit by order key/email alone. My Account → Returns shows the owner’s requests and public history. Templates integrate with the standard WooCommerce account shortcode, including on block themes; custom replacement account systems need their own integration.

Staff open Returns, filter/search the bounded queue, and review a request. Approve or reject Pending; rejection requires a public reason. Approved requests can be marked Received. Internal notes stay staff-only. Received can be closed without refund only with a public explanation. Refunded can be explicitly completed. Bulk approve/reject requires a reviewed confirmation; each row reports its own outcome. Refund is always a separate command.

## Refund and gateway FAQ

Received requests offer a server-generated preview based on historical discounted order-item totals, recorded tax rate IDs, prior refunds and remaining order value. Shipping and fees are excluded. Review each amount, method and optional one-time restock before confirming. A preview does not send money or change status.

“Original payment gateway” calls WooCommerce’s native refund API only when that order’s registered gateway supports refunds. This capability does not guarantee provider-specific reliability. Verify a provider sandbox and merchant account configuration before live use. The delivered evidence uses a deterministic test gateway, not provider credentials.

“Record money already paid outside the gateway” creates a manual WooCommerce accounting record. It sends no money. The explicit already-paid checkbox is required. Never use it to promise a future payment. Successful native record creation and local linking precede the financial state change.

Ambiguous errors in either refund mode, interrupted workers and local finalization failures retain an order hold and Received status. Do not repeat a payment. Check the actual provider and WooCommerce records. Reconciliation can link an existing matching refund after explicit financial verification, or release a hold only after verifying no payment and no matching record. It never sends money or restocks. If restocking may have started, check and correct partial inventory changes and explicitly confirm this before releasing a no-payment hold. Deleted linked refunds also require reviewed repair. Unrelated WooCommerce/plugin writers are outside the plugin’s mutex, so review new external accounting changes and refresh stale previews.

## Email, policy and privacy

Configure the seven return emails under WooCommerce → Settings → Emails. Merchant recipients, customer account emails, subjects, headings, placeholders, intro/body and HTML/plain formats are supported. See [email-overrides.md](email-overrides.md) for templates and resends. A sent log means the mail layer accepted the message, not inbox delivery. No automatic email retry risks replaying a return or payment.

Generate a policy draft from Returns → Settings. Review merchant contact placeholders, instructions, timing and local obligations before publishing. Generation reopens the linked page and never overwrites merchant edits or publishes it.

WordPress Tools → Export/Erase Personal Data integrates account-owned return data. Open requests and financial holds are retained with an explanation. Eligible terminal records are anonymized and photos removed; native WooCommerce accounting is preserved. Retention defaults to 180 days after terminal resolution or the latest private note and can be disabled with zero. Daily bounded cleanup also removes old staged/orphan evidence. Deactivation preserves data. Uninstall preserves data by default; the explicit deletion option removes plugin-owned records/evidence/settings, leaving WooCommerce orders/refunds and the merchant policy page.

## Support and limitations

Use the staff operation/communication history, WordPress/WooCommerce error logs and the documented storage notice when diagnosing failures. Do not post private photos, credentials or customer data in public support. No exchanges, arbitrary quantity requests, shipping labels, store credit, analytics, multilingual policy generator or paid-tier engine ships in this Free package. See [test-matrix.md](test-matrix.md) for executed coverage and remaining limits.
