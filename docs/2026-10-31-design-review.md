# Free-version UI design review

> **Historical review:** The original export paths cited below now exist inside [the design history archive](archive/2026-10-31-stitch-design-history.zip). For implementation use the [selected current designs](designs/README.md) and [design-to-implementation handoff](2026-10-31-design-implementation-handoff.md).

Date: 2026-10-31

## Verdict

**The designs need revision before they can serve as a complete implementation handoff.** Seven screen exports and one design-system document were reviewed. The queue layout, request evidence area, explicit internal-note label, partial monetary-refund input, and mixed bulk-result notice provide useful starting points. However, the exports add substantial functionality outside the current Free plan and omit important screens and failure states.

This review compares the exports with the [implementation plan](2026-10-30-free-version-implementation-plan.md) and the 30-section UI master prompt from this conversation. Proposed product defaults in that plan remain proposals; design deviations below require either correction or an explicit scope decision, rather than silent implementation.

## What was inspected

- All seven `screen.png` screenshots, visually.
- All seven `code.html` files, including hidden dialogs, controls, and demo scripts.
- `designs/standard_admin_system/DESIGN.md`.
- Four HTML exports loaded in headless Chrome: queue, settings, customer request, approval/rejection dialog. Tailwind loaded successfully in those runs.
- An attempted 390px browser window produced an actual 500px inner viewport in this headless configuration. These checks establish narrow-layout/source evidence only; they do **not** verify 390px mobile behavior, full keyboard accessibility, screen-reader behavior, real WooCommerce integration, or payment processing.

The original designs were not modified. HTML actions are demonstrations, not verified plugin functionality. Many navigation links are `href="#"`; the folder does not provide the complete connected prototype requested in the UI brief.

## Priority 1: Correct the product behavior

### 1. Separate approval from refunding

**Evidence:** [Approval/rejection export](designs/admin_return_approval_rejection_actions_rma_2026_1042/code.html), lines 282 and 491, uses “Approve & Issue Refund” and “Confirm Approval & Issue Refund ($66.00).” It also mixes inspection, settlement, rejection, and requests for evidence in one dialog.

**Required change:** Replace this with independent actions aligned with the plan:

- Pending → Approve or Reject.
- Approved → Mark as received.
- Received → Review refund, record externally paid refund, or close without refund.
- Refunded → Complete return.
- Rejected and Completed → read-only resolution, with authorized internal notes still available.

Approval sends instructions; it does not issue a refund. Remove “request evidence,” hold modes, and post-inspection rejection paths unless the product workflow is deliberately expanded. Use only the six planned business statuses; supporting operation notices must not introduce additional statuses implicitly.

### 2. Replace the shipping-service experience

**Evidence:** [Customer confirmation](designs/customer_rma_confirmation_shipping_label_rma_2026_1042/code.html), lines 173–186; [customer request](designs/customer_return_request_order_10482/code.html), line 410; [customer history](designs/customer_returns_rmas_history_my_account/code.html), lines 182–223.

The exports promise prepaid USPS labels, carrier QR codes, tracking, drop-off locations, pickup, SMS delivery, Apple/Google Wallet, PDF downloads, carrier scanning, and automatic warehouse events. These are outside the Free plan; automated shipping-label generation is explicitly excluded from the broader proposal as well.

**Required change:** Remove these controls and promises from plugin-owned content. Replace the confirmation with “Return request submitted,” a **Pending** badge, request summary, review explanation, and links to View return / View all returns. Show the store's return address and instructions after approval. Receipt is a merchant action, not a carrier-scan automation.

Do not hardcode “Syzenlabs Logistics Center” as a fulfillment service operated by the plugin. Use a merchant-configured example address.

### 3. Restore the Free request form

**Evidence:** [Customer request](designs/customer_return_request_order_10482/code.html), lines 251–283 and 364–410.

**Required changes:**

