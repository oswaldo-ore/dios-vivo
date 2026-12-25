# D03 — Vendor bundles, widgets and Laravel Mix

## Objective

Reduce unnecessary vendor JavaScript and build overhead without replacing Laravel Mix or breaking global plugin dependencies.

## Prerequisites

- D00 bundle composition and consumer mapping accepted.
- D01 shared JS contract accepted.
- D02 page asset owners identified.

## Affected components

`public/assets/plugins/global/plugins.bundle.js`, `public/assets/plugins/custom/datatables/datatables.bundle.js`, `public/assets/js/scripts.bundle.js`, `public/assets/js/widgets.bundle.js`, `public/assets/js/custom/widgets.js`, Metronic custom scripts, `webpack.mix.js`, `resources/js/**`, `resources/sass/**`, `package.json`.

## Tasks

- [ ] D03-01 — Audit Metronic vendor dependency graph
  - Objective: Map plugin contents, dependencies and first-party consumers before splitting or removing any bundle.
  - Depends on: D00-03, D01-02, D02-01 through D02-08
  - Complexity: high
  - Recommended agent: orchestrator plus read-only worker
  - Parallelizable: no; shared vendor dependency graph.
  - Required reading: bundle manifests/source maps if available, Metronic source, all first-party asset references and page matrix.
  - Affected flows: Select2, Flatpickr, SweetAlert, Toastr, jQuery, Bootstrap, Chart.js, ApexCharts, DataTables, Dropzone and modal controls.
  - Allowed scope: dependency analysis and proposed split boundaries.
  - Out of scope: deleting vendor files or upgrading Metronic.
  - Expected files / shared resources: dependency map and implementation proposal.
  - Acceptance: every retained plugin has at least one verified consumer or is justified as a true global dependency; dependency order is known; unused candidates have reverse-reference evidence.
  - Verification: read-only dependency and consumer evidence review.
  - Evidence: pending.
- [ ] D03-02 — Scope widgets and dashboard initializers
  - Objective: Stop downloading and running dashboard-only widget initializers on unrelated pages.
  - Depends on: D03-01, D02-06
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; shared Metronic widget bundle.
  - Required reading: `widgets.bundle.js`, `custom/widgets.js`, dashboard views and any widget DOM consumers.
  - Affected flows: dashboard statistics, charts, feeds, calendar and mixed widgets.
  - Allowed scope: page-scoped widget includes and minimal initialization boundaries.
  - Out of scope: widget redesign or changing chart data.
  - Expected files / shared resources: dashboard asset entry and shared layout.
  - Acceptance: dashboard widgets initialize once and render; non-dashboard pages do not download dashboard-only scripts; no console errors.
  - Manual verification: inspect both dashboards and confirm through the browser Network panel that non-dashboard pages do not request dashboard-only scripts.
  - Evidence: pending.
- [ ] D03-03 — Resolve DataTables and File Manager bundle usage
  - Objective: Decide whether DataTables and file-manager scripts are required by any active Dios Vivo page.
  - Depends on: D03-01, D00-02
  - Complexity: medium
  - Recommended agent: orchestrator
  - Parallelizable: yes, after D03-01; read-only consumer mapping.
  - Required reading: `datatables.bundle.js/css`, `custom/apps/file-manager/list.js`, every route/view and dynamic fragment.
  - Affected flows: dashboard table rendering and any file-manager route or hidden integration.
  - Allowed scope: dependency confirmation and page-scoped loading.
  - Out of scope: removing DataTables or File Manager before reverse-reference proof.
  - Expected files / shared resources: asset map and page stacks.
  - Acceptance: each DataTables/file-manager asset is either attached to a verified consumer or removed only after a separate explicit approval and regression evidence.
  - Manual verification: inspect table rendering and any existing sort/filter/pagination behavior; check for missing plugin errors.
  - Evidence: pending.
- [ ] D03-04 — Review Laravel Mix production output
  - Objective: Improve production build output, source map policy, versioning and caching without changing toolchain.
  - Depends on: D00-03, D01-02
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: yes, after vendor boundaries are approved; build configuration is a distinct write set.
  - Required reading: `webpack.mix.js`, `package.json`, Mix 6 documentation and current deployment asset serving.
  - Affected flows: all compiled `app.js` and `app.css` consumers.
  - Allowed scope: production-only build configuration, versioned asset references and cache policy.
  - Out of scope: Vite migration, dependency upgrades and generated bundle commits unless explicitly approved.
  - Expected files / shared resources: Mix config and layout references.
  - Acceptance: `npm run prod` succeeds; production asset references resolve; source maps are not published unless explicitly intended; browser cache invalidates on asset change; development workflow remains intact.
  - Verification: run the production build only if build configuration changes; manually inspect asset loading and cache behavior.
  - Evidence: pending.

## Phase Acceptance

- Vendor bundles have an evidence-backed page ownership map.
- Dashboard scripts are isolated.
- DataTables/File Manager disposition is evidence-backed.
- Mix production output and cache behavior are verified.

## Blockers

- No bundle splitting before plugin dependencies and page consumers are mapped.
