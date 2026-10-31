# SDD ledger — plan: docs/2026-10-30-free-version-implementation-plan.md

Branch: master (user explicitly requested master during setup). Baseline: b91b779. Started: 2026-10-31.

Execution authority: user requested the full plan, H01–H10, tests, commits and local ZIP; no publishing or live-site mutations.

## Decisions and interface pre-flight

- Ruling: work in the requested dedicated plugin directory on a new feature branch — repository contains documentation only and the user explicitly chose this destination — a separate worktree would require copying runtime code back for LocalWP integration.
- Ruling: retain this ledger in tracked docs/progress.md and link the skill workspace ledger to it — the user requires persistent progress beyond scratch cleanup — extra documentation in Git only.
- Ruling: adopt the plan's proposed Free defaults as implementation defaults — user authorized implementation governed by that plan and routine choices — merchants may change documented settings.
- Tasks 1→2–11: PSR-4 Syzerma, PHP 7.4 syntax, no host Composer requirement; no interface conflicts.
- Tasks 2→3–10: immutable domain getters, private CPT, repository queries, shared order locks and operation claims; all mutations fail closed without transactional tables. No conflicting consumers.
- Tasks 3→4/6/8/10: order-time values and whole remaining lines; delivery requires explicit timestamp, retired reason labels remain snapshots.
- Tasks 4→6–9: six statuses, financial transition inaccessible to generic workflow; events dispatch after commit only.
- Tasks 5→6/7/10: random protected file identifiers and authorization, no public attachment URLs.
- Tasks 6/7→8: POST/nonces/capabilities/ownership stay in adapters and service authorization; quote is regenerated and fingerprint checked.
- Tasks 8→9/10: uncertain outcomes preserve Received and block related commands; notifications/privacy cannot clear payment holds.
- Tasks 9/10→11: delivery claims, terminal retention, policy draft reuse; packaging excludes tests/design prototypes/private state.

## Tasks

1. Complete; see task evidence and commit range below.
2. Complete; see task evidence and commit range below.
3. Complete; see task evidence and commit range below.
4. Complete; see task evidence and commit range below.
5. Complete; see task evidence and commit range below.
6. Complete; see task evidence and commit range below.
7. Complete; see task evidence and commit range below.
8. Complete; see task evidence and commit range below.
9. Complete; see task evidence and commit range below.
10. Complete; see task evidence and commit range below.
11. Complete: implementation, final review fixes, runtime/browser verification and installable ZIP.

- Ruling: continue directly on master — latest user instruction overrides the earlier feature-branch request — implementation commits will be on master; baseline documentation remains recoverable.

### Task 1 evidence

- Dependency install succeeded: Composer 2.8.6, PHPUnit 9.6, WPCS and PHPCS, PHP platform 7.4.33 (locked dependencies).
- Local service was stopped; started through Local's authenticated startSite control. Created only syzerma_test_legacy / syzerma_test_hpos and a separate WordPress filesystem/config. No existing site activation/configuration changes.
- RED: BootstrapTest loaded WordPress/WooCommerce and failed three implementation-presence assertions. GREEN: 3 tests / 14 assertions; lint exited 0.
- Fixture correction: snapshot a freshly loaded WC order before/after lifecycle commands; the just-saved object omits hook-written bookkeeping fields. This tests persisted order preservation rather than in-memory object identity.
- Ruling: exclude WordPress filename/camelCase sniffs that conflict with the plan's PSR-4 filenames and fixed contracts, plus mandatory-docblock style checks — retain formatting, security, escaping, SQL and translation checks — less automatic PHPDoc coverage, mitigated by explicit service documentation.
- Ruling: move execution of the minimum-version integration matrix to the release gate in Task 11 — Local has only PHP 8.2.29, and locked dependencies support 7.4 but that is not runtime evidence — candidate minimums must remain explicitly unverified until that gate.
Task 1: complete (commits b91b779..f396313, tests: scripts/local-run composer test -- --filter BootstrapTest → Tests: 3, Assertions: 14, Risky: 1.)

### Task 2 evidence

- RED: 5 persistence/concurrency tests failed on absent implementation classes.
- GREEN: complete current suite 8 tests / 43 assertions, no errors or risky tests. Composer lint exit 0 after formatting and documented uncached storage queries.
- Fixed the Task 1 fixture risk by including the actual bundled theme directory in the isolated filesystem. PHPUnit now fails on risky tests; earlier green log and completion line retain that historical risk honestly.
- Private CPT and statuses, versioned InnoDB schema, immutable values, transaction rollback/cache cleanup, indexed item/log/operation storage, idempotency fingerprint conflicts, durable active-order claim and two-connection MySQL mutex implemented.
- Nondefault prefix is syrt_. SQL writes fail closed when schema/transaction prerequisites are unavailable. Additional crash-recovery tests are tracked for financial Task 8.
Task 2: complete (commits f396313..dce4a0a, tests: scripts/local-run composer test -- --filter 'PersistenceTest|ConcurrencyTest' → OK (5 tests, 29 assertions))