- Remove the quantity selector offering “1 of 2.” Selecting a product line returns all its remaining returnable units; show that quantity read-only.
- Move reason, optional notes, and optional photo evidence outside the individual product card. These apply to the entire request.
- Use the six configured reasons; the current size sub-reasons imply an unplanned reason hierarchy.
- Remove the customer's refund-method selection and store-credit bonus.
- Remove the shipping/drop-off selection step.
- Add a 5,000-character notes limit, selected-photo previews/removal, file-specific errors, and the privacy explanation.
- Show JPEG/PNG/WebP support and the actual host-adjusted size limit. Keep photos optional.
- Explain that submission does not guarantee approval or a refund. If any estimated amount remains, label it as subject to review rather than a promised payment.

### 4. Remove unrelated Free/Pro/warehouse features

**Evidence:** [Queue](designs/returns_queue_wordpress_admin/code.html), lines 289–341 and 396; [approval dialog](designs/admin_return_approval_rejection_actions_rma_2026_1042/code.html), lines 330–392; [refund detail](designs/return_detail_refund_review_rma_2026_1042/code.html), lines 581–585; [history](designs/customer_returns_rmas_history_my_account/code.html), lines 223–277.

Remove or explicitly re-scope:

- CSV export and the unplanned staff-created “Manual Return Request” flow.
- Refund-total, turnaround, lifetime-value, and return-rate analytics. Simple request/status counts can stay.
- Store credit, bonus vouchers, gift-credit payouts, and replacement/warranty promises.
- Warehouse bay selection, inspection grades, assigned inspector IDs, return-delivery invoices, and dock scanner integrations. Keep an ordinary optional inventory-restock checkbox.
- Return packing-slip/invoice downloads and PDF controls.
- Customer cancellation, Cancelled filter/status, and plugin-specific chat/concierge promises.
- Bulk “Mark as Received”; this plan includes bulk approve/reject only.

The existing WordPress Analytics navigation item and a store's existing support/footer content are not themselves plugin scope violations. The correction applies to functionality presented as part of this plugin.

### 5. Finish the refund safety states and labels

**Evidence:** [Refund detail](designs/return_detail_refund_review_rma_2026_1042/code.html), lines 421–482 and 765–801. The current prototype allows manual mode without the required payment-handled confirmation; its success banner remains a Stripe/card message regardless of mode. The underlying request remains visually “Received • Ready for Refund” after the simulated success.

**Required changes:**

- Show prior refunds, remaining product/tax availability, and remaining order balance.
- Require the explicit checkbox “I have already refunded this amount outside the payment gateway” for manual recording.
- Label manual mode as recording an externally paid refund, without store-credit wording.
- Keep gateway success and manual-record success messages distinct. Update status/actions after success.
- Add validation for invalid, negative, over-limit, and zero amounts; zero-money cases use close-without-refund.
- Show unsupported automatic gateway, stale preview, processing, known failure, and uncertain outcome states.
- Add reconciliation: check order/refund records, review and link a verified existing refund, and block a second refund while the outcome is unknown.
- Add a required customer-visible resolution field when closing without refund; the existing simple confirm/alert is insufficient.
- Restocking must be an explicit refund option, not automatic on completion. Remove the queue's “Automatic inventory restock enabled on RMA completion” statement (queue line 768).
- Remove guaranteed “instant” or “3–5 business days” claims unless separately supplied by the store for its actual payment method.

### 6. Correct settings semantics

**Evidence:** [Settings export](designs/returns_settings_modern_shadcn_ui_admin/code.html), lines 364–392, 535–541, and 599–682.

**Required changes:**

