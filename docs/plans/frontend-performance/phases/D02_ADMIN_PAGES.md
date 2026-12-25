# D02 — Page-by-page admin asset ownership

## Objective

Review each administrative page and its partials individually, then assign CSS/JS to the smallest safe page or feature scope. This phase implements no generic page bundle without an explicit consumer map.

## Prerequisites

- D00 accepted.
- D01 shared asset contract accepted.
- [PAGE_MATRIX.md](../PAGE_MATRIX.md) is the checklist; update it with evidence during execution.

## Affected components

All `resources/views/admin/**` views and their controllers/routes, including AJAX partials. Preserve legacy WhatsApp Business and the Gateway WhatsApp/MCP split.

## Tasks

- [ ] D02-01 — Finance movement registration and transfer
  - Objective: Optimize `admin/book/index.blade.php`, its detail/category partials and `admin/transfermoney/index.blade.php`.
  - Depends on: D01-01, D01-02
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; shared money-input, Select2, date and batch flows.
  - Required reading: `admin/book/index.blade.php`, `modal-more-description.blade.php`, `search-category.blade.php`, `admin/transfermoney/index.blade.php`, money-input asset and relevant controller/route.
  - Affected flows: create income/expense batch, detail rows, category search, validation, idempotency and transfer.
  - Allowed scope: page-level CSS/JS loading and asset ownership.
  - Out of scope: finance calculations, DTO/Request/API contracts, transaction semantics or UI redesign.
  - Expected files / shared resources: book/transfer views and scoped assets.
  - Acceptance: Flatpickr, Select2, money input and Toastr work; AJAX category results still render; batch submit/cancel/validation behavior is unchanged; remove Yearpicker CSS from transfer only if no consumer is found.
  - Manual verification: inspect income, expense, multi-detail, category search and transfer flows in the browser.
  - Evidence: pending.
- [ ] D02-02 — Categories and roles
  - Objective: Review category page and all modal/recursive partials; confirm role page reachability.
  - Depends on: D01-01, D01-02
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: yes, after D01 accepted; category and role page writes are disjoint, but share global modal dependencies.
  - Required reading: all `admin/category/*.blade.php`, `admin/rol/index.blade.php`, category/role routes and controllers.
  - Affected flows: category create/edit/delete/enable, nested categories, role administration.
  - Allowed scope: page asset loading and empty stack cleanup.
  - Out of scope: permission model, category business rules and restoring commented routes.
  - Expected files / shared resources: category views and role view only if route is reachable.
  - Acceptance: all category modals, Select2, recursive categories and validation work; empty script push is removed; role view remains untouched unless a real route consumer is confirmed.
  - Manual verification: inspect category create/edit/delete/enable modals and nested categories in the browser.
  - Evidence: pending.
- [ ] D02-03 — Business settings and legacy WhatsApp Business
  - Objective: Review `admin/business/index.blade.php` and its WhatsApp modal.
  - Depends on: D01-01, D01-02
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: yes, with D02-02 after shared-layout acceptance; legacy WhatsApp flows remain protected.
  - Required reading: business view, `modal/modal-whatsapp.blade.php`, BusinessController and WhatsappController routes.
  - Affected flows: year/date filters, public report settings, QR generation/verification and business configuration.
  - Allowed scope: page-scoped Yearpicker/Flatpickr/legacy modal assets.
  - Out of scope: replacing WhatsApp Business with Gateway, changing contacts/notifications or business settings behavior.
  - Expected files / shared resources: business view and its existing modal.
  - Acceptance: Yearpicker and Flatpickr load only here where required; legacy WhatsApp QR flow, report controls and business form remain unchanged.
  - Manual verification: inspect business forms, date filters and legacy WhatsApp modal using the existing safe local state; no live WhatsApp call.
  - Evidence: pending.
- [ ] D02-04 — Annual and monthly closure pages
  - Objective: Review `admin/close_box/index.blade.php`, `admin/monthly_closure/index.blade.php` and every modal/contact partial.
  - Depends on: D01-01, D01-02
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; monthly contact modal, legacy WhatsApp Business and PDF preview paths overlap.
  - Required reading: all `admin/monthly_closure/**` views, `admin/close_box/index.blade.php`, closure controllers and routes.
  - Affected flows: year selection, date range, contact selection, send report, annual/monthly closure and AJAX contact fragments.
  - Allowed scope: page-specific CSS/JS and modal dependencies.
  - Out of scope: closure accounting rules, irreversible action semantics, report content and live message sending.
  - Expected files / shared resources: closure views and page assets.
  - Acceptance: Yearpicker/Flatpickr work; contact fragments load without duplicate assets; selection/loading/error states remain; closure confirmation and navigation are unchanged.
  - Manual verification: inspect closure screens, contact fragments and confirmation flow using safe local state; do not send real messages.
  - Evidence: pending.
