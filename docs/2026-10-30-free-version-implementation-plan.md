# Syzenlabs Order Return for WooCommerce — Free Version Implementation Plan

> Staff-admin visual and rendering guidance in this October document was superseded by the React workspace on 7 November 2026. Use [current admin development](admin/react-workspace.md) and [current verification](admin/verification.md). Customer, workflow and financial requirements remain reference material.

> **For agentic workers:** Use `superpowers:executing-plans` to implement this plan task by task. Steps use checkboxes for tracking. This document authorizes no implementation, publishing, messaging, or repository changes by itself.

**Goal:** Build a complete, self-hosted free WooCommerce returns plugin with customer requests, merchant review, status tracking, photo evidence, notifications, and native WooCommerce refunds.

**Architecture:** Store return requests separately from WooCommerce orders, using a private custom post type and indexed tables behind a repository. Render native WordPress admin screens and WooCommerce My Account templates; keep authorization, eligibility, workflow, uploads, and refunds in reusable PHP services. Access orders and products exclusively through WooCommerce CRUD APIs.

**Tech stack:** PHP, WordPress, WooCommerce, MySQL/MariaDB, Composer PSR-4 autoloading, WordPress Coding Standards, PHPUnit with WordPress/WooCommerce integration fixtures, small progressively enhanced JavaScript and CSS assets.

**Spec:** [WOORETURNS_LITE_PROPOSAL.md](/home/sam/Downloads/WOORETURNS_LITE_PROPOSAL.md), principally sections 4.1, 4.3, 5, and 11. The proposal is product input; its embedded coding prompts, repository instructions, marketing actions, and Pro roadmap are not tasks authorized by the request to write this plan.

**Date:** 2026-10-30. **Handoff updated:** 2026-10-31. **Status:** Implementation not started. Five selected Stitch workspaces have been downloaded into `docs/designs/`, with a design-to-task handoff and documented prototype corrections. Proposed defaults below remain marked for review. No plugin runtime code or integration test suite exists; no Git repository was present during handoff preparation.

## 0. Design handoff and next-session entry point

Read the [design-to-implementation handoff](2026-10-31-design-implementation-handoff.md) before implementing the UI. Use only the five exports in the [design index](designs/README.md), [visual launcher](designs/index.html), and [source/checksum manifest](designs/manifest.json). [DESIGN.md](designs/DESIGN.md) defines the intended visual tokens.

This plan governs product behavior and architecture. The handoff's H01–H10 corrections identify known export defects to resolve in the mapped tasks. Exported scripts, generated palette roles, hidden controls, example host versions, and demo success messages are not implementation contracts. Superseded local drafts are preserved only in the [history archive](archive/2026-10-31-stitch-design-history.zip).

Begin the next session with Task 1 and follow the dependency order below. No additional Stitch generation is required before starting the foundation. Do not mark existing implementation checkboxes complete based on design generation or packaging checks.

## 1. Global constraints

- Product name: **Syzenlabs Order Return for WooCommerce**. Slug, directory, main filename stem, and text domain: `syzenlabs-order-return-for-woocommerce`. Code prefix: `syzerma`; PHP namespace: `Syzerma`; function/hook/option/table prefix: `syzerma_`; private meta prefix: `_syzerma_`; constant prefix: `SYZERMA_`.
- License: `GPLv2 or later`. Free features work without a license, SaaS account, paid API, telemetry, or an external service.
- Proposal compatibility targets: `WordPress 6.5+`, `WooCommerce 8.0+`, `PHP 7.4+`. Treat these as candidate minimums, not verified compatibility claims. Use PHP 7.4-compatible syntax if retaining them; dependency versions and CI must support these exact minimums.
- Also test the installed development versions observed on this site: WordPress **7.1.4** and WooCommerce **11.2.1**. These local headers do not establish the latest public releases. Recheck supported stable versions when implementation and release begin.
- Support both legacy order storage and HPOS, with synchronization disabled in the HPOS test environment. Declare compatibility only after both paths pass.
- Free scope is section 4.1 with the explicit conflict resolutions in section 2 below. Do not bundle inactive Pro implementations, Freemius, DomPDF, store-credit tables, or paid integrations.
- All mutations require POST, a valid action-specific nonce, and resource authorization. A nonce is not proof of ownership or permission.
- Never process a payment merely because a status field was changed. Refunds use a separate explicit command through `wc_create_refund()`.
- Retain plugin data on deactivation and, by default, uninstall. Any optional deletion removes only plugin-owned records/files; never WooCommerce orders or refunds.

## 2. Scope and proposed decisions

These are planning recommendations, not decisions the user has already approved. They resolve ambiguities so the plan can be estimated and reviewed.

