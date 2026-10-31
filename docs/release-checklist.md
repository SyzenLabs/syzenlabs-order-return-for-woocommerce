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
- [ ] Whole-branch fresh-context review and any required fixes recorded and verified.
- [ ] Final rebuilt ZIP hash and master commit recorded after review.

This is a reviewable local artifact. It has not been submitted, published, pushed or activated on the existing merchant site. Hosted CI, actual provider sandbox acceptance, real SMTP delivery and unsupported matrix cells are not represented as passed. Confirm WordPress.org contributor identity/slug and merchant-specific policy before any separate publication action.
