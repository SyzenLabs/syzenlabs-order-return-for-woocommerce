# React admin workspace

Convert the existing staff administration to a polished React application. The user requested React, shadcn/ui, routing and smooth animation, delegated visual decisions, and explicitly chose JavaScript rather than TypeScript.

Use JavaScript/JSX, @wordpress/scripts with webpack, React Router hash routing, TanStack Query, Radix-backed shadcn/ui components, Tailwind and Motion. Keep the WordPress toolbar/sidebar; build a distinctive workspace inside the plugin's own area. Use warm neutral backgrounds, deep teal, restrained citrus accents, compact typography, fine borders, generous hierarchy and purposeful motion. Support reduced motion and keyboard interaction.

## Architecture and approaches

A CSS-only refresh would leave the requested technology migration incomplete. A separate hosted application would complicate WordPress authentication and distribution. Build a bundled, self-hosted React admin with authenticated REST adapters around the existing PHP services. This is the implementation choice following the user's request to use design judgment.

Routes: return queue, return detail and seven settings sections. Preserve old WordPress links, bounded filtering/pagination, six business statuses, version checks, bulk approvals/rejections, private notes, private photos, return settings, policy generation and notifications. Real counts only; no simulated analytics. Cache remote state with explicit pending/error/empty/success handling.

Reuse existing reviewed refund/reconciliation/notification and policy POST forms as server-rendered islands inside the React views; preserve previews, action nonces, idempotency keys and financial confirmations. Do not rewrite financial services as part of a visual migration. The REST boundary requires manage_woocommerce and validates every accepted input. CSS resets and Tailwind styles must be scoped away from WordPress and customer screens. Ship built assets and source/build instructions.

## Validation

Exercise permission denial, malformed input, literal searches, pagination, stale transitions, private note saving and settings validation through REST integration tests. Run the existing PHP suite in legacy and HPOS modes, PHP lint/coding standards, the production JS build, dependency audit and browser checks including real workflows, history/reload, mobile widths, reduced motion and accessibility.
