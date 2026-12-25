# Frontend performance — page-by-page asset loading

**Status:** Planning proposal. Runtime implementation is not authorized by this PR.

## Objective and requirements

Reduce the initial CSS/JavaScript transferred and executed for each Dios Vivo page by loading only the assets required by that page or feature. Preserve current visual design, business behavior, authentication, integrations, report output and legacy WhatsApp Business flows.

The plan covers every tracked Blade view (56 at the audited `main` baseline), its layout inheritance, partial/include graph, route/controller entry point, page-specific assets, and the shared vendor bundles. See [PAGE_MATRIX.md](PAGE_MATRIX.md) for the complete file-by-file coverage list and [the static audit](../../audits/2026-12-25-frontend-performance/AUDIT.md) for confirmed observations.

## Scope

- Laravel Blade layouts, page views, partials, AJAX-rendered fragments and PDF/HTML preview templates.
- Existing Laravel Mix 6 / Webpack build and public assets.
- Global and page-level CSS/JS, Metronic vendor bundles, widgets, DataTables, Flatpickr, Yearpicker, Select2, SweetAlert, Toastr, Chart.js and money-input usage.
- Images, logos, fonts, cache/versioning, compression and browser loading behavior.
- Page-by-page regression and performance measurements.

## Exclusions

- No Vite migration or frontend framework rewrite.
- No Metronic replacement or redesign.
- No backend business logic, API contract, database or route behavior changes except a separately approved correction strictly required by asset loading.
- No broad removal of public assets based only on age, size or lack of direct import.
- No migration of legacy WhatsApp Business.
- No changes to Gateway/MCP behavior or credentials.
- No dependency upgrades unless separately justified and approved.
- No deletion of PDF/report assets without confirming the relevant DomPDF/HTML preview path.

## Current state and audit references

- [Static frontend asset-loading audit](../../audits/2026-12-25-frontend-performance/AUDIT.md).
- [Page-by-page source inventory](PAGE_MATRIX.md).
- Baseline commit: `e605b9954332d5e92ef687bea4b4b9f8d61d8ffa`.
- Laravel Mix 6 currently compiles `resources/js/app.js` and `resources/sass/app.scss`; `sourceMaps()` is always configured.
- Admin `layout.app` includes global `link.blade.php` and `scripts.blade.php`, then renders page stacks. Login also extends this layout; other Laravel UI auth pages use `layouts.app`.
- The initial static bundle-size inventory is recorded in D00. Those are repository file sizes, not measured browser transfer sizes.

## Proposed solution and decisions

1. Keep Laravel Mix 6 and Webpack. Use existing Blade stacks and current public asset conventions before adding a new build architecture.
2. Establish browser baselines before changing load order, vendor composition, CSS or image files.
3. Define a small shared asset core. All other assets must have an explicit page/feature owner.
4. Keep global dependencies only when the rendered page matrix proves they are required across the shared layout.
5. Treat Metronic bundles as opaque until their plugin dependency graph and actual consumers are mapped. No blind tree-shaking or bundle deletion.
6. Split dashboard widgets from ordinary admin pages. Keep their existing initialization order and verify every chart/widget.
7. Keep WhatsApp and MCP as separate page concerns. Preserve the already-scoped `gateway-whatsapp.css` and conditional `gateway-whatsapp.js`; MCP must not inherit WhatsApp-specific assets.
8. Keep interactive HTML close-box previews distinct from DomPDF-generated PDF templates. Their dependencies and verification differ.
9. Preserve current CSS cascade and script dependency order. Defer/async changes are allowed only after confirming inline consumers and execution ordering.
10. Optimize logos/fonts and production cache/compression only after capturing actual requests and rendered output.

## Affected flows and risks

- Login and password confirmation.
- Admin shell navigation and responsive layout.
- Dashboard and management charts.
- Finance movement registration and transfer.
- Category, business, user and profile administration.
- Book and yearly reports, monthly and annual closure.
- WhatsApp assistant and generic MCP information page.
- AJAX fragments and modal partials.
- Interactive close-box confirmation previews.
- DomPDF book/closure exports and email/report generation.

Primary risks: missing global plugin dependencies, CSS cascade changes, script-order races, broken modals/select2/date pickers, broken dashboard charts, unstyled tables, broken print/PDF output, and accidental regression in legacy WhatsApp Business. Each risk is paired with page-level acceptance in the phases and matrix.

## Prerequisites and approval gates

- D00 is read-only and must capture the local browser baseline for every route group before implementation.
- Each phase has explicit page scope and acceptance.
- Runtime code, asset deletion, bundle configuration, dependencies, merge and deployment require separate explicit approval after the plan is reviewed.
- No live external WhatsApp/Gateway call is required for this frontend task.
- Use the existing local environment and non-sensitive data. Never use production credentials/data.
- If the local app or browser capture is unavailable, record the blocker; do not invent performance results.

## Phase index

- [ ] [D00 — Baseline and page dependency map](phases/D00_BASELINE.md)
- [ ] [D01 — Shared layouts and global asset boundaries](phases/D01_SHARED_LAYOUTS.md)
- [ ] [D02 — Page-by-page admin asset ownership](phases/D02_ADMIN_PAGES.md)
- [ ] [D03 — Vendor bundles, widgets and Laravel Mix](phases/D03_BUNDLES_AND_BUILD.md)
- [ ] [D04 — PDF previews, CSS, fonts and images](phases/D04_PDF_CSS_MEDIA.md)
- [ ] [D05 — Runtime regression and performance acceptance](phases/D05_ACCEPTANCE.md)

## Verification and rollback strategy

- Capture the same browser/device/network conditions before and after.
- Record request URL, initiator, cache state, transferred bytes, resource size, duration and page owner for CSS/JS/font/image resources.
- Record navigation timing, LCP, CLS, INP/TBT where available, long tasks and JS errors; do not set arbitrary percentage targets before the baseline.
- Compare screenshots and manually exercise every page's primary workflow.
- Do not add or run automated tests for this asset-loading task. Use manual page review, browser Network inspection and console inspection; run `npm run prod` only when build configuration changes.
- Keep each implementation phase independently reversible. Restore the prior asset inclusion when a page regression cannot be corrected within scope.
- No phase is complete from a successful build alone.

## Current status and resume

- Active phase: D00 pending local runtime baseline.
- Authorized execution scope: documentation and planning only; runtime changes pending separate approval.
- Resume at the first unchecked task. Do not mark any implementation task complete based on this PR.

History: [HISTORY.md](HISTORY.md)
