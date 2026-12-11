# Admin cleanup implementation plan

**Goal:** Resolve every finding in `docs/admin/2026-11-07-obsolete-ui-audit.md` while preserving existing returns, refunds and old links.
**Architecture:** One React staff interface, one WordPress Returns entry and a hidden compatibility settings URL. Keep the PHP financial/notification/policy forms used by React. Missing compiled assets show a recovery notice rather than the retired PHP interface.
**Tech stack:** JavaScript/JSX, WordPress Scripts, webpack, React, PHP 7.4+, WooCommerce CRUD and isolated Playwright/PHP tests.

## Constraints and review focus

- Preserve pre-existing uncommitted work and merchant data; tests use guarded disposable sites.
- Keep settings, private evidence, financial confirmation, reconciliation and legacy links working.
- Never remove shared customer assets with the admin-only assets.
- Hide the delivery field only when the active policy does not use it and no recorded value exists.
- Port relevant browser coverage before removing superseded admin scripts.
- Build and independently inspect the ZIP, including lazy chunks, CSS, font and licenses; no Node/vendor/test data in the package.

## Tasks

- [x] 1. Add a failing delivery-field regression; remove duplicate settings/email controls and make delivery input conditional. Verify settings/order behavior.
- [x] 2. Retire `Admin/Queue.php`, full-page PHP queue/detail/settings templates, the unused settings POST adapter and admin-only CSS/JS. Keep `Detail::view()`, REST authorization and native financial forms. Move bounded staff queue coverage to REST and verify one recovery screen for missing build assets.
- [x] 3. Port rejection, no-refund completion, manual/partial refunds, uncertain-refund recovery and policy draft reuse to the modern browser suite. Remove only the superseded admin Python scripts, retaining customer/native email coverage.
- [x] 4. Mark old admin design references historical, document current ownership, consolidate PHP CI and mark all audit items resolved with evidence.
- [x] 5. Run production build, PHP lint and legacy/HPOS suites, minimum admin checks, browser/accessibility coverage and independent review. Rebuild the release ZIP and manifest, smoke-test the extracted package and refresh screenshots/verification records.
