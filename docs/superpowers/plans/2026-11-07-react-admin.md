# React admin implementation plan

**Goal:** Replace the staff admin with a premium React workspace while preserving the existing services.
**Architecture:** React root on the two existing WordPress menu pages, authenticated REST adapters, hash routes and cached remote state. Preserve the financial POST adapters as server-rendered islands.
**Tech stack:** JavaScript/JSX, React, @wordpress/scripts with webpack, shadcn/ui, Tailwind, React Router, TanStack Query, Motion.
**Spec:** ../specs/2026-11-07-react-admin-design.md

## Global constraints

- JavaScript only, as explicitly requested. PHP 7.4+, WordPress 6.5+, WooCommerce 8+.
- Keep the live plugin path and existing customer-facing experience.
- Preserve capability, nonce, version and financial checks.
- Scope all admin styles; no external runtime fonts/scripts.

## Review focus

- Customer/anonymous users cannot read staff data or mutate settings.
- Malformed JSON cannot cause PHP warnings or bypass validation.
- Old detail/settings links and refund preview redirects open the correct route.
- Refetches and filter changes cannot retain stale bulk selections.
- Dialog focus, reduced motion and narrow widths remain usable.

## Tasks

- [x] 1. Write failing REST integration tests, implement validated staff REST adapters and run the targeted tests.
- [x] 2. Add the JSX build, editable shadcn primitives and scoped design tokens; mount the WordPress app with backwards-compatible initial routes.
- [x] 3. Implement live queue, filtering, counts, pagination, bulk confirmation and detail actions/notes/photos with preserved financial forms.
- [x] 4. Implement routed settings, inline validation, unsaved-change handling, policy/email/privacy links and storage feedback.
- [x] 5. Build, run regression suites and browser/accessibility checks, inspect screenshots, correct findings and document verification.