| Proposal issue | Recommended Free behavior | Reason / effect |
|---|---|---|
| WooReturns Lite / `woorlite` working names | Use the target directory's Syzenlabs identity throughout | Keeps code, translations, documentation, and packaging consistent |
| Bulk approve/reject appears in Free and Pro | Include both in Free; require a shared rejection reason and report each result | Section 4.1 explicitly promises them |
| Free item selection versus Pro partial quantities | Customers select one or more order lines; each selected line requests **all remaining returnable units**. No quantity selector in Free | Preserves Free item selection and Pro's “return 1 of 3” distinction |
| Partial refund versus partial return | Admin may reduce the refund amount for selected return lines; this does not enable customer quantity selection | Preserves Free's per-item partial-refund promise |
| Delivery date is undefined | Default to order-created date, 30 days. Offer delivery-date mode only with a merchant-recorded delivery timestamp on the order | WooCommerce completion is not evidence of delivery; no silent fallback |
| Eligible order statuses omitted | Default to `completed`; allow merchant selection from `processing` and `completed` | Supports stores that fulfill before marking orders completed |
| Guest access unspecified | Initial portal supports logged-in customers whose user ID owns the order; guest returns use the store's support channel | Avoids adding an unrequested guest verification flow; no unauthenticated submission endpoint |
| Refund trigger conflicts between sections 5.4 and 5.5 | Approval sends instructions only; refund command is available after `received` | Avoids refunding before the merchant receives the goods |
| `refunded` versus `completed` ambiguous | Keep `refunded` visible; merchant explicitly closes it as `completed`. Allow `received → completed` with a required no-refund resolution | A workflow outcome must not imply a payment occurred |
| “Mark refunded” without payment | Create a WooCommerce **manual refund record** with `refund_payment=false`; require confirmation that money was handled outside the gateway | Keeps accounting synchronized without sending a payment |
| Shipping refund policy placed in Pro | Free refunds selected product totals and their taxes only; no shipping/fee refund controls | A fixed, documented Free rule; merchants handle exceptional shipping adjustments in WooCommerce |
| Customizable emails overlap with Pro | Free exposes enable, subject, heading, and bounded introduction/body copy plus normal theme template overrides | A visual HTML editor and arbitrary templates remain Pro |
| React UI is suggested throughout | Prefer PHP-rendered admin and account screens with small JS enhancements | Avoids two UI frameworks and a public data API for an initial CRUD workflow; scope remains the same |
| Media-library images assumed private | Use protected local photo storage outside the public document root, served only after authorization | Normal attachment URLs are not an access-control mechanism |
| Policy generator says “one click” | One click creates a **draft** page; show an edit/review link and prevent duplicate generation | Merchant controls publication and policy wording |

### Included Free features and task coverage

| Deliverable | Acceptance behavior | Tasks |
|---|---|---|
| Customer portal | My Account Returns list/detail, eligible order action, item selection, one reason per request, notes, confirmation | 3, 5, 6 |
| Photo evidence | Optional, up to three validated images per request, private viewing by owner and authorized staff | 5, 6 |
| Eligibility | Configurable window and start date; non-returnable products hidden and rejected by server validation | 3 |
| Merchant queue | Top-level Returns; All, Pending, Approved, Completed views; all six statuses available as filters | 7 |
| Return detail | Order link, customer and item snapshots, public timeline, private notes, photos, permitted actions | 4, 7 |
| Bulk actions | Approve/reject only, no bulk refund | 7 |
| Workflow and history | Six statuses, required rejection reason, approval instructions/address, actor and timestamp audit | 4 |
| Refunds | Original gateway or externally paid/manual record; per-line partial money refund; optional restock | 8 |
| Notifications | Merchant new-request email, customer acknowledgement and each status change, WC-branded templates | 9 |
| Settings | Reasons with add/remove/reorder, window, basis, instructions, address, uploads, email controls | 3, 9 |
| Return policy draft | Settings-based page generation with duplicate protection | 10 |
| Shipping quality | Translations, accessibility, privacy controls, HPOS, clean install/update/uninstall, distributable ZIP | 1–11 |

Excluded: quantity-level customer partial returns, per-item reasons, exchanges, store credit, restocking fees, automation rules, analytics/exports, customer chat, tracking-number entry, PDF slips, custom statuses, public REST API, WP-CLI commands, SMS/Slack, licensing, white-label, agency dashboard, subscription/deposit/gift-card integrations, and network-wide activation. Basic input limits and duplicate prevention remain Free security requirements. Never build shipping-label purchasing, separate payment integrations, fraud scoring, or warehouse management for this release.

### Architecture alternatives

1. **Recommended: private CPT + indexed tables; native PHP UI.** Close to the proposal's storage design and WordPress conventions. The tradeoff is coordinated persistence across posts and tables.
2. **React screens + private JSON transport.** Closer to the proposal's UI recommendation and suitable for a richer future dashboard, but adds build dependencies, duplicated form state, and a larger authorization surface without changing the initial workflow.
3. **Dedicated tables for all return data.** Better control over indexes and transactions at higher volume, but adds custom object/admin/privacy machinery before the first release.

Use option 1 for this draft. React can be reconsidered before implementation if it is a product requirement; do not maintain parallel PHP and React implementations.

## 3. Domain rules and interfaces

### Workflow

| Current status | Allowed action | New status / requirements |
|---|---|---|
| New request | Submit | `pending`; commit request, items, and submitted event together |
| `pending` | Approve | `approved`; snapshot current return instructions and address |
| `pending` | Reject | `rejected`; required customer-visible reason |
| `approved` | Mark received | `received`; optional staff note |
| `received` | Process gateway refund | `refunded` only after confirmed success and linked WC refund ID |
| `received` | Record externally paid refund | `refunded` after manual WC refund record; required payment-handled confirmation |
| `received` | Close without refund | `completed`; required customer-visible resolution, no refund record |
| `refunded` | Close return | `completed`; preserve financial outcome and linked refund ID |
| `rejected`, `completed` | None | Terminal; corrections are audited administrative follow-up, not an unrestricted status dropdown |

No transitions from `rejected` to `received`. Status changes never change the WC order's fulfillment status directly. A failure or uncertain gateway outcome leaves the business status `received` and displays a separate operation state to staff.

### Eligibility and reservations

- Resolve the order with `wc_get_order()`; compare its customer ID to the authenticated user ID. Never authorize with billing email alone.
- Validate the posted order-item IDs belong to that order and are product line items. Product/variation IDs, prices, tax rates, ownership, statuses, and quantities come from server-side order data.
- A variable product is returnable unless the parent or the purchased variation is marked non-returnable. Deleted products retain order snapshots; default them to ineligible for new requests with a clear message, while existing returns remain readable.
- Window: `now <= basis_timestamp + days × DAY_IN_SECONDS`, inclusive. Store UTC timestamps and display in the site's timezone. Days must be an integer from 1 to 365. No delivery timestamp means ineligible in delivery mode; a merchant must supply it.
- Remaining physical quantity equals ordered quantity minus already refunded quantities minus reservations not already represented by linked WC refund quantities. Account for WooCommerce's negative refunded quantity convention. Do not double-subtract the plugin's own refunds.
- Pending, approved, and received returns reserve quantities. Rejection releases them. Completed-without-refund consumes the physical return quantity permanently; linked refunds consume through WooCommerce. Retain that outcome separately from status.
- Lock by order while validating/reserving. Two simultaneous requests must not reserve the same unit. Duplicate request keys return the original result; a repeated click must not create another request or email.
- A monetary refund created with zero quantities reduces financial availability, not physical returned quantity. Recheck both limits independently before refunding.

