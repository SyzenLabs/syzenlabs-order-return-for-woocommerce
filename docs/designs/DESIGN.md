---
name: Syzenlabs Canonical Free Returns
colors:
  primary: '#2563EB'
  primary-container: '#2563EB'
  surface-tint: '#2563EB'
  on-primary: '#FFFFFF'
  on-primary-container: '#FFFFFF'
  secondary: '#1D4ED8'
  background: '#F4F4F5'
  on-background: '#18181B'
  surface: '#FFFFFF'
  surface-bright: '#FFFFFF'
  surface-dim: '#F4F4F5'
  surface-container-lowest: '#FFFFFF'
  surface-container-low: '#FAFAFA'
  surface-container: '#F4F4F5'
  surface-container-high: '#E4E4E7'
  surface-container-highest: '#D4D4D8'
  on-surface: '#18181B'
  on-surface-variant: '#52525B'
  outline: '#71717A'
  outline-variant: '#D4D4D8'
  error: '#B91C1C'
  on-error: '#FFFFFF'
rounded:
  DEFAULT: 0.5rem
  lg: 0.5rem
spacing:
  space-xs: 4px
  space-sm: 8px
  space-md: 12px
  space-lg: 16px
  space-xl: 24px
  space-2xl: 32px
---
# Customer UI contract and historical admin prototype tokens

The tokens above remain the customer-facing reference. The staff admin visual guidance below is historical: the React admin uses the teal/citrus tokens in `admin/src/styles.css`. See `docs/admin/react-workspace.md` for current staff components and navigation. Original behavior and accessibility requirements remain relevant; they do not require retaining the old PHP screens.
Use the existing modern shadcn-style visual direction. Primary #2563EB, hover #1D4ED8, canvas #F4F4F5, surface #FFFFFF, text #18181B, muted #52525B, border #D4D4D8. Inter with system fallback; 13px admin, 16px customer body. 8px control/card corners, 4/8/12/16/24/32px spacing. Table cells 12px vertical; min row 56px, expanding for long text. WordPress's actual 160px sidebar and 32px desktop toolbar are host context; use native mobile collapsed admin menu, never a custom 240/56 SaaS shell. Example ACME theme chrome is outside plugin ownership; annotate in handoff only. No conflicting purple or alternative primary tokens.
Components named syzerma/button, syzerma/notice, syzerma/status-badge, syzerma/return-row, syzerma/dialog, syzerma/photo-viewer, syzerma/form-control. Document default/hover/focus/disabled/loading/error/success. Six business statuses only: Pending, Approved, Rejected, Received, Refunded, Completed. Operation processing/failure/uncertainty are notices, never business statuses. Explicit readable status labels, not color alone.
All fields have for/id associations; checkbox/icon names; fieldset/legend for methods; linked errors/error summary; aria-live results. Dialog semantics, initial focus, focus trap, Escape unless an active financial operation makes dismissal unsafe, return focus. Buttons target 44px on mobile. Keyboard photo next/previous, real alt, selected src. Text uses textContent; no unsafe typed-content HTML injection. Explicit 390px layouts: no page overflow; responsive card rows, stacked forms, full-width dialogs, long translated/RTL/currency states.
Shared fixture: Alex Morgan, alex.morgan@example.com; order #10482 placed March 24, 2026 at 10:14; request RMA-2026-1042 submitted March 28, 2026 at 14:22; all times 24-hour site timezone. Relaxed Tailored Linen Shirt, Coastal Blue / M, SKU LIN-BLU-M, 2 x $30 = $60 plus $6 recorded tax; Straight-Leg Selvedge Jeans, Dark Indigo / 32x32, SKU JEA-IND-32, $70 + $7 recorded tax; shipping $5; order total $148. Only both shirts selected; maximum request refund $66. Reason Wrong size, one request-level reason. Merchant example address Acme Returns, 123 Market Street, Austin, TX 78701, United States, configurable and never a Syzenlabs fulfillment service.
Free scope excludes labels, QR, carriers/tracking/pickup, SMS/wallet/PDF/slips, store credit/bonuses/exchanges/warranty promises, warehouse bays/grades/inspectors/scanners, analytics/export/manual staff requests/chat/cancellation, bulk receive, arbitrary statuses. Ordinary WordPress Analytics host navigation and store footer remain allowed.
Workflow: Pending approve/reject. Approval sends merchant instructions only, no payment. Approved mark received. Received review gateway refund, record externally paid refund, close without refund. Refunded complete return without new payment. Rejected/Completed read-only resolution, authorized staff internal notes allowed. Explicit refund-only optional restock, never on completion. Shipping/fees excluded from Free refund. No guaranteed payout timing.
