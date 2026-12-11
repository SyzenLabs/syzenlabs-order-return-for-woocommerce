# Executed release matrix

> This is the historical 31 October release matrix. Current React admin, cleanup and extracted-package verification is recorded in [admin/verification.md](admin/verification.md). Staff browser scenarios now live in `tests/Browser/`; retained Python scripts cover customer/native WooCommerce and concurrency scenarios.

Check date: 2026-10-31. All data mutations occurred in `syzerma_test_{legacy,hpos,minimum,zip}`, prefix `syrt_`, isolated WordPress roots and separately owned private directories. The existing LocalWP site's orders, customers, refunds, options and plugin activation state were not test fixtures. Local services were started; no production database was copied. Browser mail is intercepted; test async Action Scheduler runners are disabled.

## Runtime and automated coverage

| Environment | Order storage | Result | Evidence |
|---|---|---|---|
| Local PHP 8.2.29 / WP 7.1.4 / WC 11.2.1 | Legacy, sync off | 73 tests / 606 assertions | evidence/matrix-legacy.log |
| Same current versions, separate root/DB | HPOS, sync off | 73 tests / 606 assertions | evidence/matrix-hpos.log |
| Official Local PHP 7.4.30 / WP 6.5 / WC 8.0.0 | Legacy, sync off | 73 tests / 606 assertions | evidence/matrix-minimum.log |
| Current versions, fresh extracted ZIP | Legacy, sync off | Independent browser customer/admin/manual-refund smoke | evidence/zip-browser.log |

Official current releases were checked against primary release APIs (evidence/official-release-versions.json). HPOS support was declared only after executing both storage suites. The final suites include all eight accepted fresh-review findings plus two related filesystem cleanup regressions and cover eligibility boundaries, real variation exclusions, deleted products, historical discounts/multiple taxes/0- and 3-decimal currencies, workflow transitions, ownership, SQL rollback, locks, request/refund replay, failure after a possible gateway payment, reconciliation, seven emails, retention/privacy and opt-in uninstall preserving WC accounting. Forced schema creation failure leaves the old schema version, blocks mutations, displays a staff notice and recovers after the database problem is removed.

`composer lint` runs syntax and WPCS checks. `composer audit --locked` has no advisories or abandoned packages (evidence/composer-audit.json). No npm runtime/build tooling was introduced. GitHub source-check workflow is supplied; hosted CI was not run in this local session.

## Browser and host coverage

Chromium via Python Playwright, 390px and 1440px, normal WooCommerce account shortcode. No-JavaScript customer submission sends three real private photos. Tested pending/history, scoped errors, private owner stream, another customer’s denial, photo arrows/Escape/focus restoration, staff private notes, approve/receive, deterministic gateway refund/completion, rejection reason, manual refund, completion without refund, uncertain timeout blocking and explicit no-payment reconciliation. Native WC email settings save and policy draft creation/reuse also ran.

Theme versions and scoped axe-core 4.10.3 WCAG A/AA results are in evidence/theme-versions.json and evidence/theme-accessibility.json. The matrix covers Storefront, Astra, Kadence, Blocksy, GeneratePress and Twenty Twenty-Five, document overflow at both widths, RTL direction, and classic/block checkout rendering. Checkout checks establish rendering coexistence on an empty cart; they are not paid checkout tests. Automated axe scans are scoped to plugin content, not certification of each theme or every screen reader. Keyboard dialog behavior was exercised; no human screen-reader session or full translated-language pack review is claimed.

Actual Local Nginx 1.26.1 and Apache 2.4.43 binaries served isolated loopback reverse proxies to the test PHP runtime. Owner bytes/no-store/nosniff, anonymous denial and private-marker/traversal probes passed (evidence/photo-hosts.json). These are reverse-proxy topology tests, not every host’s FastCGI, CDN, alias or Windows configuration. Production private roots must stay outside all public aliases.

## Concurrency and scale

Separate simultaneous PHP processes exercised duplicate customer submission, competing staff decisions, competing manual refunds and foreign-customer access. Only one reservation, decision and WC refund command succeeded; the competitor received a busy/revalidation response (evidence/parallel-workers.json). Unit integration tests also use separate database connections and reproduce the email-claim race and interrupted financial operations.

10,000 realistic plugin return snapshots reference isolated order fixtures. Cold-cache pages of 5, 20 and 100 rows each used six SQL queries, with zero SQL references to native order tables/types under the recorded classifier. Indexed `return_item` range lookup was confirmed by EXPLAIN (evidence/performance-10000.json). This measures local SQL/page hydration, not production network latency. Benchmark rows are removed before privacy/count-sensitive tests; the first combined run was interrupted when benchmark records polluted those fixtures. No pass is claimed for that interrupted run.

## Package and directory review

The allowlisted ZIP contains a custom runtime autoloader, PHP/templates, readable uncompiled CSS/JS, POT, readme and GPL license. It excludes docs/design demos, tests, credentials, photos, Composer dev packages and local tools. Its SHA-256 and file count are in ../dist/manifest.json. Plugin Check and manual triage cover the extracted package; see WORDPRESS_PLUGIN_REVIEW.md. Original symbol-only SVG/PNG icons and banners in ../.wordpress-org have exact 128/256 icons and 772×250/1544×500 banners; production screenshots are retained under evidence/browser.

## Explicit limits

No real payment-provider sandbox credentials are available: deterministic gateway behavior, native WC accounting and failures were tested; provider settlement/idempotency was not. PHP 8.3/8.4+, minimum-version HPOS, multisite/network activation, alternative account implementations, real SMTP inbox delivery and other host configurations are unexecuted. Network activation is intentionally refused. Plugin locks cannot serialize unrelated native/plugin/gateway writers. Publication, WordPress.org account ownership/naming approval and provider-specific production acceptance remain separate merchant/reviewer actions.
