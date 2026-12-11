# Design-to-implementation handoff

> Staff-admin visual and rendering guidance in this October document was superseded by the React workspace on 7 November 2026. Use [current admin development](admin/react-workspace.md) and [current verification](admin/verification.md). Customer, workflow and financial requirements remain reference material.

Date: 2026-10-31. Product: **Syzenlabs Order Return for WooCommerce**.

The design exports are downloaded and organized for implementation in the next session. **They are visual references with known defects, not a complete approved behavioral specification.** No plugin code has been implemented. Preparing this handoff does not mark implementation tasks complete.

## Start here

1. Read the [Free implementation plan](2026-10-30-free-version-implementation-plan.md), including its proposed decisions and service contracts.
2. Use the five selected exports in [the design index](designs/README.md), [visual launcher](designs/index.html), and [manifest](designs/manifest.json). Each folder contains the raw Stitch HTML, screenshot, and source metadata.
3. Apply the mandatory corrections below while building the corresponding task. Begin implementation with Task 1, then follow the plan's dependency order; the design defects do not require another generation round before starting the foundation.

The plan defines product behavior and architecture. This handoff identifies discrepancies and required UI coverage. [DESIGN.md](designs/DESIGN.md) defines the intended visual tokens. Exported markup, demo scripts, generated palette roles, marketing copy, and example host versions do not override those documents. Requirements still marked proposed in the plan remain proposed; this download does not silently approve new defaults.

## Selected exports and implementation tasks

| Workspace | HTML | Screenshot | Plan tasks | Use and corrections |
|---|---|---|---|---|
| Staff returns | [Open](designs/staff-workspace/code.html) | [JPEG](designs/staff-workspace/screen.jpg) | 4, 7, 8 | Queue/detail/dialog layout; apply H01–H03 and H09 before shipping |
| Customer portal | [Open](designs/customer-portal/code.html) | [PNG](designs/customer-portal/screen.png) | 3, 5, 6 | Orders/request/submitted/history/status detail/photo viewer; apply H02, H04–H06, H09 |
| Settings, policy, privacy | [Open](designs/settings/code.html) | [PNG](designs/settings/screen.png) | 3, 9, 10 | Seven settings surfaces and policy draft; apply H05–H08 |
| WooCommerce emails | [Open](designs/emails/code.html) | [PNG](designs/emails/screen.png) | 9 | Seven email types/editor/HTML/plain previews; apply H05, H07, H09 |
| WooCommerce controls and handoff | [Open](designs/integration-handoff/code.html) | [PNG](designs/integration-handoff/screen.png) | 3, 7, 11 | Product/variation exclusions, order panel, mobile/state examples; apply H02, H05, H09–H10 |

Task 1 uses the visual contract only for dependency/setup notices. Task 2 implements persistence and locks without a new screen. Task 11 validates all relevant surfaces.

## Mandatory implementation corrections

These are unresolved export findings to implement and test, not requests for additional product scope. Track their completion through the corresponding plan tasks.

### H01 — Workflow and allowed actions · Tasks 4, 7, 8

Use exactly Pending, Approved, Rejected, Received, Refunded, Completed. Keep operation processing/failure/uncertainty separate from business status.

| Status | Available actions |
|---|---|
| Pending | Approve; Reject with required public reason |
| Approved | Mark received; optional internal note |
| Received | Review gateway refund; record externally paid refund; close without refund with required public resolution |
| Refunded | Complete return while preserving existing financial outcome |
| Rejected / Completed | Read-only outcome; authorized private staff notes remain available |

Approval sends merchant instructions only. Receipt requires a merchant action. Completion creates no payment or restock. Bulk operations are approve/reject only, with confirmation and shared public rejection reason where applicable.

### H02 — Eligibility and customer flow · Tasks 3, 4, 6, 7

