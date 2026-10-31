# Local release candidate checklist

- [x] Tasks 1–10 implemented and individually committed on the user-requested master branch; persistent ledger records red/green results and decisions.
- [x] H01–H10 applied; only five manifest exports used; prototypes/demo scripts are excluded from production.
- [x] PHP-rendered WP/WC architecture, small readable JS/CSS, no frontend build or paid service dependency.
- [x] Isolated databases, minimum/current version suites, legacy and HPOS with synchronization off.
- [x] Customer/staff financial and no-refund journeys, private evidence, duplicate/race/failure recovery tests.
- [x] 10,000-return bounded-query benchmark, index inspection and no per-row native order reads.
- [x] WPCS/syntax, dependency audit, POT and user/email/hosting/support documentation.
- [x] Original directory-size branding and production browser screenshots, excluded from runtime ZIP.
- [x] Extracted candidate installed without Composer/Node; independent customer/admin/manual-refund smoke.
- [x] Plugin Check has zero errors; local-template/native-hook prefix warnings reviewed in directory report.
- [x] Fresh whole-branch review completed; all eight findings and two related cleanup regressions fixed and verified.
- [x] Final rebuilt ZIP hash recorded below; verified fixes committed on master.

This is a reviewable local artifact. It has not been submitted, published, pushed or activated on the existing merchant site. Hosted CI, actual provider sandbox acceptance, real SMTP delivery and unsupported matrix cells are not represented as passed. Confirm WordPress.org contributor identity/slug and merchant-specific policy before any separate publication action.

Final artifact: `dist/syzenlabs-order-return-for-woocommerce-1.0.0.zip` (117,097 bytes; 74 files). SHA-256: `0b20edbbafb73fd0d2af94140d106badfb6065b435dc06663cf8214b20832214`. Final runtime matrix: **73 tests / 606 assertions per environment**, all passing. Extracted ZIP browser smoke, WPCS/syntax, zero-advisory audit and Plugin Check (0 errors / 33 reviewed warnings) passed. See final-review.md for the original reviewer findings and executed fixes.

Final implementation commit: `a0bf32f` on `master`; subsequent documentation-only bookkeeping does not change runtime ZIP bytes.