### Task 3 evidence

- RED: initial 5 settings/eligibility tests failed; separate settings-render test failed before its adapter existed.
- GREEN: full suite 14 tests / 86 assertions; lint exit 0.
- Inclusive 30-day boundary, missing delivery basis, ownership/status restrictions, excluded/deleted product checks, reservations and existing WC physical refunds, settings validation/default preservation, ordered reasons and escaped nonce-protected settings HTML exercised.
- H02/H06: no delivery fallback; reasons are request-wide; safe instruction allowlist and plain address. Native product/variation exclusions and shared legacy/HPOS delivery controls registered.
- Ruling: use an accessible one-reason-per-line textarea for add/remove/reorder — supports the required keyboard operations with no drag dependency — less visual affordance than draggable rows.
- Browser verification of variation editing and both order editors remains in the integrated Task 11 matrix; no manual pass claimed yet.
Task 3: complete (commits dce4a0a..d88cb82, tests: scripts/local-run composer test -- --filter 'EligibilityTest|SettingsTest' → OK (6 tests, 43 assertions))

### Task 4 evidence

- RED: WorkflowTest failed three missing-implementation assertions.
- GREEN: table-driven workflow suite 3 tests / 96 assertions; full suite and lint recorded under docs/evidence/task-4-*.
- Status and event writes occur in one transaction under the order mutex, with expected-version and durable replay checks. Approval snapshots instructions/address, rejection releases physical reservations, no-refund completion consumes them, internal notes remain separate, and generic transitions reject Refunded.
- No gateway or refund API is called by workflow transitions. Committed public events publish only after the local transaction.
Task 4: complete (commits d88cb82..c4bce41, tests: scripts/local-run composer test -- --filter WorkflowTest → OK (3 tests, 96 assertions))

### Task 5 evidence

- RED: PhotoStorageTest failed three absent-implementation assertions. GREEN: 3 tests / 36 assertions; full current suite and lint logs recorded.
- Valid JPEG/PNG/WebP are decoded/re-encoded to generated identifiers; three-file, lower-host/2 MiB, aggregate and 20-megapixel checks run server-side. SVG/script/malformed/oversized/symlink inputs rejected. Owner/staff identity checks, unavailable/public-root refusal and optional zero-photo path exercised.
- Local private root is outside the isolated document root. No media attachments or public fallback. Streaming has private/no-store, nosniff, noindex and authenticated resource authorization.
- Ruling: direct local filesystem access is intentional for protected evidence — WordPress FTP/remote-filesystem fallback would break the privacy/atomic-local-storage contract — documented PHPCS exception covers filesystem alternatives only.
- Full Task 4 lint initially found a Yoda-style error after its commit; corrected it in this deliverable and reran lint. Task 4 behavior tests remained green.
- Apache/Nginx HTTP retrieval remains a Task 11 integration matrix item; PHP authorization/storage tests are not represented as web-server verification.
Task 5: complete (commits c4bce41..c8e2011, tests: scripts/local-run composer test -- --filter PhotoStorageTest → OK (3 tests, 36 assertions))

### Task 6 evidence

- RED: CustomerPortalTest failed before submission/account classes existed. Separate endpoint regression failed before adding WooCommerce's custom query-var registration. Browser POST failed before loading WC notice functions in the admin-post context.
- GREEN: CustomerPortalTest 4 tests / 32 assertions; full suite 24 tests / 250 assertions; lint exit 0. Logs under docs/evidence/task-6-*.
- Actual browser: no-JavaScript submission with three private photos; Pending confirmation/detail/history; owner retrieval with no-store/nosniff; another customer denied return/photo access; 390px document width; selection-error focus; native photo dialog next/Escape/focus restoration.
- Explicit public view models omit internal notes, private file tokens and pre-approval instructions. Server validates ownership/nonce, eligible item IDs, whole remaining quantities, reason and note limits under the shared mutex; operation replay returns the first request.
- Ruling: browser acceptance uses Python Playwright in an external dev environment instead of introducing npm and *.spec.js — same real-browser journeys, no frontend build dependency — contributors need the documented Python browser environment.
- Ruling: browser fixtures use current in-window dates while preserving Alex/product/tax/shipping amounts — fixed March dates would correctly be expired under the live October clock — screenshots differ from the historical design date; deterministic boundary tests use fixed timestamps.
Task 6: complete (commits c8e2011..d5379cf, tests: scripts/local-run composer test -- --filter CustomerPortalTest → OK (4 tests, 32 assertions))