- Order-date basis means the order-created timestamp, not a status transition.
- Delivery-date basis uses a merchant-recorded date; remove automatic carrier-tracking and Shipment Tracking integration claims.
- Remove On-Hold from the eligible-status options for this scope.
- Replace automatic slip/barcode instructions with merchant-authored return instructions.
- Photos are optional evidence; remove wording suggesting they are required for damaged/defective returns.
- Add protected-storage availability, unavailable/setup state, and the 20-megapixel limit. Keep fixed photo limits informational.
- Expand notification coverage beyond the three current cards to merchant new request, customer confirmation, approved, rejected, received, refunded, and completed.
- Choose consistent editor terminology: the current formatted toolbar plus “Markdown supported” does not match the planned bounded rich-text instructions clearly.

## Priority 2: Missing screens and state variants

“Partial” means a relevant layout exists but the required behavior/variants are incomplete or need correction. A label, inactive tab, or hyperlink is not a completed screen.

| Required design surface | Current coverage | What is needed |
|---|---|---|
| Returns queue and filtered views | Partial | Simplify scope; selected/empty/no-results/error/permission variants; order/customer search behavior; bulk approval confirmation |
| Staff return detail | Partial | Consistent layouts/actions for all six statuses and actual resolutions |
| Approve dialog | Incorrect | Approval-only confirmation with address/instructions preview |
| Reject dialog | Partial | Required public reason, single versus bulk contexts, validation and result states |
| Mark received dialog | Missing | Item summary, optional internal note, confirmation |
| Refund review | Partial | Prior/remaining refunds, manual consent, correct outcome feedback, constraints |
| Refund reconciliation | Missing | Uncertain outcome, blocked repeat, record checks, verified link/resolve flow |
| Close without refund dialog | Missing as designed form | Required public resolution and confirmation |
| Complete refunded return dialog | Missing | Existing refund summary; no additional payment |
| General/reasons/instructions settings | Partial | Correct semantics, accessible reorder, saved/error/unsaved variants |
| Photo settings | Partial | Private-storage availability/help and optional-upload states |
| Notification overview | Partial | All seven notification types and delivery/resend states |
| WC email settings | Missing | Enable/recipient where applicable/subject/heading/body/placeholders |
| Email designs | Missing | Merchant new request plus six customer messages; approval preview alone is insufficient |
| Return Policy settings and draft flow | Missing | Create draft, existing draft/published page, edit link, no-overwrite behavior |
| Generated policy page example | Missing | Merchant-editable policy content within store theme |
| Privacy & Data settings | Missing | Proposed 180-day retention, disable cleanup, open-return handling, uninstall preservation/deletion controls, WP privacy-tool links |
| Product and variation eligibility controls | Missing | Not returnable checkbox and parent-inherited exclusion |
| WC order returns panel | Missing | None/one/multiple returns, linked refunds, merchant-recorded delivery date |
| My Account Orders entry point | Missing | Eligible Request Return action and existing-return links within ordinary orders list |
| Customer request form | Partial | Whole-line selection, one request-level reason/notes/photos; form errors |
| Customer submitted confirmation | Incorrect | Pending review, no automatic approval/label/payment |
| Customer returns list | Partial | Correct statuses/resolutions, pagination, empty/error/logged-out variants |
| Customer return detail | Missing for planned workflow | Pending/approved/rejected/received/refunded/completed; public timeline and correct resolution; instructions after approval |
| Private photo viewer | Partial, staff only | Correct selected image, next/previous, position, loading/error, keyboard/focus behavior; customer variant |
| Contextual system notices | Mostly missing | WC/setup/storage/permission/session/not-found/conflict/duplicate/refund uncertainty/notification failure |
| Mobile layouts | Missing as deliverable | Explicit ~390px customer/admin/dialog views, plus narrow-width checks |
| Complete connected prototype | Missing | Links and transitions for the six journeys in the UI brief; do not require working backend services |
| Component and state handoff | Partial | Consistent tokens plus reusable disabled/loading/error/focus/status/dialog variants |

The Return Policy and Privacy & Data tabs are styled as unavailable in settings lines 312–317; these are included Free features and need actual content.

## Priority 3: Layout, consistency, and accessibility

### Queue readability