### Service contracts

Names below are fixed contracts for this plan. Use PHPDoc for collection shapes and union return types so syntax remains PHP 7.4-compatible. `WP_Error` represents rejected commands; no public method returns raw SQL errors.

| Service | Contract |
|---|---|
| `Settings` | `get(): array`; `save(array $input): array\|WP_Error` |
| `Eligibility` | `evaluate(WC_Order $order, int $customer_id): EligibilityResult` containing `eligible`, `items` keyed by order-item ID with remaining quantities, `expires_at`, and reason codes |
| `ReturnRepository` | `create(CreateReturn $command): ReturnRequest\|WP_Error`; `find(int $id): ?ReturnRequest`; `query(ReturnQuery $query): ReturnPage`; `appendEvent(ReturnEvent $event): void` |
| `RequestService` | `submit(int $customer_id, array $input, array $files, string $key): ReturnRequest\|WP_Error`; owns locked validation and persistence |
| `Workflow` | `transition(int $return_id, string $target, int $actor_id, array $context, int $expected_version): ReturnRequest\|WP_Error`; rejects stale version or disallowed transition |
| `PhotoStorage` | `stage(array $files): array\|WP_Error`; `attach(int $return_id, array $staged): array\|WP_Error`; `stream(int $photo_id, int $viewer_id): void`; `delete(int $photo_id): void` |
| `RefundCalculator` | `quote(ReturnRequest $return, array $line_amounts): RefundQuote\|WP_Error`; quote has currency, line totals/tax amounts, total, quantities, and a source fingerprint |
| `RefundService` | `execute(int $return_id, RefundQuote $quote, string $mode, bool $restock, int $actor_id, string $key): RefundResult\|WP_Error`; modes `gateway` and `manual` |
| `OperationStore` | `begin(int $order_id, string $key, string $kind, array $payload): Operation\|WP_Error`; `finish(int $id, string $state, array $result): void`; states `running`, `succeeded`, `failed`, `uncertain` |
| `OrderLock` | `acquire(int $order_id): LockHandle\|WP_Error`; `release(LockHandle $lock): void`; shared by submission, workflow, and refund commands |
| `Notifications` | `dispatch(ReturnEvent $event): void`; persisted event ID is the deduplication key |
| `PolicyGenerator` | `generate(int $actor_id): int\|WP_Error`; returns an existing linked draft/page ID on repeat |

Value objects live under `src/Domain/`; avoid passing full internal objects straight into templates. Construct separate public and staff view models so internal notes cannot leak through a generic serializer.

## 4. Persistence design

### Private return post type

Register `syzerma_return` with no public queries, public REST exposure, archives, search visibility, or generic post editor. Staff use the plugin's custom screens. Set `post_author` to the owning customer and store customer notes in `post_content` as plain text. Generate the display ID as `RMA-{creation year}-{post ID}`; it is an identifier, never a secret.

Use prefixed post statuses `syzerma_pending`, `syzerma_approved`, `syzerma_rejected`, `syzerma_received`, `syzerma_refunded`, `syzerma_completed`; map them to the public names. Prefixes avoid collisions with core's `pending` status.

Meta: order ID, currency, reason ID and label snapshot, minimal customer/item display snapshots, rejection/resolution text, instructions/address snapshot, linked refund ID, refund mode, physical resolution, optimistic version, created/updated UTC timestamps, and private photo metadata. Use WC CRUD for all **order** meta, including `_syzerma_delivered_at`; post meta APIs here apply only to plugin-owned returns.

### Custom tables

Use `$wpdb->prefix`, `get_charset_collate()`, versioned `dbDelta()` migrations, prepared statements, and InnoDB. Do not assume a `wp_` prefix or add foreign keys to WC's internal storage tables.

| Table | Required fields and indexes |
|---|---|
| `{prefix}syzerma_items` | `id`, `return_id`, `order_id`, `order_item_id`, product/variation IDs, quantity, name/SKU snapshots, quoted/refunded decimal totals, tax map; unique `(return_id, order_item_id)`, indexes `(order_id, order_item_id)` and `return_id` |
| `{prefix}syzerma_log` | `id`, `return_id`, unique `event_key`, event type, from/to status, actor type/ID, visibility (`customer`/`internal`), sanitized note, structured bounded payload, UTC date; index `(return_id, id)` |
| `{prefix}syzerma_operations` | `id`, `order_id`, `return_id` nullable during submission, unique idempotency key, kind, state, nullable unique active-order lock key, input fingerprint, WC refund ID, bounded result/error, UTC timestamps; indexes `(return_id, id)` and `(state, updated_at)` |

The third table is a deliberate addition for duplicate prevention and recovery, not the proposal's Pro credit table. Reuse completed operations for replay results but not for new commands; a unique active-order key serializes plugin commands. Release it on confirmed terminal outcomes. An expired or crashed refund operation becomes `uncertain` and retains its lock until reconciliation; never automatically retry money movement. Nonfinancial command recovery can release a lock only after verifying/rolling back its persisted effects.

Use `DECIMAL(26,8)` for stored monetary components and currency-aware decimal arithmetic/rounding; `DECIMAL(10,2)` is too restrictive for all supported currencies. Preserve tax rate IDs, including zero-rate entries. Store item snapshots because catalog data can change.