### Task 7 evidence

- RED: AdminQueueTest failed before staff classes existed; a separate bulk-confirmation assertion failed before server enforcement.
- GREEN: AdminQueueTest 3 tests / 24 assertions; full suite 27 tests / 274 assertions; lint exit 0.
- Staff/anonymous/customer permissions, private-note visibility, CRUD order edit links, mixed-state bulk outcomes, stale versions, rejection reason, refund exclusion, bounded pagination/status/order/search/sort behavior tested.
- Actual browser at 390px: native collapsed WordPress navigation, queue/detail fit the viewport; private note, approve and receive succeeded; customer saw approved instructions and no staff note. No page JavaScript errors.
- Queue uses request snapshots and performs no per-row WooCommerce order reads. Detail resolves the order through WooCommerce CRUD. Order panels show zero/one/multiple stored returns.
Task 7: complete (commits d5379cf..1c90576, tests: scripts/local-run composer test -- --filter AdminQueueTest → OK (3 tests, 24 assertions))

### Task 8 evidence

- RED: six initial refund/recovery assertions failed before financial services existed. Additional stale-operation and deleted-confirmed-refund repair assertions failed before those paths were implemented.
- GREEN: refund suites 11 tests / 88 assertions; complete suite 38 tests / 362 assertions; lint exit 0. All logs are in docs/evidence/task-8-*.
- Historical discounted totals, multiple/zero tax-rate IDs, partial monetary refunds, changed/deleted products, zero/three-decimal currencies, amount-only external refunds, unsupported gateways, manual confirmation, replay, one-time stock restoration, stale preview, timeout, local finalization failure and deleted-record repair exercised.
- Browser: server preview → deterministic native test-gateway refund → explicit completion, 390px confirmation, no JavaScript errors. Isolated gateway recorded exactly one call. This is not payment-provider sandbox evidence.
- Financial operation identity is durable before native processing. Gateway/manual modes are separate. Uncertain outcomes retain the order claim; stale financial claims become uncertain, and interrupted nonfinancial claims recover only after exclusive-lock/atomic-outcome verification. Reconciliation validates order, currency, lines, quantities, tax and actual mode; it sends no payment and performs no restock.
- Ruling: also attach identity at woocommerce_before_order_refund_object_save — inspected native calculation routines save before woocommerce_create_refund — adds an earlier identity hook so crash recovery can find the first persisted record.
- Ruling: classify gateway errors after a possible native attempt as uncertain — WC collapses provider errors and exceptions into a generic WP_Error — confirmed declines may require additional staff reconciliation, but ambiguous payments cannot be retried automatically.
- Ruling: repair a deleted confirmed financial link through an audited existing-record reconciliation while preserving business status — generic backward status transitions remain forbidden — replacement records require explicit verified financial confirmation.
- Provider credentials/sandbox are unavailable; no real provider integration pass is claimed. Plugin locks cannot serialize unrelated WC/plugin/gateway writers; fresh preview checks and merchant review remain necessary.
Task 8: complete (commits 1c90576..79459e9, tests: scripts/local-run composer test -- --filter 'RefundTest|RefundRecoveryTest' → OK (11 tests, 88 assertions))

### Task 9 evidence

- RED: four initial notification tests failed before implementation; a deterministic claim-race test reproduced two sends before insertion ownership was enforced.
- GREEN: notification suite 6 tests / 59 assertions; prior complete suite 43 tests / 412 assertions; lint exit 0. The extra configuration/variant test was added after that full run and passes in the filtered suite.
- Seven WC email configurations, merchant/current-owner recipients, subject/heading/body placeholders, HTML/plain rendering, approval/rejection instructions, gateway/manual and refunded/no-refund completion wording, disabled/failed outcomes and normal replay claims exercised.
- Persisted delivery claims now distinguish the inserting worker from a replaying worker, closing the check/insert race. Delivery problems cannot roll back committed returns or payments. Resends use separate persisted keys and an internal audit entry.
- Browser: the native WooCommerce email editor saved subject/body at 390px with no document overflow or JavaScript errors. Override and native-refund-email interactions documented in docs/email-overrides.md.
- Ruling: instantiate one reusable WC_Email subclass seven times — preserves separate IDs/settings/recipients and both formats while centralizing safe public rendering — per-type behavior is maintained in a bounded kind map rather than seven nearly identical classes.
Task 9: complete (commits 79459e9..dcf2056, tests: scripts/local-run composer test -- --filter NotificationTest → OK (6 tests, 59 assertions))

