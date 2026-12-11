# React merchant workspace

Updated 7 November 2026. The user selected JavaScript/JSX and required `@wordpress/scripts` with webpack.

## Files and boundaries

- `admin/src/main.jsx`: React root, hash routing, WordPress-compatible old-link handling, navigation and error boundary.
- `admin/src/pages/`: queue, detail, routed settings and their focused components.
- `admin/src/components/ui/`: editable shadcn primitives backed by Radix.
- `admin/src/styles.css`: scoped visual system, responsive layouts, native form styling and reduced motion.
- `admin/src/lib/api.js`: nonce-authenticated same-origin REST calls and shared bootstrap query.
- `src/Admin/Rest.php`: capability checks, input validation, bounded queue queries and adapters to existing services.
- `src/Admin/App.php` and `src/Support/Assets.php`: WordPress mount, dependency manifest and asset loading.
- `webpack.config.cjs` and `postcss.config.cjs`: WordPress Scripts configuration, aliases, JSX compatibility, lazy settings chunks and scoped Tailwind.

React is the sole staff interface and owns the queue, detail, notes, evidence dialog, return decisions, bulk confirmation and settings editing. The former PHP queue/detail/settings screens, native list table, settings POST handler and admin-only CSS/JavaScript have been retired. An incomplete build shows a single recovery notice; the old settings URL remains a hidden compatibility entry point. Financial and policy/notification commands deliberately retain the existing reviewed server templates and POST adapters. These forms are rendered only by staff-authorized endpoints; untrusted customer HTML never enters the native form island. Business statuses, stale-version checks, gateway idempotency, private photo authorization and refund confirmation semantics remain in the existing PHP services.

## UI behavior

Keep the native WordPress shell with a single Returns entry and no plugin submenus. Settings navigation lives in the workspace tab; notification configuration uses one Manage emails action. The order delivery field appears only for delivery-based policy or an existing recorded timestamp. Use a warm neutral canvas, white panels, deep teal actions and restrained citrus accents. Counts come from store records. Table filters and pagination live in the URL, while server state uses TanStack Query. Pending requests alone can be selected for bulk decisions. Selection clears when the result set changes.

Settings drafts survive section changes and warn before leaving the settings route or closing the page. Saving disables the form and the rich editor to avoid losing edits entered during an active request. Detail queries avoid background focus refetches so financial form drafts are not reset when staff switch browser windows.

Dialogs trap focus, close with Escape where appropriate and restore focus. The skip link focuses the stable main landmark without changing the hash route. Motion respects the operating system's reduced-motion preference. Narrow screens render return records as stacked rows without horizontal page overflow. WordPress Scripts generates RTL CSS alongside the regular stylesheet.

## Dependency review

The runtime dependency audit is checked separately from build tooling. The current WordPress Scripts toolchain has transitive development-only advisories; `serialize-javascript` is overridden to the patched 7.1 release to remove its high-severity advisory without forcing a WordPress Scripts downgrade. Build and browser checks verify the override. Do not run `npm audit fix --force` as a substitute for checking compatibility.

See the repository README for repeatable build, PHP and browser verification commands.
