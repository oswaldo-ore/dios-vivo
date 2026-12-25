# Frontend performance — page-by-page asset loading

**Status:** F01 implemented on the existing plan branch; browser acceptance is pending.

## Objective

Reduce unnecessary CSS and JavaScript downloads and execution on Dios Vivo pages. Keep the existing Laravel Blade, Metronic and Laravel Mix 6 architecture. Preserve page appearance and all existing business flows.

The baseline audit covers 56 tracked Blade templates. [PAGE_MATRIX.md](PAGE_MATRIX.md) reconciles that baseline and the F01 asset partials. [AUDIT.md](../../audits/2026-12-25-frontend-performance/AUDIT.md) records the baseline observations; [F01](phases/F01_SHARED_ASSETS.md) records the implementation, evidence and acceptance status.

## Scope

- Shared Blade layouts and asset stacks.
- Page-specific CSS/JS and Metronic vendor bundles.
- Dashboard widgets and charts.
- AJAX fragments, modal partials and authentication screens.
- Interactive HTML close-box previews and DomPDF templates.
- Images, fonts and build/cache settings only when evidence shows a worthwhile improvement.

## Out of scope

- Vite migration, frontend framework rewrite, Metronic replacement or redesign.
- Backend/business logic, APIs, database, routes and integrations.
- Gateway/MCP behavior and legacy WhatsApp Business behavior.
- Dependency upgrades or broad asset deletion.
- Automated tests: do not add or run Pest, PHPUnit, browser automation or the application test suite for this task.

## Implementation rules

1. Keep Laravel Mix 6. Do not restructure the build unless a specific measured problem requires it.
2. Assign every loaded asset to either the shared shell or a specific page/feature.
3. Keep only proven cross-page dependencies in shared layouts.
4. Trace real consumers, route reachability, inline scripts and dynamic fragments before moving or removing assets.
5. Treat Metronic vendor bundles as opaque until their dependencies and consumers are understood. Never remove a bundle based on file size alone.
6. Preserve CSS cascade and JavaScript dependency order. Do not add `defer` or `async` blindly.
7. Keep dashboard widgets on dashboard pages where possible.
8. Keep WhatsApp and MCP asset ownership separate. Preserve the existing conditional WhatsApp assets; MCP must not inherit WhatsApp-specific assets.
9. Keep interactive HTML close-box previews separate from DomPDF-generated templates.
10. Do not optimize logos, fonts, compression, cache or source maps as a mandatory task. Do so only when the browser evidence justifies it.

## Work phases

- [ ] [F01 — Shared assets and layouts](phases/F01_SHARED_ASSETS.md)
- [ ] [F02 — Page-by-page optimization](phases/F02_PAGE_OPTIMIZATION.md)
- [ ] [F03 — Vendor bundles and media](phases/F03_BUNDLES_MEDIA.md)
- [ ] [F04 — Final manual review](phases/F04_FINAL_REVIEW.md)

## How to verify

Use the local application and browser manually. Compare the same representative pages before and after:

- Browser Network: which CSS/JS/fonts/images load, their initiators, transfer sizes and durations.
- Browser console: missing dependencies and JavaScript errors.
- Visual and interaction review: page appearance and the main existing interaction on each changed page.
- PDF review only for PDF/preview templates that were changed.

No automated tests are required or permitted as part of this task. A production build is a build operation, not a test; run `npm run prod` only if build configuration or compiled entry points are changed.

Avoid repeating the same full review after every small edit. Verify the affected page when changing it, then perform one final pass across the pages changed by the work.

## Approval boundary

Authorization covers F01 on `docs/frontend-performance-audit-plan`, including one local commit. F02–F04, a remote push, merge, and deployment require separate approval. Use local non-sensitive data; never use production credentials.

## Current status

- Source coverage: all 58 current templates, including the two new partials.
- Evidence: local HTTP asset measurements for login and server-side HTML inspection. Browser acceptance is still open.

History: [HISTORY.md](HISTORY.md)