Return + items + initial log + operation outcome must commit consistently. Require transactional support for involved tables, roll back failed local writes, clean orphaned staged files, and invalidate affected WP object caches. Do not hold a database transaction open across a gateway request or email send. Treat refunding as a recoverable operation, not an atomic cross-system transaction.

Install defaults without overwriting existing settings. Store schema version only after successful migrations; show a staff-visible failure and disable mutations if migration prerequisites fail. Deactivation removes scheduled work and flushes endpoint rules once, without deleting data.

## 5. Files to create

All paths below are relative to `syzenlabs-order-return-for-woocommerce/` and describe future files.

```text
syzenlabs-order-return-for-woocommerce.php   Plugin header, dependency guard, bootstrap
uninstall.php                              Optional plugin-owned cleanup only
composer.json / composer.lock              Autoloading and pinned dev tools
phpunit.xml.dist / phpcs.xml.dist           Test and coding-standard configuration
.gitignore / .distignore                   Local/dependency and ZIP exclusions
readme.txt / LICENSE.txt                   Distribution metadata and license
src/
  Plugin.php / Installer.php               Hooks, activation, migrations, deactivation
  Domain/                                 ReturnRequest, CreateReturn, ReturnQuery,
                                          ReturnPage, ReturnEvent, EligibilityResult,
                                          RefundQuote, RefundResult, Operation, LockHandle
  Storage/                                ReturnRepository, OperationStore, OrderLock
  Settings/                               Settings, Reasons, PolicyGenerator
  Returns/                                Eligibility, RequestService, Workflow
  Refunds/                                RefundCalculator, RefundService, Reconciler
  Photos/PhotoStorage.php                  Validation, protected storage and streaming
  Admin/                                  Menu, Queue, Detail, SettingsPage,
                                          ProductEligibility, OrderPanel, Actions
  Frontend/                               AccountEndpoint, OrderAction, Form, Actions
  Notifications/                          Notifications and WC_Email subclasses
  Privacy/Privacy.php                      Exporter, eraser, disclosure and retention
templates/
  myaccount/                              returns-list.php, return-form.php, return-detail.php
  admin/                                  return-detail.php, settings.php
  emails/                                 return-requested.php, return-status.php,
                                          plain/return-requested.php, plain/return-status.php
  policy/return-policy.php                 Draft policy text based on current settings
assets/css/                               admin.css, frontend.css
assets/js/                                admin.js, frontend.js
languages/                                Translation template
tests/
  bootstrap.php / Fixtures/                Isolated WP/WC database and test gateways
  Integration/                            Tests named in tasks below
  e2e/                                    Browser acceptance scenarios
docs/                                     This plan, setup, test matrix, release checklist
```

Use one class per PHP file within the listed directories. Theme overrides use `woocommerce/syzenlabs-order-return/` with documented template versions. Load assets only on plugin screens/endpoints. No custom JS build pipeline is required for the recommended UI; if bundling is introduced, include source, lockfile, reproducible build instructions, and built assets in the ZIP.

## 6. Review focus

1. **Cross-customer access:** changing a return/order/photo ID must never reveal another customer's data, including cached responses. Tasks 5–7 own these tests.
2. **Concurrent and repeated actions:** two requests or staff clicks must not duplicate reservations, refunds, restocking, or normal notification dispatch. Tasks 2, 4, 8, 9 own these tests.
3. **Historical financial data:** discounted lines, multiple tax rates, zero/three-decimal currencies, and external partial refunds must use order-time values and remaining limits. Tasks 3 and 8 own these tests.
4. **Failure after a gateway call:** a timeout or crash must remain unresolved until reconciled; changing status or retrying cannot send money again. Task 8 owns these tests.
5. **Changing store context:** delivery date absent, product deleted, reason retired, HPOS switched, translation changed, or private storage unavailable must produce clear behavior and retain old records. Tasks 1–3, 5, 9–11 own these tests.

## 7. Implementation tasks

Run all commands below from the plugin root, **when implementation is authorized**. First establish isolated test databases and a compatible local PHP/WP runtime; never run destructive fixture resets against the existing Local site's database. Configure `composer test -- --filter ClassName` as a PHPUnit wrapper, `composer lint` for PHP syntax and WPCS, and `composer test` for the full suite in Task 1. Red failures should be assertion failures once the harness loads, not missing dependencies. Record tool/runtime blockers honestly.

Each task follows test → observed failure → implementation → observed pass. Create a separate commit after its checks pass if a repository has been initialized during implementation; this planning task does not initialize or commit one.

### Task 1: Bootstrap, compatibility guards, and isolated test harness

