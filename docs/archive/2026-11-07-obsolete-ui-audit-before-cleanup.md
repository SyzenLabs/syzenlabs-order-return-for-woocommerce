# Admin navigation and obsolete UI audit

Reviewed 7 November 2026 against the current React workspace and its PHP entry points. This pass changes the requested WordPress navigation and reports the other findings for review.

## Implemented: one WordPress Returns entry

Removed the WordPress submenus for All returns, Pending, Approved, Completed and Returns settings. The top-level Returns entry opens the workspace; the workspace already has status filters and Settings navigation.

Evidence: `src/Admin/Menu.php:11` registers the single top-level entry. `src/Admin/SettingsPage.php:14` registers the old settings URL as a hidden page with the same capability check. The hidden registration preserves old bookmarks and policy/settings redirects. Removing a submenu's display entry alone can break WordPress page access, so the old settings page is registered with an empty parent instead.

## Merchant-facing cleanup candidates

| Finding | Evidence | Recommendation |
| --- | --- | --- |
| Duplicate settings shortcut | `admin/src/pages/queue.jsx:149` adds a prominent Return settings button. `admin/src/main.jsx:196` already provides the workspace Settings tab. Both open the same settings area. | Remove the queue shortcut and let the workspace Settings tab own settings navigation. This is redundant navigation, not an obsolete settings feature. |
| Seven identical email configuration links | `admin/src/pages/settings.jsx:480` renders seven email rows, each with `bootstrap.urls.emails`. `src/Admin/Rest.php` supplies one generic WooCommerce email-settings URL. | Use one Manage emails action, or make each row link to its specific email configuration. Keep the useful list of notification types. |
| Delivery-date field appears when unused by the active return policy | `src/Admin/OrderPanel.php:17` always renders Recorded delivery date. `src/Returns/Eligibility.php:29` uses that value only when the return-window basis is delivered. | Consider showing the field when the delivery-based window is selected, or when an existing recorded value needs editing. Keep stored dates and the delivery-based eligibility option. |

## Superseded implementation and maintenance candidates

| Finding | Evidence | Recommendation |
| --- | --- | --- |
| A second, old admin interface remains as an asset-missing fallback | `src/Admin/Menu.php:23` first mounts React, then falls back to `Queue` and `templates/admin/queue.php`. `src/Admin/SettingsPage.php` similarly falls back to `templates/admin/settings.php`. `Detail::render()` loads the old detail template. `src/Support/Assets.php:17` chooses between the React build and `assets/css/admin.css` / `assets/js/admin.js`. | Consider retiring the old queue/detail/settings renderers and admin-only assets together, replacing the missing-build case with one clear recovery screen. These files are conditionally reachable today, so deleting them individually would break the fallback. |
| Some old admin browser scripts target removed UI | `tests/e2e/admin-return.py:12` expects `#syzerma-staff-note` and Save private note; React uses `#staff-note` and Add note. `tests/e2e/policy-settings.py:8` expects policy generation on the initial settings screen; React puts it under the Return policy section. Several financial scripts accept native browser confirmation dialogs, while the React wrapper uses a Radix dialog. | Port the remaining relevant scenarios to `tests/Browser/admin.spec.js`, then retire superseded admin scripts. Preserve customer-facing and native WooCommerce email tests. This finding comes from source inspection; these older scripts were not executed during this pass. |
| Old admin designs are still labeled current/canonical | `docs/designs/README.md:1` says Current design references and points to the October handoff. `docs/designs/DESIGN.md:38` prescribes blue admin styling, while `admin/src/styles.css` uses the new teal design. | Label the older staff/settings prototypes as historical and point admin contributors to `docs/admin/react-workspace.md` and the React source. The original customer-portal references remain relevant to the unchanged customer UI. |
| Two PHP workflows repeat the same checks | `.github/workflows/php.yml` and `.github/workflows/tests.yml` both install Composer dependencies and run lint for PHP 7.4 and 8.2 on pushes and pull requests. The latter adds 8.3/8.4; the former adds Composer audit. | Consolidate into one version matrix while retaining Composer audit. This is a maintenance duplicate, not merchant-facing UI. |

## Outdated installable artifact

`dist/syzenlabs-order-return-for-woocommerce-1.0.0.zip` still contains the old menu implementation, including the status submenus, and contains **zero `assets/build/` files**. Its packaged UI therefore differs from this working checkout.

Regenerate the ZIP and its manifest for the next distribution. This audit inspected the archive without replacing the existing release artifact.

## Features that still have a purpose

- Each React settings section configures active eligibility, reasons, instructions, private photos, notifications, policy generation or privacy behavior. No complete settings section was identified as obsolete.
- The WooCommerce order return links and product/variation exclusions remain useful contextual integrations.
- Refund, reconciliation, communication and policy PHP forms are used inside the React screens. They are not part of the obsolete full-page renderer candidate.
- Shared CSS/JavaScript still supports customer pages. It should not be deleted with admin-only assets.
- Top and bottom Save changes buttons serve long settings forms; status tabs and summary counters serve different scanning/filtering purposes.

## Verification of the menu change

PHP syntax and WordPress coding standards passed. The targeted settings/admin queue suite passed: 6 tests, 47 assertions. The isolated WordPress runtime and browser smoke checks cover a single Returns entry with no submenu, React status filters and settings navigation, the hidden old settings URL and old status-filter URLs. Tests use the disposable legacy site; the merchant database is not a fixture.