- [ ] D02-05 — Book and yearly reports
  - Objective: Review `admin/report_book/index.blade.php`, `admin/report_yearly/index.blade.php` and `report_yearly/search.blade.php`.
  - Depends on: D01-01, D01-02
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: yes, after D01 accepted; report views have separate write sets.
  - Required reading: report views, AJAX result partial, ReportBookDiaryController and report routes.
  - Affected flows: date/category/year filters, AJAX results, print and PDF downloads.
  - Allowed scope: report-specific CSS/JS and result-fragment styling.
  - Out of scope: report totals, query behavior, PDF content or response contract.
  - Expected files / shared resources: report views and scoped assets.
  - Acceptance: date/year/category filters, AJAX result insertion, print and download still work; Yearpicker is only loaded on yearly report.
  - Manual verification: inspect date/year/category filters, AJAX results, print and download controls in the browser.
  - Evidence: pending.
- [ ] D02-06 — Dashboard and management
  - Objective: Review both dashboard entry pages independently.
  - Depends on: D01-01, D01-02
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; both pages consume chart/widget vendor assets.
  - Required reading: both dashboard views, DashboardController, chart plugins, Metronic widgets and their source.
  - Affected flows: statistics tables, Chart.js canvases and dashboard widgets.
  - Allowed scope: dashboard-only vendor scripts/styles and initialization.
  - Out of scope: dashboard calculations, data queries or visual redesign.
  - Expected files / shared resources: dashboard views and page-owned assets.
  - Acceptance: only required chart libraries/plugins load; all charts render with correct data; ordinary admin pages no longer download dashboard-only widgets; table styling is preserved.
  - Manual verification: open both dashboards, inspect charts/tables and browser console.
  - Evidence: pending.
- [ ] D02-07 — Users and profile pages
  - Objective: Review user list, search/modal fragments and profile update page.
  - Depends on: D01-01, D01-02
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: yes, after D01 accepted; no shared source writes with reports.
  - Required reading: all `admin/users/**` views, UserController, authorization middleware and routes.
  - Affected flows: list/search, create/edit/delete/enable, profile update and password change.
  - Allowed scope: page-level CSS/JS and modal dependency loading.
  - Out of scope: user authorization, validation, password policy or route changes.
  - Expected files / shared resources: users views and scoped assets.
  - Acceptance: Select2 and every modal works; profile password controls and validation work; unauthorized users remain blocked; no duplicate script initialization.
  - Manual verification: inspect user list, search, each modal and profile controls in the browser.
  - Evidence: pending.
- [ ] D02-08 — Gateway WhatsApp and MCP panel
  - Objective: Preserve the current separate tab structure and confirm asset loading per tab/state.
  - Depends on: D01-01, D01-02
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: yes, after D01 accepted; Gateway assets are isolated from other page work.
  - Required reading: Gateway index, WhatsApp tab, MCP tab, Gateway JS/CSS and controller/resource.
  - Affected flows: configured/unconfigured WhatsApp, QR lifecycle, status, disconnect, static MCP information.
  - Allowed scope: asset loading only.
  - Out of scope: Gateway API behavior, Evolution, MCP protocol or credentials.
  - Expected files / shared resources: Gateway panel views and existing page assets.
  - Acceptance: WhatsApp JS remains conditional on configured state; MCP does not load WhatsApp JS/CSS; no duplicate tab assets; all existing controls work.
  - Manual verification: inspect WhatsApp configured/unconfigured states and MCP tab without making live external calls.
  - Evidence: pending.

## Phase Acceptance

- Every reachable admin entry page in PAGE_MATRIX has a verified asset owner.
- All partials/AJAX fragments are manually inspected in their rendered insertion context.
- No finance, business, closure, user, report or Gateway behavior changes.

## Blockers

- Do not begin before shared layout dependencies are accepted.
