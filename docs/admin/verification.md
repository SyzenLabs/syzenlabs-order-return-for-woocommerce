# React admin cleanup verification — 7 November 2026

This record covers the completed cleanup in [resolved audit findings](2026-11-07-obsolete-ui-audit.md). All workflow fixtures used guarded disposable sites, not the merchant database. PHP ran through Local's runtime; the admin remains JavaScript/JSX built with WordPress Scripts and webpack.

| Check | Result |
| --- | --- |
| `npm run package` | Production webpack build, license collection and verified ZIP creation passed |
| PHP syntax / WordPress coding standards | Passed |
| Legacy storage full PHP suite | 79 tests, 651 assertions passed |
| HPOS full PHP suite | 79 tests, 651 assertions passed |
| Minimum fixture, targeted admin/settings/order/compatibility suite | 18 tests, 112 assertions passed on PHP 8.2 |
| Source browser suite | 17 passed; 1 package-only recovery test intentionally skipped |
| Extracted ZIP browser suite | All 18 tests passed, including incomplete-files recovery |
| Scoped automated accessibility | No WCAG 2 A/AA or WCAG 2.1 AA violations in checked screens |
| Responsive layout | No horizontal page overflow at 320, 390, 768, 1024 and 1440 px |
| Composer locked audit | No security vulnerability advisories |
| Runtime npm audit | 0 vulnerabilities |
| CI configuration | Both remaining workflows parse; overlapping PHP workflow removed; lint matrix retained; Composer audit runs once |
| Independent read-only review | No actionable correctness, security or packaging findings |
| Final release integrity | CRC, manifest hash, runtime allowlist and source byte parity pass; final ZIP is byte-identical to the browser-tested package |

## Covered behavior

Browser checks cover one WordPress Returns entry, status filters, old settings/detail links, queue pagination/search/empty/error states, bulk approval, protected photos and private notes, approval/receipt, rejection with a public reason, closure without refund, gateway refunds, manual and partial external refund records, uncertain gateway outcomes, explicit no-payment reconciliation, email resend, policy draft reuse, settings persistence and save guards, keyboard dialogs/skip links, reduced motion and accessibility.

The package-only recovery test temporarily removes the stylesheet in the extracted disposable copy, verifies the recovery notice on both admin entry points, restores the file and reopens React. It refuses to operate on the source checkout. Manual refunds, completion, rejection, reconciliation and email resend are checked for unwanted gateway-call changes. Payments use a deterministic isolated gateway; provider settlement is outside this verification.

The delivery-field regression was observed failing before the change, then passed for an unused field, delivery-based policy and an existing recorded date. An old direct-request test referencing the retired queue class was updated to exercise the current admin entry point. Browser authentication uses real WordPress authentication requests, avoiding login-form focus races encountered during an earlier run.

Customer, native WooCommerce email, host/theme and concurrent-process scripts remain under `tests/e2e/`. Five superseded admin Python scripts were removed after their scenarios passed in the modern suite.

## Installable package

- Archive: [current ZIP](../../dist/syzenlabs-order-return-for-woocommerce-1.0.0.zip)
- Version: 1.0.0
- Files: 78
- Bytes: 482679
- SHA-256: `b0221103b0fa25e5a5626f43c48c44aca737119070451dd16b187c637f7e8714`
- Includes React main script, both lazy chunks, CSS/RTL CSS, dependency manifest, font, library notices and refreshed POT.
- Excludes Node modules, Composer vendor packages, tests, private fixtures and design/documentation archives.

Webpack emits size/runtime-caching recommendations for the initial script and lazy editor chunk; compilation succeeds. The existing WordPress Scripts development dependency tree retains low/moderate advisories, while runtime audits are clean. The workflows were validated locally; no remote CI run, publication, release upload, commit or push is claimed.

## Current previews

Screenshots use fictional data in the disposable store:

- [Returns](screenshots/returns-desktop.png)
- [Return detail](screenshots/return-detail.png)
- [Settings](screenshots/settings-desktop.png)
- [Notifications with one Manage emails action](screenshots/notifications-desktop.png)
- [Mobile returns](screenshots/returns-mobile.png)
