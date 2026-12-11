# Design reference index

The **current staff admin** is the React workspace documented in [React admin development](../admin/react-workspace.md), with tokens in `admin/src/styles.css` and screenshots under `docs/admin/screenshots/`. The staff, settings and integration admin prototypes below are historical references. Their visual layouts and blue admin palette were superseded on 7 November 2026.

The customer-portal references still describe the customer-facing experience. Original workflow and financial requirements remain useful background; use the current implementation and tests for staff interactions.

Downloaded from [Stitch project 8776734224410825316](https://stitch.withgoogle.com/projects/8776734224410825316) on 31 October 2026.

Start with the [implementation plan](../2026-10-30-free-version-implementation-plan.md) and [design-to-implementation handoff](../2026-10-31-design-implementation-handoff.md). **The plan and handoff corrections take precedence over prototype behavior.** Remaining export defects are recorded there.

[Historical visual launcher](index.html) · [Original manifest and checksums](manifest.json) · [Customer / historical prototype tokens](DESIGN.md) · [Original prototype verification](verification/README.md)

| Selected workspace | HTML | Screenshot | Plan tasks |
|---|---|---|---|
| Staff returns | [Open](staff-workspace/code.html) | [JPEG](staff-workspace/screen.jpg) | 4, 7, 8 |
| Customer portal | [Open](customer-portal/code.html) | [PNG](customer-portal/screen.png) | 3, 5, 6 |
| Settings/policy/privacy | [Open](settings/code.html) | [PNG](settings/screen.png) | 3, 9, 10 |
| WooCommerce notifications | [Open](emails/code.html) | [PNG](emails/screen.png) | 9 |
| WooCommerce controls/handoff | [Open](integration-handoff/code.html) | [PNG](integration-handoff/screen.png) | 3, 7, 11 |

Each folder contains raw downloaded `code.html`, a screenshot, and `source.json`. Screenshots show exported initial views; state controls in HTML reveal additional prototype views. The HTML uses remote fonts/Tailwind and may need internet access. Screenshots remain available offline.

Original/intermediate exports and old browser captures are preserved in the [history archive](../archive/2026-10-31-stitch-design-history.zip). The active directory contains only the five selected workspaces. The Stitch canvas itself still includes superseded frames; select only the IDs in the manifest.

