# H01–H10 implementation acceptance map

| Correction | Implemented behavior | Executed evidence |
|---|---|---|
| H01 | Six business statuses; separate operation states; required public rejection/no-refund text; explicit receive/complete; bulk approve/reject only | WorkflowTest, AdminQueueTest, browser resolutions |
| H02 | Timestamp window/delivery requirement, WC CRUD, whole remaining lines, request-wide reason, Pending confirmation, approval-only address/instructions | EligibilityTest, CustomerPortalTest, CompatibilityTest, customer/admin browser flows |
| H03 | Historical server quote, request/order/tax caps, manual exact confirmation, gateway/manual wording, one-time explicit restock, hold/reconciliation | RefundTest, RefundRecoveryTest, parallel workers, gateway/manual/uncertain browser journeys |
| H04 | Three validated/re-encoded outside-root images, owner/staff streaming, storage failure guidance, optional no-photo path, keyboard photo dialog | PhotoStorageTest, customer browser checks, Apache/Nginx proxy probes |
| H05 | Canonical blue/gray/8px tokens; host-owned chrome; Alex shirts/jeans/tax/shipping fixture; site timezone | assets/css/returns.css, browser-fixtures.php, screenshots; current test dates/IDs are a ledgered deviation from March demo dates |
| H06 | Six default reasons, accessible line-based reorder, old snapshot labels, paid Processing/Completed options, 1–365 days, two bases, plain address/allowed rich instructions | SettingsTest, EligibilityTest, settings browser save |
| H07 | Seven native WC emails, bounded configurable templates/placeholders, HTML/plain financial variants, persisted delivery/resend logs, private content excluded | NotificationTest, email editor browser check, email-overrides.md |
| H08 | Reused unmodified policy draft, edit URL, 180-day disableable retention, privacy tools, protected open/held records, default preservation/opt-in uninstall | PolicyTest, PrivacyLifecycleTest, browser policy reuse, retention dry run |
| H09 | Native collapsed admin UI, scoped responsive forms/queue, labeled fields/errors, keyboard viewer/focus restoration, RTL, bounded status messages | 390px customer/admin/email/policy/refund checks; six themes at 390/1440 with scoped axe. Real screen-reader/language-pack review remains unexecuted |
| H10 | Six connected planned journeys, PHP-rendered host integration, small progressive JS, no excluded Pro/demo features | Main gateway flow, rejection/manual/no-refund/uncertain/policy browser scenarios, source/package review |

Order-panel zero/one/multiple snapshots and real parent/variation exclusions have integration coverage. Native legacy/HPOS order metadata CRUD has integration coverage; no exhaustive browser certification of both host product/order editors is claimed. The package does not implement prototype demo scripts, external Tailwind/font CDNs, artificial payment timers or unrelated hidden controls.