**Design connection:** [Handoff entry point](2026-10-31-design-implementation-handoff.md#start-here) and [visual tokens](designs/DESIGN.md); this task establishes the runtime/test foundation, not the prototype JavaScript.

**Files:** Main plugin file; `src/Plugin.php`, `src/Installer.php`; Composer/test/lint configurations; `tests/bootstrap.php`, `tests/Fixtures/`; `tests/Integration/BootstrapTest.php`; `docs/development.md`.

**Interfaces:** Produces `Plugin::boot(): void`, `Installer::activate(): void`, `Installer::upgrade(): void`, `Installer::deactivate(): void`; establishes the value-object and service autoloading convention in section 3.

- [ ] Create fixtures and `BootstrapTest`: missing/incompatible WC disables functionality without a fatal error; valid WC registers hooks once; activation does not modify orders. Add a supported-version CI matrix and a disposable DB guard.
- [ ] Run `composer test -- --filter BootstrapTest`; observe the missing bootstrap/guard assertions fail after the harness successfully loads.
- [ ] Implement plugin headers, `Requires Plugins: woocommerce`, runtime guards, prefixed constants, PSR-4 loading, translation loading, and activation/deactivation entry points. Composer is a development/release tool; the uploaded ZIP must work without a host-side Composer install.
- [ ] Run `composer test -- --filter BootstrapTest` and `composer lint`; require zero failures. Verify the minimum-version combinations in isolated environments; revise advertised floors before proceeding if dependencies cannot support them.
- [ ] Record environment setup and commit this deliverable when Git exists.

### Task 2: Return persistence, migrations, and order-scoped operations

**Design connection:** [H01/H03](2026-10-31-design-implementation-handoff.md#h03--financial-controls-and-reconciliation--tasks-4-7-8); implement persistence, operation state, and locks from this plan rather than generated UI data.

**Files:** `src/Domain/*.php`, `src/Storage/{ReturnRepository,OperationStore,OrderLock}.php`, `src/Installer.php`; `tests/Integration/PersistenceTest.php`, `tests/Integration/ConcurrencyTest.php`.

**Interfaces:** Produces repository, operation, and lock contracts in section 3. Value objects expose validated immutable data via getters; `ReturnRequest` includes ID, order/customer IDs, status, version, items, resolution, and linked refund ID.

- [ ] Add tests: activation twice creates one schema/default set; custom prefixes work; duplicate `(return,item)` and command keys fail safely; interrupted writes leave no visible half-request; two DB connections competing for the same order cannot both reserve it.
- [ ] Run `composer test -- --filter 'PersistenceTest|ConcurrencyTest'`; observe failures for unimplemented storage behavior.
- [ ] Implement the private CPT/status registration, three versioned tables, prepared queries, transaction/cache handling, operation replay, unique active-order locks, and failure recovery defined in section 4. Register no public post routes or REST exposure.
- [ ] Repeat the filtered tests and lint; require PASS, including nondefault prefix and parallel-connection assertions. Inspect a simulated migration failure: mutations are disabled and schema version is not advanced.
- [ ] Commit the persistence deliverable when Git exists.

### Task 3: Store settings, product rules, and eligibility engine

**Design connection:** [Settings](designs/settings/code.html), [product/order controls](designs/integration-handoff/code.html), and handoff H02/H05/H06. Correct delivery-date fallback, reason semantics, fixture drift, and inherited exclusions.

**Files:** `src/Settings/{Settings,Reasons}.php`, `src/Returns/Eligibility.php`, `src/Admin/{SettingsPage,ProductEligibility,OrderPanel}.php`; `tests/Integration/EligibilityTest.php`, `tests/Integration/SettingsTest.php`.

**Interfaces:** Consumes the repository and locks; produces `Settings::get/save()` and `Eligibility::evaluate()` from section 3. Product rule meta: `_syzerma_not_returnable`; order delivery meta: `_syzerma_delivered_at` via WC CRUD.

- [ ] Add tests: exact 30-day boundary succeeds and one second later fails; missing delivery date fails only in delivery mode; foreign/customerless/unpaid/cancelled orders fail; parent or variation exclusion applies; forged order-item IDs fail; reservations and WC refunds are counted once; deleted product blocks a new request.
- [ ] Add settings tests: reject 0, 366, fractional and malformed window values; preserve retired reason labels in existing returns; preserve defaults on upgrade. Default reasons: Wrong size, Damaged/defective, Not as described, Changed my mind, Received wrong item, Other.
- [ ] Run `composer test -- --filter 'EligibilityTest|SettingsTest'` and observe failing assertions.
- [ ] Implement the eligibility rules and settings UI, including delivery timestamp entry, rich-text instructions sanitized with an explicit HTML allowlist, plain-text address, reason add/remove/reorder, eligible statuses, upload toggle, and notification settings links.
- [ ] Rerun filtered tests and lint; verify variation editing and both WC order edit screens manually. Commit when Git exists.

### Task 4: Workflow, audit events, and internal notes

**Design connection:** [Staff detail/dialogs](designs/staff-workspace/code.html), [customer status detail](designs/customer-portal/code.html), and handoff H01/H02/H03. Preserve the exact six-status workflow and required public resolutions.

**Files:** `src/Returns/Workflow.php`, `src/Storage/ReturnRepository.php`; `tests/Integration/WorkflowTest.php`.

**Interfaces:** Consumes repository/lock contracts; produces `Workflow::transition()` and persisted `ReturnEvent` records. Actions must check the current version inside the order lock.

- [ ] Write table-driven tests for every allowed/disallowed transition; rejection without a reason fails; stale version fails; duplicate approval creates one event; approval snapshots instructions; close-without-refund preserves consumed quantities and records a resolution.
- [ ] Run `composer test -- --filter WorkflowTest` and observe the missing workflow assertions fail.
- [ ] Implement the section 3 transition matrix, atomic status/log updates, actor and timestamp recording, note visibility, and post-commit event delivery. Only `RefundService` may perform the financial transition to `refunded`; a generic status POST cannot bypass it.
- [ ] Rerun WorkflowTest and lint; verify approval sends no gateway call and private notes never enter public view models. Commit when Git exists.

### Task 5: Validated private photo evidence

**Design connection:** [Customer photo UI](designs/customer-portal/code.html), [photo settings](designs/settings/code.html), and handoff H04. Prototype image fixtures do not implement protected upload/storage authorization.

**Files:** `src/Photos/PhotoStorage.php`, `src/Frontend/Actions.php`, `src/Admin/Actions.php`; `tests/Integration/PhotoStorageTest.php`.

**Interfaces:** Produces `PhotoStorage::stage/attach/stream/delete()` from section 3; storage identifiers are generated server-side and never accepted as filesystem paths from requests.

- [ ] Add tests: accept three valid JPEG/PNG/WebP images; reject a fourth, SVG, disguised scripts, malformed images, files over 2 MiB each, and images over 20 megapixels. Enforce the lower host limit and aggregate request limits before expensive decoding.
- [ ] Add access tests: owner and staff can view; another customer and anonymous caller cannot; traversal/symlinks fail; direct public URLs cannot retrieve bytes; a failed request cleans staged files; unavailable private storage leaves the return workflow usable without uploads.
- [ ] Run `composer test -- --filter PhotoStorageTest`; observe failed validation/access assertions.
- [ ] Implement MIME/content checks, bounded image decoding/re-encoding through WP image APIs, random filenames, removal of unnecessary metadata, staged-file cleanup, and authenticated streaming with private/no-store and nosniff headers. Do not expose public attachment URLs or embed image bytes in email.
- [ ] Prefer a writable directory outside the actual configured public document root. Provide `SYZERMA_PRIVATE_UPLOAD_DIR` for host configuration. If safe storage cannot be verified, disable uploads and show a specific setup notice; never fall back silently to public uploads. Verify document-root configuration rather than assuming `ABSPATH` always equals it.
- [ ] Rerun tests and lint; verify private retrieval and storage configuration on both Apache and Nginx fixtures. Commit when Git exists.

### Task 6: Customer request submission and My Account portal

**Design connection:** [Customer portal](designs/customer-portal/code.html) and handoff H02/H04/H05/H09. Implement whole remaining lines, request-level reason/notes/photos, Pending confirmation, owner-only details and responsive account views.

**Files:** `src/Returns/RequestService.php`, `src/Frontend/{AccountEndpoint,OrderAction,Form,Actions}.php`, account templates, frontend assets; `tests/Integration/CustomerPortalTest.php`, `tests/e2e/customer-return.spec.js`.

**Interfaces:** Consumes eligibility, photo, repository, operation, and workflow services; produces `RequestService::submit()` from section 3 and the authenticated `/my-account/returns/` endpoint.

- [ ] Add tests: eligible order action appears; ineligible action is absent; selecting two lines reserves all remaining units; a posted partial quantity is rejected; customer input cannot override prices/status/owner. Reject missing nonce, empty selection, inactive reason, and notes over 5,000 characters.
- [ ] Test replay and concurrency, forged return/order/photo IDs, logged-out access, pagination ownership, and internal-note exclusion from all HTML and JSON responses.
- [ ] Run `composer test -- --filter CustomerPortalTest`; observe failing portal/submission assertions.
- [ ] Implement the order action via `woocommerce_my_account_my_orders_actions`, account menu filter and endpoint, multipart POST handler, confirmation redirect, list/detail screens, per-request CSRF and idempotency fields, and clear validation feedback. No `nopriv` submit handler. Complete database/file staging before post-commit notifications.
- [ ] Rerun integration tests. Add keyboard/mobile browser checks for form errors, file controls, pagination, readable empty states, and successful confirmation; verify list/detail still work without JS. Flush endpoint rules only on activation/deactivation, never every request. Commit when Git exists.

### Task 7: Merchant queue, return details, and bulk decisions

**Design connection:** [Staff workspace](designs/staff-workspace/code.html), [order panel](designs/integration-handoff/code.html), and handoff H01/H03/H09. Complete missing states and native narrow-admin layout; exclude prototype scope additions.

**Files:** `src/Admin/{Menu,Queue,Detail,Actions,OrderPanel}.php`, admin templates/assets; `tests/Integration/AdminQueueTest.php`, `tests/e2e/admin-return.spec.js`.

**Interfaces:** Consumes repository queries and `Workflow::transition()`; produces paginated staff views and single/bulk POST action adapters. No controller writes statuses or refunds directly.

- [ ] Test authorized staff versus subscriber/anonymous access; sortable paginated queue; status/order/customer filters; escaped search; public versus internal notes; WC order links from `$order->get_edit_order_url()` in both storage modes.
- [ ] Test bulk rejection requires a reason; mixed-state selection produces individual results; stale actions fail safely; the bulk action allowlist excludes refunds. Restrict note content to 5,000 characters.
- [ ] Run `composer test -- --filter AdminQueueTest` and observe failing assertions.
- [ ] Implement a `WP_List_Table` queue and section 2 menu/views. Show linked order, customer snapshots, requested items/quantities, reason/notes, protected photos, timeline, internal notes, instructions, operation state, and only valid next actions. Use `manage_woocommerce` for queue/settings/workflow and additionally `edit_shop_order` on the linked order for refund commands.
- [ ] Rerun tests/lint and browser checks for keyboard actions, bulk feedback, filters, empty/error states, and limited staff permissions. Commit when Git exists.

### Task 8: Native refunds, partial money amounts, and recovery

**Design connection:** [Refund/reconciliation layout](designs/staff-workspace/code.html) and [mandatory H03 corrections](2026-10-31-design-implementation-handoff.md#h03--financial-controls-and-reconciliation--tasks-4-7-8). The exported payment demo is not safe production logic or passing refund evidence.

**Files:** `src/Refunds/{RefundCalculator,RefundService,Reconciler}.php`, admin refund panel/actions; `tests/Fixtures/TestGateway.php`, `tests/Integration/RefundTest.php`, `tests/Integration/RefundRecoveryTest.php`.

**Interfaces:** Consumes persisted returns/items, locks and operations; produces `RefundQuote` and `RefundService::execute()` from section 3. Quotes are server-generated; confirm against a fresh source fingerprint before execution.

- [ ] Add calculator tests for discounted historical totals, tax-inclusive/exclusive orders, multiple tax-rate IDs, zero tax, zero/three-decimal currencies, prior line/amount-only refunds, free items, and changed catalog prices. A deleted catalog product must not stop refunding an existing valid return.
- [ ] Assert every line total/tax is nonnegative and within its remaining order-time amount; summed total fits remaining order refundable balance. Admin enters each selected line's tax-exclusive refund amount, prefilled to its remaining paid amount; allocate historical remaining taxes proportionally, with currency/tax rounding and no current-tax recalculation. Zero-money resolutions use close-without-refund, not a payment call.
- [ ] Add gateway tests: `gateway` sends `refund_payment=true`; `manual` sends false and still creates a WC refund; unsupported automatic gateway offers manual mode; approval sends nothing; failed refunds do not mark refunded; duplicate requests return the linked result; restock happens once only when explicitly selected.
- [ ] Add recovery tests: successful gateway then local finalization failure; timeout with unknown payment result; concurrent plugin commands; a direct WooCommerce refund between preview and execution; direct refund deletion; unrelated order refund does not arbitrarily complete an RMA.
- [ ] Run `composer test -- --filter 'RefundTest|RefundRecoveryTest'`; observe failures before implementing the financial services.
- [ ] Implement explicit refund preview/confirmation and `wc_create_refund()` with amount, order ID, selected line quantities, line totals/taxes, and restock flag. Persist operation identity **before** the external call and attach return/operation IDs to the WC refund through `woocommerce_create_refund` before its first save. Then record the resulting WC refund ID and transition through the protected workflow path.
- [ ] Listen to WC refund-created/deleted events for reconciliation. Match exact operation metadata first. Unlinked external refunds invalidate quotes and show a review notice; offer an explicit staff link only after verifying order/line coverage and remaining amounts. Never infer a gateway payment solely from a manual refund record.
- [ ] On known failure report the error safely. On timeout/crash after a possible gateway call, set `uncertain`, block retries and related refunds, and show a reconciliation action that checks existing records and requires staff confirmation of gateway outcome. WooCommerce does not provide a universal gateway idempotency guarantee; never promise exactly-once external payment.
- [ ] Rerun both suites and lint. Document that plugin locks cannot serialize unrelated WooCommerce/plugin/gateway refund writers; revalidate immediately before calling WC and require merchant review of conflicts. Verify sandbox automatic and manual refunds, stock/tax totals, and duplicate clicks. Commit when Git exists.

### Task 9: WooCommerce emails and customer communication log

**Design connection:** [Email workspace](designs/emails/code.html), [notification settings](designs/settings/code.html), and handoff H07/H09. Implement all seven HTML/plain messages, both refund modes, resolution variants and delivery/resend states.

**Files:** `src/Notifications/Notifications.php`, WC_Email subclasses for requested/approved/rejected/received/refunded/completed events; HTML/plain templates; `tests/Integration/NotificationTest.php`.

**Interfaces:** Consumes committed `ReturnEvent` IDs; produces `Notifications::dispatch()`. Email setting IDs are prefixed `syzerma_`; template variables are allowlisted public fields.

- [ ] Test merchant new request and customer acknowledgement; one customer email for each permitted status change including completed; recipients, disabled toggles, subject/heading/body substitution, HTML/plain rendering, translations, and instruction/rejection visibility. Assert internal notes and private photo URLs are absent.
- [ ] Test duplicate event delivery does not send a second normal notification; mail failure does not roll back a valid request/refund and appears in the staff log. A delivery success means accepted by the mail layer, not proof it reached the inbox.
- [ ] Run `composer test -- --filter NotificationTest`; observe failing notification assertions.
- [ ] Register email classes with `woocommerce_email_classes`, expose safe WC email settings, and dispatch after committed events with a persisted delivery claim/result. Do not automatically resend after an ambiguous worker crash; offer a logged manual resend. Reuse WC branding/layout and link customers to the authenticated return view.
- [ ] Rerun tests and lint; render both formats with long translated content, retired reason snapshots, and theme overrides. Document interaction with WooCommerce's own refund email so two differently purposed messages are understood. Commit when Git exists.

### Task 10: Policy generation, privacy, retention, and lifecycle

**Design connection:** [Policy/privacy settings](designs/settings/code.html) and handoff H04/H08. Preserve existing policy pages, open returns and WooCommerce records; implement configured terminal evidence/notes cleanup.

**Files:** `src/Settings/PolicyGenerator.php`, `templates/policy/return-policy.php`, `src/Privacy/Privacy.php`, `uninstall.php`, installer cleanup hooks; `tests/Integration/PolicyTest.php`, `tests/Integration/PrivacyLifecycleTest.php`; user documentation.

**Interfaces:** Produces `PolicyGenerator::generate()` plus WordPress personal-data exporter/eraser callbacks and bounded scheduled cleanup. Consumes repository and photo cleanup methods; never deletes linked WC financial records.

- [ ] Test generation creates a draft with settings-derived window, instructions/address and contact placeholders; repeat returns the linked page; existing edited content is not overwritten. Explain the draft is merchant-editable operational text and makes no jurisdiction-specific compliance claim.
- [ ] Test an export finds requests, notes, logs, and photo references for the verified requester without exposing another customer's records or private staff notes. Test erasure/anonymization, open-return handling, file cleanup, deactivation preservation, uninstall defaults, and optional plugin-only deletion.
- [ ] Run `composer test -- --filter 'PolicyTest|PrivacyLifecycleTest'`; observe the missing policy/privacy assertions fail.
- [ ] Implement privacy disclosure and tools; retain minimal financial linkage where required by store policy. Proposed terminal-return evidence/notes retention: 180 days, configurable or disabled by the merchant; do not auto-delete open returns. Clean staged orphan files after 24 hours. Keep public customer notes separate from staff notes, and apply retention/anonymization to both plus log payloads.
- [ ] Document stored fields and purposes, local storage, retention settings, administrator erasure outcomes, and backup responsibility. Scheduled erasure cannot promise deletion from hosting backups; document how a restore re-applies erasure requests. Erasure must not remove WooCommerce accounting records.
- [ ] Rerun tests and lint; inspect dry-run cleanup output and confirm only marked plugin-owned files below the configured storage root can be removed. Commit when Git exists.

### Task 11: Compatibility, accessibility, packaging, and release readiness

**Design connection:** [All five selected exports](designs/README.md) and handoff H05/H09/H10. Resolve remaining prototype gaps and record actual compatibility, accessibility, mobile and journey evidence.

**Files:** `readme.txt`, `LICENSE.txt`, `.distignore`, translation template, `docs/{test-matrix,release-checklist,user-guide}.md`, browser scenarios and CI configuration selected during implementation.

**Interfaces:** Consumes all completed deliverables; produces an installable Free ZIP plus a completed evidence-backed release checklist. Publishing is a separate action.

- [ ] Run `composer test` and `composer lint`; require zero failures. For dependencies present, run `composer audit`; if npm tooling was introduced, run its lockfile-based audit/build too. Triage reachable findings and record remaining limits; do not claim audits ran when tools are absent.
- [ ] Run end-to-end scenarios: submit → approve → received → gateway refund → completed; reject with reason; manual refund; close without refund; failed/uncertain refund; repeated submission/refund; foreign-resource access; private photo retrieval; policy generation.
- [ ] Repeat integration flows with legacy storage and HPOS without synchronization, fresh install and upgrade, custom DB prefix, minimum supported versions and current stable supported versions verified at release. Include PHP 8.2+ environments as available; never claim unsupported matrix cells passed.
- [ ] Check Storefront, Astra, Kadence, Blocksy, GeneratePress and a block theme where My Account uses the WC account shortcode; document any unsupported account implementation. Check classic/block checkout coexistence, mobile widths, keyboard/focus flow, labeled fields, error summaries, text contrast, screen-reader status updates, and RTL/translation behavior.
- [ ] Test two-customer/two-staff races and a realistic paginated fixture (10,000 returns): query bounded pages, inspect index usage, and verify no full-history load or N+1 order reads in the queue.
- [ ] Produce the POT, WC email/template override guide, photo-hosting setup instructions, support/gateway FAQ, HPOS/version evidence, screenshots and correctly sized original branding assets. Run Plugin Check on the extracted candidate; record results and resolve blocking findings.
- [ ] Build an allowlisted ZIP containing the exact plugin directory, runtime autoloader/dependencies, templates/assets, translations, readme and license. Exclude tests, local config, private photos, fixtures, development-only dependencies and `node_modules`. Install the ZIP on a clean site without Composer/Node and rerun the main customer/admin/manual-refund smoke flow.
- [ ] Review header/readme versions, license notices, source/build availability, external requests and privacy statements against current directory guidelines. Commit verified release preparation when Git exists. Stop at a reviewable local artifact; this plan does not schedule a launch or submit the plugin.

## 8. Suggested delivery schedule

The proposal's 6–8 part-time weeks is an aspiration; concurrency, private uploads, currency/tax coverage, and gateway recovery can extend it. Estimate again after Tasks 1–3 using actual capacity and verified compatibility requirements.

| Milestone | Tasks | Indicative order | Exit gate |
|---|---|---|---|
| Foundation | 1–3 | Weeks 1–2 | Reliable install/storage/settings and eligibility tests |
| Request-to-review workflow | 4–7 | Weeks 3–4 | Customer creates a private request; staff approves/rejects/receives it |
| Financial completion | 8 | Weeks 5–6 | Manual and supported gateway refunds pass recovery and duplicate-action checks |
| Communication and operations | 9–10 | Weeks 6–7 | Emails, policy draft, retention and privacy/lifecycle work |
| Release candidate | 11 | Week 8+, contingent on evidence | Extracted ZIP passes agreed test matrix and review checks |

Dependency order: 1 → 2 → 3 → 4 → 5 → 6 → 7 → 8 → 9 → 10 → 11. Do not prioritize interface polish over refund and authorization correctness. No Pro work is on the Free critical path.

## 9. Definition of done

- [ ] Every included feature in section 2 maps to implemented tasks and passing acceptance evidence.
- [ ] A customer can submit and track their own return, while staff can approve/reject/receive/resolve it with an auditable history.
- [ ] No unauthorized customer/order/photo access, duplicate physical reservations, or repeated plugin-triggered refunds in the tested concurrency cases.
- [ ] A genuine WC refund record, mode, amount/taxes and linked return agree; uncertain external payments block retries until resolved.
- [ ] Up to three private images work on supported hosting configurations; unavailable private storage produces an actionable notice and does not silently publish evidence.
- [ ] Emails use WooCommerce branding/settings, keep internal content private, and communicate the correct resolution.
- [ ] Policy generation creates a reviewable draft; settings, translations, accessibility, retention and lifecycle behaviors are documented.
- [ ] Minimum/current compatibility claims and HPOS declaration are supported by executed checks, including installation of the extracted release ZIP.
- [ ] Free release contains no Pro-only implementations, license requirement, unsolicited tracking, or paid-service dependency.

## 10. Evidence and reference notes

The original proposal supplies scope and working architecture, but its competitor/pricing/legal statements and revenue estimates are not prerequisites or claims made by this plan.

- **Order-storage compatibility:** WooCommerce recommends its order CRUD APIs to support both storage systems; this plan keeps return CPT access separate from order access. See the [HPOS extension recipe book](https://developer.woocommerce.com/docs/features/orders/high-performance-order-storage/recipe-book/).
- **Refund API:** The API exposes `refund_payment`, `restock_items`, line quantities, totals and taxes; its existence does not guarantee every gateway supports automatic refunds or idempotency. See the [WooCommerce order/refund function reference](https://woocommerce.github.io/code-reference/files/woocommerce-includes-wc-order-functions.html). Local source inspected: WooCommerce 11.2.1 `includes/wc-order-functions.php` and `includes/class-wc-order.php`.
- **Distribution:** Recheck licensing, source availability, user consent, complete functionality, and naming against the [WordPress.org Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/) when preparing the candidate.

This planning task verifies the document against the proposal and observed directory/source state. It does not establish that a plugin build, test suite, gateway, or compatibility matrix currently passes.