### Task 10 evidence

- RED: policy/privacy classes were absent; separate regressions reproduced skipped erasure pages, unreported file-deletion failure, adoption of an unowned nonempty directory, missing contact export, cleanup ignoring the order mutex, and incomplete history scrubbing.
- GREEN: combined policy/privacy/photo suite 14 tests / 121 assertions; prior complete suite 55 tests / 505 assertions; lint exit 0. The final contact-export assertion and fix are covered by the filtered rerun. Dry-run output is in docs/evidence/task-10-retention-dry-run.json.
- Policy creates one settings-derived draft and reuses edited/published content. Browser settings fit 390px and repeated generation reused the same edit URL.
- WordPress privacy export is account-scoped and excludes staff notes/private paths. Terminal erasure covers contact snapshots, customer/staff notes, complete log payloads and photos while preserving WC orders/refunds. Open/held records and failed deletions are reported as retained. Daily retention and 24-hour orphan cleanup are bounded; retention can be disabled.
- Default deactivation/uninstall preserves records. Opt-in uninstall was executed in the disposable DB and preserved native orders/refunds, merchant policy pages and unrelated options; schema was rebuilt after the test.
- Ruling: use keyset pagination with a short-lived per-requester erasure cursor — anonymization removes author ownership, so offset pagination skipped rows — interrupted requests should be restarted through WordPress privacy tools.
- Ruling: bind private storage markers to site, database and prefix, and reject nonempty unmarked directories — separate isolated databases must never share orphan-cleanup ownership — site/database migrations require administrator-controlled storage migration.
- Test-only Action Scheduler async runners are disabled after a browser timeout exposed unrelated fixture queue draining. No production queue behavior was changed.
Task 10: complete (commits dcf2056..aca76ae, tests: scripts/local-run composer test -- --filter 'PolicyTest|PrivacyLifecycleTest' → OK (10 tests, 82 assertions))

### Task 11 evidence (release gate)

- RED: direct-file compatibility tests reproduced standalone PHP fatals; malformed refund line keys were accepted; queue hydration grew from 18 SELECTs at five rows to 63 at twenty. Separate schema-failure/HPOS-registration assertions failed before operational notices/declaration existed.
- GREEN: legacy/current, HPOS/current (sync disabled), and PHP 7.4.30/WP 6.5/WC 8.0 minimum suites each passed 62 tests / 533 assertions. Schema failure preserves version, blocks mutations, shows staff remediation and recovers. Lint and dependency audit results are retained.
- The 10,000-return fixture now uses six SQL queries for pages of 5, 20 and 100, with measured zero native-order SQL references and indexed item lookup. Batched posts/meta/items replace per-row hydration. Benchmark fixtures are cleaned before privacy/count-sensitive suites; an initial combined run was interrupted rather than presented as a pass.
- Actual six-theme 390/1440 browser matrix, RTL direction, scoped axe WCAG A/AA, classic/block checkout rendering, keyboard viewer behavior, native settings/policy journeys and private owner/foreign-resource checks passed. Actual Apache/Nginx loopback reverse proxies passed private bytes/no-store/nosniff and anonymous/traversal probes.
- Extended browser journeys passed rejection, manual record, no-refund completion and uncertain timeout with explicit no-payment reconciliation. Separate concurrent PHP processes passed duplicate submit, competing staff decisions and competing manual refunds. These gateways are deterministic fixtures; no provider sandbox evidence is claimed.
- Extracted candidate has no Composer/Node dependency. Missing-WooCommerce clean-site smoke leaves storage/hooks inert. Plugin Check reports zero errors and 33 reviewed template-local/native-hook prefix warnings. Manual package/policy audit is in WORDPRESS_PLUGIN_REVIEW.md.
- Ruling: bundle no runtime Composer dependencies and use a small namespace autoloader — the implementation has no external runtime library — future dependencies must be deliberately added to the allowlist/package.
- Ruling: use actual loopback Apache/Nginx reverse proxies for host retrieval checks — avoids changing the merchant site's service configuration — this does not establish every production FastCGI/CDN/alias setup; hosting documentation requires an outside-root directory.
- Ruling: keep scoped Plugin Check prefix warnings as reviewed false positives — variables execute in template function/method scope and two hooks are WooCommerce APIs — automated reviewers may require the documented explanation.
- Ruling: record unexecuted provider, PHP 8.3+, minimum-HPOS, multisite, SMTP and human screen-reader cells explicitly — available environments/credentials do not establish those claims — merchant-specific production acceptance remains necessary.
- Ruling: ship original code-native symbol-only branding and PHP source-check CI — meets asset/source needs without new Stitch generation or a frontend build — hosted CI itself remains unexecuted locally.

