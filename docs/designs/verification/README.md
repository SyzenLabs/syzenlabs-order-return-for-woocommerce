# Design handoff verification

Date: 2026-10-31.

## Current packaging checks

Five selected screen resources were freshly read from Stitch MCP and their HTML and screenshot files downloaded through `download_file`. All five screenshots were decoded and verified with Pillow. Source resource IDs, image dimensions, file sizes and SHA-256 hashes are in [manifest.json](../manifest.json). This verifies the downloads and package contents, not plugin functionality.

The original/intermediate local files were archived before removal. The history ZIP passed its CRC/integrity check; its entry count, size and SHA-256 are in the [archive record](../../archive/2026-10-31-stitch-design-history.json).

## Existing UI evidence and limits

[Historical browser evidence](historical-browser-evidence.json) and [interaction cases](interaction-cases.json) preserve targeted checks from the design revision. Their `clean/…` paths identify the old staging layout preserved in the archive. They are not a fresh passing suite, and they contain failures. The latest staff DOM edit was not retested on mobile.

The customer and settings layouts fit the tested 1440/390 widths. Email/integration layouts still had narrow-width overflow. Financial/reconciliation behavior, fixture consistency, explicit refund-mode email variants, and some required UI states remain incomplete. See [mandatory implementation corrections H01–H10](../../2026-10-31-design-implementation-handoff.md#mandatory-implementation-corrections).

No WordPress runtime, WooCommerce integration, payment/email delivery, full accessibility audit, build, or release test is claimed. Implement and validate the plan's acceptance cases in the build session.

The Stitch canvas retains superseded instances because the connected MCP has no individual-screen delete operation. Only the five selected IDs in the manifest belong to this active local handoff.