The supplied queue screenshot cuts off the actions on the right and wraps return IDs across three lines. Its HTML has a horizontal table-scroll container, so overflow is not necessarily inaccessible, but important decisions should not depend on discovering an off-screen action column.

Give return IDs enough width, prioritize View return, reduce decorative sublabels and metrics, and document responsive table behavior. At the browser's actual 500px viewport, the admin sidebar remained 160px wide and the queue table measured roughly 1,168px: a dedicated narrow admin treatment is still needed.

### Account navigation defect

The confirmation screenshot shows “8” and “1 Active” where the Orders and Returns menu labels should be. Restore the text labels and display counts as separate badges. The other customer screenshots render these labels, so this is a concrete inconsistency between exports.

### Sample content must agree

For RMA-2026-1042 / order #10482, product color, SKU, dates, customer email, warehouse address, and amounts change between screens. The refund detail lists $60 of shirts plus $88 jeans while still displaying the brief's $148 gross total; that does not include the displayed tax/shipping correctly. The queue shows still different item/order amounts.

Use the brief's shared fixture consistently: shirts $60 + $6 tax; jeans $70 + $7 tax; shipping $5; order total $148; returned shirts refund $66. Keep the same selected items, product variations, reason, customer, and creation dates across connected frames. Avoid repeating the prefix as “RMA #RMA-…”. Standardize 12/24-hour time formatting.

### Design-system conflicts

The [design system](designs/standard_admin_system/DESIGN.md) declares `primary: #004ac6` and pale-purple surfaces in its front matter (lines 4–19), but its prose specifies `#2563EB` and zinc surfaces (lines 135–140). It also describes multiple row-height defaults (lines 157 and 201). Screens alternate between these palettes.

Choose one canonical token set and document any deliberate store/admin differences. The proposed 240px/56px SaaS shell should not replace the real WordPress sidebar/admin toolbar; show those as host context. Mark the ACME storefront chrome as an example theme, not a storefront the plugin owns. Use `syzerma/…` names for reusable design components.

### Accessibility handoff

The source exports contain visible labels without explicit field associations, unnamed checkbox/icon controls, and custom dialogs without declared dialog semantics or focus-management behavior. Images sometimes use `data-alt` without a real `alt` attribute. Static source checks found no Escape/focus-management handlers in these dialogs. These are handoff gaps, not a completed WCAG audit.

Specify:

- Accessible names for row selection, search, delete, close, upload, switches, and icon actions.
- Explicit field associations, error summaries, and field-level error relationships.
- Keyboard-operable reason reordering with move-up/down alternatives.
- Modal initial focus, focus trap, Escape behavior, and return focus.
- Semantic radio groups for refund methods and clear manual confirmation.
- Screen-reader announcements for saving, submission, and refund outcomes.
- Keyboard-operable photo navigation and actual image alternatives.
- Long text, translation/RTL, and currency formatting variants.

### Prototype-only behavior to avoid copying into production

The refund demo uses a fixed 10% tax calculation and fabricated timeout success. The internal-note demo interpolates typed content into HTML. The photo viewer's `openImageModal(imgSrc, title)` does not assign `imgSrc` to the modal image, so both thumbnails open the same image. These are export/demo limitations, not proof of live plugin defects. Replace them with safe implementation later; correct the selected-image and outcome behavior now if the prototype is used for review.

## Recommended revision order

1. Correct the workflow, request form, and submission confirmation; remove label/store-credit/warehouse scope.
2. Finish refund preview, manual recording, failure/uncertain-result reconciliation, and closure dialogs.
3. Add the actual customer return-detail status variants and consistent history view.
4. Finish settings, WC email configuration/templates, product/order controls, policy, and privacy surfaces.
5. Normalize sample data/tokens; add mobile/accessibility/error variants and connect the end-to-end prototype.

The existing visual direction can be retained while making these changes. A full visual redesign is not required; product scope and complete state coverage are the main work.
