# WordPress.org Plugin Review — Syzenlabs Order Return for WooCommerce

> **Preliminary static triage only — NOT a completed human/AI or runtime review.** All findings below are **review candidates**, not established policy violations. A reviewer must trace reachable code paths, confirm applicability, and validate fixes before submission.

## Review metadata

- **Source scanned:** `dist/syzenlabs-order-return-for-woocommerce-1.0.0.zip`
- **Directory slug used:** `syzenlabs-order-return-for-woocommerce` (explicit --slug)
- **Main plugin file:** `syzenlabs-order-return-for-woocommerce.php`
- **Date:** 2026-10-31
- **Methods:** read-only lexical/code-pattern triage and URL inventory; no WordPress/PHP execution, no Plugin Check or PHPCS

## Candidate summary

- **Distinct review categories with hits:** 2
- **Hit locations:** 7
- **Grouped High candidates:** 1; **Medium:** 1; **Low:** 0
- **Confirmed blockers:** Not determined; complete an evidence-based review before assigning a verdict.

## Candidate issues (verify before filing as confirmed)

### CAND-001 — Plugin installation/activation/deactivation action

- **Scanner ID:** `PLUGIN_ACTIVATION`
- **Status / confidence:** Needs manual verification / Low (lexical finding only)
- **Potential severity if confirmed:** High
- **Rule / practice:** Technical review concern: changing active plugins
- **Matched locations:** 1

**Locations and evidence:**

- `uninstall.php:3` — `if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }`

**Suggested fix if confirmed:** Require a separate, explicit user-initiated action and operation-specific capabilities (install_plugins/activate_plugins/deactivate_plugins). Prefer Requires Plugins for dependencies.

**Retest:** Verify the full containing function, request entry point, permission/consent conditions, and an actual runtime path as applicable.

### CAND-002 — Dynamic echo may lack context-appropriate escaping

- **Scanner ID:** `ECHO_UNESCAPED`
- **Status / confidence:** Needs manual verification / Low (lexical finding only)
- **Potential severity if confirmed:** Medium
- **Rule / practice:** Technical review concern: escaping late
- **Matched locations:** 6

**Locations and evidence:**

- `templates/emails/plain/return-status.php:6` — `echo $data['return_id'] . "\n" . $outcome . "\n" . $data['status'] . "\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.`
- `templates/emails/plain/return-status.php:7` — `foreach ( $data['items'] as $item ) { echo $item['quantity'] . ' × ' . $item['name'] . "\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.`
- `templates/emails/plain/return-status.php:9` — `if ( 'approved' === $kind ) { echo $data['return_address'] . "\n" . wp_strip_all_tags( str_replace( array( '</p>', '<br>', '<br />' ), "\n", $data['instructions'] ) ) . "\n\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEsca`
- `templates/emails/plain/return-status.php:10` — `if ( 'rejected' === $kind ) { echo $data['rejection_reason'] . "\n\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.`
- `templates/emails/plain/return-status.php:11` — `if ( 'completed' === $kind && ! $data['refund_id'] ) { echo $data['resolution'] . "\n\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.`
- `templates/emails/plain/return-status.php:12` — `if ( in_array( $kind, array( 'refunded', 'completed' ), true ) && $data['refund_id'] ) { echo $data['refund_amount'] . ' · ' . $data['refund_mode'] . "\n\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.`

**Suggested fix if confirmed:** Inspect output context and all upstream code; use esc_html/esc_attr/esc_url or a wp_kses allowlist for expected HTML. Avoid escaping too early.

**Retest:** Verify the full containing function, request entry point, permission/consent conditions, and an actual runtime path as applicable.

## External host inventory (all string occurrences; NOT proof of network traffic)

| Host | String locations | Readme mention |
|---|---|---|
| `fsf.org` | `LICENSE.txt:5` | not found (check service name) |
| `www.gnu.org` | `LICENSE.txt:307`, `readme.txt:10`, `syzenlabs-order-return-for-woocommerce.php:13` | yes (literal only) |

**For actual external services only:** determine operator, purpose, trigger, request/response data, opt-in state, account requirement, accurate `== External services ==` disclosure, and verified direct Terms/Privacy links. Exclude static docs links and unused strings from real-service counts.

## Required manual review before submission

- [ ] Trace all Pro/license/trial/quantity gating to reachable free-code functionality; compare every free readme/FAQ/screenshot claim to working code.
- [ ] Verify each PHP and JS network call, payload, consent and disclosure; inspect compiled assets/source maps and runtime traffic.
- [ ] Trace REST routes, AJAX handlers and plugin installation actions for precise capabilities and nonces.
- [ ] Check JSON/REST arg schemas, input validation, SQL, late escaping and private file outputs.
- [ ] Check executable templates, core includes, output buffers, install/upgrade DB schemas, paths, i18n and filename portability.
- [ ] Run Plugin Check and PHPCS/WPCS where available, review false positives, and record exact output.
- [ ] Test in disposable WordPress with WP_DEBUG enabled, including no-license/free and opt-out states.
- [ ] Confirm publication ZIP contains the runtime assets/source required and no unnecessary or sensitive files.

## Exclusions and limitations

- SVN commits, trunk/tags, version bumps and release correspondence are **out of scope**.
- Lexical matches are not proof of reachability, intent, authorization, privacy violation or missing functionality.
- Reviewer historical case examples are for pattern recognition only, not findings in this plugin.

## Primary references

- [Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/)
- [WordPress.org Common Issues](https://developer.wordpress.org/plugins/wordpress-org/common-issues/)
- [Plugin Check](https://wordpress.org/plugins/plugin-check/)
- `references/reviewer-cases.md` in this skill (historical WordPress.org emails; reviewer messages only)