- Use order-created time plus the configured window exactly. Delivery-date mode requires the dedicated merchant-recorded timestamp; a missing date is ineligible, with no fallback to order-created time.
- Use plan meta names and WooCommerce CRUD, including `_syzerma_delivered_at`. Prototype field names and SQL-looking labels are not contracts.
- Select all remaining returnable units of each chosen product line. Use one reason, optional notes up to 5,000 characters, and optional photos for the whole request.
- Submitted confirmation is Pending. Show merchant address/instructions only after approval. Approval and receipt must not promise a refund.
- Preserve public rejection/no-refund resolutions and the refunded versus no-refund completion outcome. No customer cancellation or additional statuses.

### H03 — Financial controls and reconciliation · Tasks 4, 7, 8

The staff prototype still needs substantial correction; do not copy its payment demo code.

- Use server-generated quotes with prior refunds, remaining product/tax availability, remaining order balance, and request ceiling. Support partial money refunds; reject invalid, negative, stale, excessive, and zero-money commands. Zero money uses explicit no-refund closure.
- Manual mode records externally paid money through a WooCommerce refund record. Require the exact confirmation: **I have already refunded this amount outside the payment gateway**.
- Keep gateway-confirmed and manual-recorded success messages distinct. Set Refunded only after confirmed success and linked WooCommerce refund ID.
- Restock is an explicit refund option; never automatic on completion or repeated when linking an existing refund.
- Unknown outcomes keep Received and block repeated gateway/manual payment commands until reconciliation. Check order/refund records and verify matching order, lines, amount/tax, mode, and financial outcome before linking a verified existing refund. Checking alone is not proof of success.
- Include unsupported gateway, stale quote, processing, known failure, unknown result, no match/mismatched existing refund, and authorized resolution states. No timer may fabricate a successful financial result.
- Keep locking, idempotency, capabilities and concurrency tests from the plan. Real payment/gateway behavior has not been tested in these designs.

### H04 — Evidence privacy and viewer · Tasks 5, 6, 7, 10

Photos are optional, up to three JPEG/PNG/WebP files, each no larger than the lower of 2 MiB and the host-adjusted limit, and no more than 20 megapixels. Enforce limits and authorization server-side.

Store outside the public document root and serve only to the owner/authorized staff. Unavailable storage disables photo uploads with useful setup guidance; it does not make photos mandatory or publish files.

Use selected-image source/alt, previews/removal, file-specific errors, loading/error states, previous/next position, keyboard controls, dialog focus trapping/Escape/restore. Review fixture SVGs are demonstrations, not customer photo-storage implementation.

### H05 — Shared fixture and visual tokens · Tasks 3, 6–11

Normalize all connected examples to this fixture when implementing demos/tests:

| Field | Value |
|---|---|
| Customer | Alex Morgan; alex.morgan@example.com |
| Order | #10482; March 24, 2026 at 10:14 |
| Return | RMA-2026-1042; submitted March 28, 2026 at 14:22 |
| Returned shirts | Relaxed Tailored Linen Shirt; Coastal Blue / M; LIN-BLU-M; 2 × $30 = $60 plus $6 recorded tax |
| Kept jeans | Straight-Leg Selvedge Jeans; Dark Indigo / 32x32; JEA-IND-32; $70 plus $7 recorded tax |
| Order totals | Products $130; tax $13; shipping $5; total $148 |
| Requested return | Both shirts only; reason Wrong size; maximum $66 subject to review |
| Merchant example | Acme Returns, 123 Market Street, Austin, TX 78701, United States |

Sample times use the configured site timezone, in 24-hour format. Store actual timestamps in UTC. Do not force all stores to UTC+06:00. The configured address remains merchant-owned data.

Use the authored token contract: primary #2563EB; hover #1D4ED8; canvas #F4F4F5; white surface; text #18181B; muted #52525B; border #D4D4D8; Inter/system fallback; 8px corners. Automatic Stitch palette roles currently conflict with this contract. WordPress host chrome and example store-theme chrome remain host context.

### H06 — Settings semantics · Task 3

Use the six defaults: Wrong size; Damaged/defective; Not as described; Changed my mind; Received wrong item; Other. Reasons apply to the entire request. Add/remove/reorder must have keyboard alternatives, and old requests retain their reason snapshot.

