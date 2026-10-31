# Return emails and overrides

Configure all seven emails in WooCommerce → Settings → Emails. Each has its own enable switch, subject, heading, bounded introduction/body, and HTML/plain/multipart format. The merchant new-request email also has recipient settings. Customer messages go to the owning account's current email address, not an arbitrary posted address.

Allowed placeholders are listed in each editor. They contain public return fields only. Internal notes and photo URLs are never added to mail. Approval sends instructions; receiving goods does not promise payment. Gateway and externally paid refunds have different outcomes. Completion preserves the existing financial outcome or states the merchant's public no-refund resolution.

Copy the relevant templates into your theme's `woocommerce/syzenlabs-order-return/emails/` directory, keeping their names and `plain/` paths. Templates have `@version 1.0.0`. The runtime uses WooCommerce's header, footer, branding, settings and template lookup. Keep customer templates limited to the supplied public data. Theme overrides are trusted PHP and must be maintained when template versions change.

The normal WooCommerce refund email may also be sent when a native refund is created. It describes order accounting; this plugin's message describes the return outcome. Merchants can configure those separately in WooCommerce.

The staff communication log records sent, failed, disabled and running/unknown outcomes. Sent means the mail layer accepted the message, not proof it reached the inbox. Normal delivery claims are persisted by event and email type. They do not retry automatically after failure or an ambiguous worker crash. An explicit, nonce-protected resend records its own delivery attempt and never repeats a workflow action, gateway call or stock adjustment.
