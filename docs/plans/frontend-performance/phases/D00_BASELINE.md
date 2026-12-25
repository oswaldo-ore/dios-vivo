# D00 — Baseline and page dependency map

## Objective

Establish a reproducible performance and behavior baseline before any runtime changes. Confirm the route/view/partial/asset map in [PAGE_MATRIX.md](../PAGE_MATRIX.md).

## Prerequisites

- Use the current local Dios Vivo environment with synthetic or non-sensitive data.
- Confirm exact `main`/feature commit under test and clean working state.
- No code or asset changes in this phase.

## Affected components

All 56 Blade views, `routes/web.php`, controllers returning those views, shared layouts, `public/assets`, `public/js`, `public/css`, `webpack.mix.js`.

## Tasks

- [ ] D00-01 — Capture browser baseline for every entry page
  - Objective: Record the current browser cost before any change.
  - Depends on: none
  - Complexity: high
  - Recommended agent: orchestrator with one read-only browser investigator if available
  - Parallelizable: no; baseline environment and cache settings must be consistent.
  - Required reading: [PAGE_MATRIX.md](../PAGE_MATRIX.md), [AUDIT.md](../../../audits/2026-12-25-frontend-performance/AUDIT.md).
  - Affected flows: every entry route in the page matrix, including login, admin pages, Gateway tabs and interactive close-box previews.
  - Allowed scope: browser DevTools/Lighthouse or equivalent local capture; screenshots; read-only runtime observation.
  - Out of scope: source changes, production access, real WhatsApp/Gateway requests, secrets or production data.
  - Expected files / shared resources: evidence under local task notes or an approved evidence location; do not commit HAR files containing cookies/tokens.
  - Acceptance: for each entry route, record CSS/JS/font/image request URL, initiator, resource size, transferred size, duration, cache status, console errors and screenshot. Record LCP/CLS and available INP/TBT/long-task metrics under consistent conditions. Mark routes that cannot be run and why.
  - Required tests: no source tests; runtime capture only.
  - Evidence: pending.
- [ ] D00-02 — Verify route, view, include and dynamic-fragment consumers
  - Objective: Complete reverse-reference mapping for all page-specific and shared resources.
  - Depends on: D00-01
  - Complexity: medium
  - Recommended agent: orchestrator
  - Parallelizable: no; shared layout and partial consumers overlap.
  - Required reading: [PAGE_MATRIX.md](../PAGE_MATRIX.md), `routes/web.php`, relevant controllers, all page views and partials.
  - Affected flows: admin navigation, AJAX fragments, PDF previews and DomPDF exports.
  - Allowed scope: read-only source tracing and browser DOM inspection.
  - Out of scope: deleting files or changing routes.
  - Expected files / shared resources: update the plan matrix only if source evidence requires it; preserve current baseline.
  - Acceptance: every entry page has a verified route/controller/view mapping; every pushed CSS/JS asset has a list of actual DOM consumers; dynamic partials and recursive includes are mapped; disabled/unreachable views are explicitly identified; unknown consumers remain marked unknown.
  - Required tests: none; source and runtime evidence.
  - Evidence: pending.
- [ ] D00-03 — Confirm bundle composition and production delivery
  - Objective: Distinguish repository file sizes from actual production transfer and identify plugin dependencies.
  - Depends on: D00-02
  - Complexity: medium
  - Recommended agent: read-only build investigator
  - Parallelizable: yes, after D00-02; no shared source writes.
  - Required reading: `package.json`, `webpack.mix.js`, Metronic bundle manifests/source where available.
  - Affected flows: all pages using global vendor assets.
  - Allowed scope: inspect current built assets, build output and server compression/cache headers locally.
  - Out of scope: changing dependencies or build configuration.
  - Expected files / shared resources: baseline evidence.
  - Acceptance: record raw size, compressed transferred size, source map output, cache headers, compression algorithm and the actual plugin/dependency map for global bundles. Do not assume a plugin is unused because a view does not import it directly.
  - Required tests: current `npm run prod` may be run only as a baseline and must not overwrite tracked generated assets without approval.
  - Evidence: pending.

## Phase Acceptance

- All reachable entry pages are captured or explicitly blocked.
- The 56-view matrix has verified consumer mappings or explicit unknowns.
- Baseline evidence distinguishes raw file size from transferred bytes.
- No runtime source or asset has been modified.

## Blockers

- Browser/runtime measurements require the owner's local environment; GitHub source access alone cannot provide them.
