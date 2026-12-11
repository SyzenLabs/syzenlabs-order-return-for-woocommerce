# Admin cleanup — resolved audit findings

Completed implementation on 7 November 2026 following the user's instruction to fix all findings. The [original audit](../archive/2026-11-07-obsolete-ui-audit-before-cleanup.md) is preserved as historical evidence.

| Original finding | Resolution | Current evidence |
| --- | --- | --- |
| Duplicate WordPress submenus | One Returns entry remains. Status filtering and settings navigation are in the React workspace. The old settings URL is registered as a hidden compatibility page. | `src/Admin/Menu.php`, `src/Admin/SettingsPage.php`; browser legacy-link/menu check. |
| Duplicate Return settings button | Removed from the queue header; the global Settings tab owns this navigation. | `admin/src/pages/queue.jsx`; browser asserts no duplicate shortcut. |
| Seven identical email configuration links | Replaced with one Manage emails action above the notification list. | `admin/src/pages/settings.jsx`; browser asserts exactly one action. |
| Always-visible delivery date | Hidden for order-created windows without a recorded date. Remains editable for delivery-based windows and existing timestamps. Rendering does not clear saved dates. | `src/Admin/OrderPanel.php`, `tests/Integration/OrderPanelTest.php`. |
| Second full PHP admin interface | Removed old queue/detail/settings templates, the native list-table class, unused settings POST adapter and admin-only CSS/JS. Missing assets show a single recovery notice. | `src/Admin/App.php`, `src/Support/Assets.php`; missing-stylesheet recovery test on the extracted ZIP. |
| Superseded admin Python scripts | Ported rejection, no-refund closure, manual/partial refunds, uncertain-outcome recovery, email resend and policy draft reuse into modern Playwright coverage. Removed the five superseded admin scripts. | `tests/Browser/admin-workflows.spec.js`, `tests/Browser/admin.spec.js`; remaining customer/native WooCommerce/concurrency scripts are retained. |
| Old designs labeled current | Marked staff/settings prototypes historical, separated customer references, and linked the React source/tokens and current verification. Updated the HTML design launcher and October handoff notices. | `docs/designs/README.md`, `docs/designs/DESIGN.md`, `docs/designs/index.html`. |
| Duplicate PHP CI workflows | Consolidated PHP 7.4/8.2/8.3/8.4 checks in one workflow, retaining lint and Composer audit. Removed the duplicate workflow. | `.github/workflows/php.yml`; the separate admin build workflow also detects missing/uncommitted generated assets. |
| Outdated installable ZIP | Rebuilt the package with compiled React assets, lazy chunks, RTL CSS, font, licenses and refreshed translation template. Packaging rejects missing build assets or retired admin files and verifies CRC/source bytes. | `scripts/build-zip.py`, `dist/manifest.json`, current installable ZIP. |

The installation text now describes the current Settings tab and prebuilt React distribution accurately. The PHP queue integration tests now exercise the authenticated REST queue; the direct-request compatibility check exercises the current admin entry point.

Customer assets, product/variation exclusions, order-return links, privacy settings and native financial/policy/notification forms remain active. Each retained settings section configures working behavior. Refund confirmation, replay protection and reconciliation remain in their existing PHP services.

See [current verification](verification.md) for executed test counts, package integrity and preview links. No publishing, release upload, commit or push was performed.
