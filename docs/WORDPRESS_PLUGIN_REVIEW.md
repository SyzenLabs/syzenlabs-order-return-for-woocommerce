# WordPress.org package review

Reviewed 2026-10-31 against the extracted 1.0.0 ZIP and its source, plus executable integration/browser evidence. This is a local review, not directory approval. The current primary [Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/) and [Common Issues](https://developer.wordpress.org/plugins/wordpress-org/common-issues/) were consulted. SVN workflow, directory administration and guidelines 14/15 are outside this review.

## Result

No confirmed directory-policy blocker found in the inspected candidate. Plugin Check 2.1.0 reported **0 errors and 33 warnings**. All warnings were manually classified below. Keep provider-specific and host-specific acceptance limits visible; no real payment-provider test or SMTP inbox claim is made.

## What ships

The allowlist build includes the plugin header/bootstrap, custom namespace autoloader, uninstall handler, GPL-2-or-later license, readme, PHP services/templates, readable CSS/JS and translation POT. No minified proprietary engine, dev vendor package, tests, documentation prototypes, private evidence, database export, secret, Node dependency, license SDK or remote asset is shipped. ZIP metadata/hashes are recorded by `scripts/build-zip.py` in `dist/manifest.json`. Source is the complete runtime source; no unavailable build source is required.

The slug/text domain are `syzenlabs-order-return-for-woocommerce`; the Syzerma namespace/options/table prefix isolate internal symbols. Headers/readme use 1.0.0, WP 6.5, PHP 7.4, WC 8.0 minimums; current executed versions are WP 7.1.4 and WC 11.2.1. Plugin dependency is WooCommerce. Activation and normal loading are inert without supported dependencies. Direct PHP requests exit. HPOS declaration is supported by an executed synchronization-disabled suite.

## Findings and disposition

| ID | Severity/status | Evidence and rationale | Action/retest |
|---|---|---|---|
| PCP-01 | Informational, reviewed false positive | 31 `PrefixAllGlobals.NonPrefixedVariableFound` warnings in PHP templates. Templates execute through `wc_get_template` or method-local includes; loop variables are function-local, not new PHP global symbols. | No blanket suppression or rename required. Retain raw and normalized Plugin Check evidence. |
| PCP-02 | Informational, reviewed false positive | Two `NonPrefixedHooknameFound` warnings invoke native `woocommerce_email_header` / `woocommerce_email_footer` in `templates/emails/return-status.php`. They are WooCommerce extension hooks, not newly declared plugin hooks. | Preserve native branding/hooks. Email tests exercise both formats. |
| TRIAGE-01 | Informational, reviewed | Plain-email output hits in `templates/emails/plain/return-status.php`; these are a `text/plain` MIME template, not browser HTML. Public values originate from the notification allowlist, instructions are stripped of markup. HTML counterparts use contextual escaping/KSES. | No `esc_html` entity corruption added to plain email. Notification tests cover internal-data exclusion. |
| TRIAGE-02 | Informational, reviewed | The activation-family lexical hit in `uninstall.php` is the `WP_UNINSTALL_PLUGIN` execution guard. It does not activate another plugin. | The guarded, opt-in uninstall was executed in a disposable DB and preserved WC accounting. |
| OPS-01 | Release prerequisite, disclosed limitation | WordPress.org contributor account and final directory naming approval are external to this local build. `Contributors: syzenlabs` expresses publisher identity but account ownership was not authenticated in this task. | Publisher must confirm the account/slug before a separate submission. Do not infer directory approval from this report. |

See `evidence/plugin-check.json`, `plugin-check-normalized.json`, `plugin-review-triage.md` and `plugin-review-inventory.json`. Lexical scan hits were treated as candidates and followed through their actual callers.

## Applicable policy and technical review

- **Rules 1/2/4/17 (licensing, responsibility, readable code and trademarks):** original PHP/JS/CSS and symbol-only assets, GPL notice/license, clear “for WooCommerce” dependency naming. No bundled proprietary/trademarked art or vendor runtime. Final directory-name approval remains external.
- **Rules 5/6 (complete functionality and services):** Free features work without license or paid service. No included Pro-disabled engine, trial expiry, upgrade popup or artificial paid unlock. WooCommerce and the merchant's existing gateway are required for native accounting/payment behavior; manual already-paid recording remains available without a supporting gateway. No new plugin SaaS.
- **Rules 7/8 (tracking and external execution):** executable source search found no HTTP client, remote PHP/JS loading, telemetry, activation/deactivation ping, geolocation or remote-font call. GNU/FSF strings are license links/text, not network clients. Provider requests are delegated only to the existing gateway through an explicit confirmed native refund. WordPress/WooCommerce may perform their own unrelated network activity; this report does not attribute it to plugin telemetry.
- **Rule 2 and technical review concerns (privacy/security):** authenticated admin-post handlers use nonce plus identity/capability checks; no nopriv mutation route, guest order-key lookup, exposed return REST resource or arbitrary user address override. Generic CPT post CRUD is explicitly denied, including core XML-RPC Editor/customer routes; customer views verify owning account. Staff management requires manage_woocommerce; refund/recovery also verify order edit permission. Private photo IDs require authorization and outside-root marked storage, type/size/dimension validation, re-encoding and generated names. Output is escaped late or explicitly KSES-filtered. SQL writes are transactional and fail closed on storage failure.
- **Technical review concerns (financial correctness):** durable per-order claims plus connection mutex serialize plugin commands; confirmed historical preview, native WC refund identity and explicit financial modes prevent generic status-to-payment shortcuts. Ambiguous possible payments retain a hold, do not auto-retry, and require audited financial reconciliation. Native external writers remain a documented boundary. Deterministic gateway tests do not certify a provider.
- **Technical review concerns (lifecycle/personal data):** no unconditional order/customer/refund/settings deletion. WordPress export/erasure and retention protect open/financially held requests, report retained data and remove eligible private evidence. Opt-in uninstall removes plugin-owned data while retaining accounting/policy pages. No noisy global promotional notices; dependency/storage notices describe genuine operational failure.
- **Technical review concerns (integration/i18n):** native WC account/admin/email interfaces, PHP 7.4 floor actually executed, text domain/POT, logical responsive styling, bounded queue hydration, theme/mobile/RTL/scoped axe evidence. No third-party frontend runtime or CDN dependency.

## Retest and limits

Run all three isolated runtime suites, `composer lint`, `composer audit --locked`, real browser journeys, package build and Plugin Check after substantive changes. Re-extract the final package and smoke-test without dev dependencies. Read `test-matrix.md` for exact tests, host topology and unexecuted cells. Final whole-branch review is recorded separately in `final-review.md`; any resulting changes require rerun evidence and a rebuilt archive.