- Extracted ZIP browser smoke independently passed customer submission/private photos → staff approval/receipt → confirmed manual accounting record → completion. A first smoke invocation selected the legacy fixture because its environment override was not wired; the runner was corrected and the ZIP flow rerun successfully. No ZIP pass was inferred from the legacy run.

- H01–H10 acceptance mapping is in docs/handoff-acceptance.md. Native order/product editor adapters have service/integration coverage; exhaustive browser editing certification across both legacy/HPOS host editors is not claimed.
Task 11: complete (commits aca76ae..d87eae2, tests: scripts/local-run composer test → OK (62 tests, 533 assertions))

### Final whole-branch review and one fix pass

- Fresh gpt-6-astra review of b91b779..6de790e identified C1 plus I1–I7. Accepted all eight. No minors were deferred. Full findings, triggers and fixes are in docs/final-review.md.
- RED: reproduced seven current-runtime failures, minimum-WC native zero-tax failure, and a separate-process warmed native-cache failure. Added actual XML-RPC Editor/customer CRUD/list denial, deterministic delayed-lock interleaving, editable partial-refund UI, native stock mutation failure, post-erasure notes/idempotency, JPY zero-rate execution, claim-insert crash and protected-batch traversal tests.
- Initial GREEN: 9 regressions / 51 assertions on current and minimum runtimes; extended generic-route assertions are included in the final full-suite matrix.
- Generic CPT CRUD now fails closed even for administrators; custom return adapters retain their explicit authorization. Return and native financial reads clear pre-lock caches; reconciliation refreshes operation state inside its mutex. Recovery identity is atomic with claim insertion and native-start staging precedes effects.
- Ruling: treat manual native errors as uncertain too, and require explicit stock verification/correction for restock-hold release — native WC can mutate stock before returning an error — more errors require staff reconciliation, preventing automatic duplicate inventory changes.
- Ruling: requeue newly added staff notes after anonymization and measure their retention from the latest note — terminal notes remain an authorized feature — adding notes can extend retention of that new content; prior erased identity stays erased.
- Final: Ruling: retain the documented external-provider/SMTP/host/unrelated-writer boundaries declined by the reviewer — these need merchant-specific external acceptance rather than fabricated local passes — deployment may require further integration work. Every plugin-controlled Critical/Important finding was accepted and fixed.
- During full-suite verification, preserved business versions for private-note-only updates (retention timestamps still refresh) and normalized retention page IDs to integers to keep the existing callback contract. Count-sensitive old RED fixtures were cleared only in the named disposable DBs; native WC accounting was retained. Filtered workflow/privacy/review regressions then passed 20 tests / 233 assertions.
- Related self-audit extension to I7: two additional RED cases showed filesystem cleanup starvation behind 1,000 live files and generated staged/orphan bytes remaining after opt-in uninstall. Added bounded per-root continuation/wrap and verified-owner generated-file purging that preserves unrelated filenames. These are part of the same final fix pass, not findings attributed to the fresh reviewer.

- Final verification: legacy/current PHP 8.2.29, HPOS/current without sync, and minimum PHP 7.4.30/WP 6.5/WC 8.0 each passed **73 tests / 606 assertions**. Full final matrix logs are tracked. Lint exits 0; Composer audit has zero advisories/abandoned packages. Final extracted package Plugin Check has 0 errors and 33 reviewed template-local/native-hook prefix warnings.
- Final browser evidence: gateway completion; reject; externally paid/manual accounting; valid lower partial refund after an amount-only native refund; no-refund completion; uncertain/reconciliation; owner/foreign photo checks; parallel persisted one-reservation/decision/refund assertions. The final extracted ZIP independently passed no-JS customer/photos, staff approval/receipt and manual record/completion without Composer/Node.
- Final package: 74 allowlisted files, 117097 bytes, SHA-256 0b20edbbafb73fd0d2af94140d106badfb6065b435dc06663cf8214b20832214. Byte equality with tracked runtime source and expected branding dimensions verified. No publishing, remote push or activation on the merchant site's DB was performed.
- Deferred minors: none. Real provider settlement, human screen-reader review, SMTP delivery, other PHP/host cells and publication identity remain explicitly unexecuted external acceptance items, not fabricated passes.

- Final implementation commit: `a0bf32f` on `master`. Worktree clean after commit; owned loopback Apache/Nginx/PHP test servers stopped; Local site services and isolated review databases retained. Skill scratch removed while this tracked ledger remains.