Use Processing/Completed eligibility options, a validated 1–365-day window, the two explicit date bases, plain configured merchant address, and bounded rich-text instructions. Do not import per-item reason wording, Markdown claims, prototype sample-address changes, or carrier/slip/barcode instructions.

### H07 — Notifications · Task 9

Implement all seven: merchant new request; customer submitted, approved, rejected, received, refunded, completed. Configure enable, merchant recipient where applicable, subject, heading, bounded body, and allowed placeholders through WooCommerce.

Add distinct gateway versus externally paid refunded messages and refunded versus no-refund completion messages in HTML/plain formats. Include sent/failed/disabled/resend states without repeating payments or workflow actions. Internal notes/private photo URLs never enter email content. Approval carries instructions only; rejection carries the required public reason.

### H08 — Policy, retention and uninstall · Task 10

Create one merchant-reviewable policy draft. Repeated generation reuses the existing linked draft/published page without overwriting or publishing. Provide an edit link. Policy copy uses actual settings, no fixed Alex/$66 example or invented processing promise.

Preserve the plan's proposed 180-day terminal evidence/notes retention with disable option. Cover photos, customer/staff notes and log payloads, protect open/unresolved returns, and retain only needed financial linkage. Preserve data on deactivation/uninstall by default; optional deletion affects plugin-owned data only. Link WordPress privacy tools and explain backup limitations.

### H09 — Responsive, accessible and complete states · Tasks 6, 7, 9, 11

The last browser run found mobile document widths of 502px for email settings, 430px for integration controls, and 529px for the earlier staff export at a 390px viewport. The last staff edit was not independently retested. The customer and settings exports fit the tested 1440/390 widths. These are targeted prototype checks, not a full accessibility audit.

Implement native collapsed admin navigation on narrow screens, readable queue cards/actions, wrapping forms and dialogs, and no page-level horizontal overflow. Do not copy a fixed 160px desktop sidebar into a 390px layout.

Complete selected/empty/no-results/error/permission/session/not-found/stale/duplicate/photo-unavailable/notification-failure variants, order-panel none/one/multiple returns, and product/variation exclusion inheritance. Add explicit field/icon names, linked errors, live announcements, keyboard controls, focus states, long translation/RTL and currency variants.

### H10 — Scope and connected journeys · Tasks 3–11

Do not implement labels, carrier QR/tracking/pickup, SMS/wallet/PDF/slips, store credit/bonuses/exchanges/warranty flows, warehouse/scanner/bay/inspection grading, analytics/CSV/staff-created requests/chat, bulk receive/refund, or custom statuses. Exclude those controls even if they remain in exported hidden markup, scripts or earlier Stitch frames.

Build and verify the six planned journeys: gateway refund completion; rejection; externally paid manual recording; close without refund; unknown outcome/reconciliation; policy draft/reuse. Implement PHP/WooCommerce templates with small progressive JavaScript as planned. Prototype JavaScript, Tailwind CDN imports, fabricated success events and sample host versions are not production architecture.

## Cleanup and provenance

The five IDs in [manifest.json](designs/manifest.json) are the selected references. Original and intermediate local files are consolidated into [the history archive](archive/2026-10-31-stitch-design-history.zip), with an [integrity record](archive/2026-10-31-stitch-design-history.json). Old unpacked drafts were removed from the active documentation tree.

The original Stitch project was deleted with confirmation. The replacement [Stitch project](https://stitch.withgoogle.com/projects/8776734224410825316) still retains superseded first-round frames because the available MCP tools do not delete individual screens. Use only manifest-selected IDs for future edits/generation; the active local handoff excludes those earlier frames. No additional design generation or project deletion was performed for this packaging task.

The [original review](2026-10-31-design-review.md) is historical evidence. Its old export paths are preserved inside the history ZIP rather than the active design directory.

## Next-session acceptance

Start Task 1 from the plan, with the baseline documents and selected visual references above. Keep existing implementation checkboxes unchecked until actual tests pass. Resolve H01–H10 in their mapped implementation tasks and include them in Task 11's acceptance evidence. No further Stitch generation is a prerequisite for implementing the plan correctly.

