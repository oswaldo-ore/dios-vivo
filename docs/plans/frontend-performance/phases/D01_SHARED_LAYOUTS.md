# D01 — Shared layouts and global asset boundaries

## Objective

Reduce unnecessary shared-layout requests while preserving the visual shell, authentication, page-specific plugin availability and script execution order.

## Prerequisites

- D00 accepted.
- Every global asset has verified page consumers.
- No asset is removed solely from static file size.

## Affected components

`resources/views/layout/app.blade.php`, `layout/template.blade.php`, `layout/parts/link.blade.php`, `layout/parts/scripts.blade.php`, `layout/parts/aside-menu.blade.php`, `layout/parts/wrapper.blade.php`, `resources/views/layouts/app.blade.php`, authentication views.

## Tasks

- [ ] D01-01 — Define shared CSS core and page vendor styles
  - Objective: Separate true shell styles from page-specific vendor CSS.
  - Depends on: D00-01, D00-02
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; CSS cascade and all admin pages share the same layout.
  - Required reading: `layout/parts/link.blade.php`, `layout/app.blade.php`, [PAGE_MATRIX.md](../PAGE_MATRIX.md).
  - Affected flows: admin shell, login, dashboards, all pages using tables/selectors/date pickers.
  - Allowed scope: approved CSS inclusion changes and narrowly required asset organization.
  - Out of scope: redesign, Bootstrap/Metronic upgrade, broad CSS purge.
  - Expected files / shared resources: shared layout and page CSS stacks.
  - Acceptance: DataTables, Yearpicker and any other vendor styles load only on verified consumers; core Metronic styles remain available where needed; cascade/order is documented; login/public layout does not inherit admin-only styles unless proven necessary; screenshots show no visual regression.
  - Required tests: route view rendering, visual checks for every page matrix entry, dashboard table, Select2, datepicker, modal and responsive navigation.
  - Evidence: pending.
- [ ] D01-02 — Define shared JavaScript core
  - Objective: Keep only truly global dependencies and shared helpers in the shared script partial.
  - Depends on: D00-02
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; global dependency order affects every page.
  - Required reading: `layout/parts/scripts.blade.php`, `layout/app.blade.php`, all `@push('js')` consumers.
  - Affected flows: Toastr session messages, `getFormatNumber`, jQuery/AJAX, Bootstrap, Select2, SweetAlert and every modal.
  - Allowed scope: page-stack movement and extraction of narrowly scoped initialization.
  - Out of scope: rewriting business JS, changing AJAX contracts, blindly adding `defer`/async.
  - Expected files / shared resources: shared scripts partial and page-specific stacks.
  - Acceptance: each page loads required dependencies once and in correct order; no duplicate initialization; Toastr session messages and `getFormatNumber` remain available to current consumers; all modal/date/select controls work.
  - Required tests: browser smoke of each page group, JS console clean, focused feature tests for affected route rendering.
  - Evidence: pending.
- [ ] D01-03 — Separate authentication layout assets
  - Objective: Avoid loading the full admin asset set on login/password confirmation if those screens do not need it.
  - Depends on: D01-01, D01-02
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: no; layout inheritance and auth UI share templates.
  - Required reading: `auth/login.blade.php`, `auth/passwords/confirm.blade.php`, `layouts/app.blade.php`, `layout/app.blade.php`.
  - Affected flows: guest login, password confirmation, password reset, registration and verification.
  - Allowed scope: layout/asset boundary only.
  - Out of scope: auth controller, route, session, CSRF or authentication behavior changes.
  - Expected files / shared resources: authentication layout and its styles/scripts.
  - Acceptance: all auth screens render and submit as before; login no longer downloads unrelated admin-only assets where not required; CSRF, validation errors and redirects remain correct.
  - Required tests: auth feature tests and visual checks for login, confirm, reset, register and verify pages.
  - Evidence: pending.

## Phase Acceptance

- Global assets are justified by verified consumers.
- Every admin and authentication page retains required CSS/JS and behavior.
- No script-order or visual regression is present.

## Blockers

- Requires D00 consumer mapping and browser baseline.
