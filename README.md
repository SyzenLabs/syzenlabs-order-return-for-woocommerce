# Syzenlabs Order Return for WooCommerce

Self-hosted WooCommerce returns with a React merchant workspace, private evidence, staff review and native WooCommerce refunds.

## Admin development

The admin uses **JavaScript/JSX, React, shadcn/ui with Radix, Tailwind CSS 4, React Router, TanStack Query and Motion**. The build uses **`@wordpress/scripts` and webpack**, with WordPress's React and translation dependencies loaded from the generated `admin.asset.php`. It bundles the React 18 JSX helpers to retain WordPress 6.5 compatibility. The instructions editor uses Tiptap and loads with the settings route.

```sh
npm ci --ignore-scripts
npm run build
# Rebuild as source files change:
npm run dev
```

Use Node.js 22.22.2+, 24.15.0+ or 26+ and the Local site's PHP environment. Source lives in `admin/src/`; editable shadcn components are in `admin/src/components/ui/`, with aliases in `jsconfig.json` and CLI configuration in `components.json`. Production assets, the dependency manifest, RTL CSS, font and lazy chunks are shipped in `assets/build/`. Run a production build before distributing the plugin.

Styles are scoped to `#syzerma-admin`; the plugin retains the WordPress toolbar and sidebar. Fonts and scripts are self-hosted. Routes use hashes, so no server rewrite changes are needed. Existing menu, email and refund-preview links still work. React is the sole staff interface; missing workspace assets show a recovery notice. Queue and settings changes use authenticated REST adapters around the existing services. Financial previews, reconciliation, email resends and policy generation retain their existing nonce-protected PHP forms inside React.

## Verification

```sh
php scripts/lint.php
php scripts/test.php
SYZERMA_TEST_MODE=hpos php scripts/test.php
npm audit --omit=dev
```

Integration tests require the disposable WordPress databases configured by `tests/bootstrap.php`. They refuse to use the merchant database.

The browser suite needs the disposable legacy site running at `http://127.0.0.1:8897`, Chrome or Playwright Chromium, and `axe.min.js` in the existing test cache. In the Local site shell:

```sh
# First-time browser accounts and test image:
php scripts/browser-fixtures.php
# In a separate terminal, serve the disposable site:
SYZERMA_HTTP_MODE=legacy PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8897 \
  -t "$HOME/.cache/syzerma-order-return-tests/wordpress" scripts/test-router.php
# Fresh guarded fixtures are created automatically for each run:
npm run test:browser
```

The modern suite exercises filtering, pagination, bulk decisions, private photos/notes, rejection and closure without refund, gateway/manual/partial refunds, uncertain-payment reconciliation, email resend, policy draft reuse, settings persistence and save guards, errors/retry, keyboard focus, responsive widths and WCAG accessibility. Superseded admin Python scripts have been retired; customer, native WooCommerce email, host/theme and concurrency scripts remain under `tests/e2e/`.

The same suite can test a current ZIP installed into the disposable `wordpress-zip` site. Prepare its browser accounts with `SYZERMA_TEST_MODE=zip php scripts/browser-fixtures.php`, serve it using `SYZERMA_HTTP_MODE=zip` at the URL in its fixture configuration, then run `npm run test:browser:zip`. The ZIP run also removes/restores the copied stylesheet temporarily to verify recovery from incomplete files; it refuses to do this on the source checkout.

Run `npm run package` to rebuild the installable ZIP and SHA-256 manifest after a production build. The packager verifies the required compiled assets before writing the archive.

The [original design references](docs/designs/README.md) and [React migration design](docs/superpowers/specs/2026-11-07-react-admin-design.md) document the UI background and migration boundary.
