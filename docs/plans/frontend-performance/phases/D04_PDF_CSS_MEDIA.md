# D04 — PDF previews, CSS, fonts and images

## Objective

Reduce non-essential style/font/image requests and keep HTML preview assets separate from DomPDF output.

## Prerequisites

- D00 baseline accepted.
- D01 layout boundaries accepted.
- PDF routes and rendering mechanisms mapped.

## Affected components

`resources/views/pdf/**`, `resources/views/layout/parts/link.blade.php`, `resources/views/layout/parts/scripts.blade.php`, `public/css/**`, `public/assets/css/**`, `public/assets/media/**`, font assets and external font references.

## Tasks

- [ ] D04-01 — Isolate interactive close-box preview assets
  - Objective: Replace broad admin asset includes in the two interactive closure preview templates with the minimum verified dependency set.
  - Depends on: D00-02, D01-01, D01-02
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: no; both previews share closure behavior and global scripts.
  - Required reading: `pdf/close-box.blade.php`, `pdf/close-box-monthly.blade.php`, their controller actions and close routes.
  - Affected flows: annual and monthly irreversible closure confirmation, AJAX submission and success/failure dialogs.
  - Allowed scope: preview CSS/JS includes only.
  - Out of scope: DomPDF report templates, closure rules and endpoint behavior.
  - Expected files / shared resources: preview templates and minimal preview asset partial.
  - Acceptance: jQuery/AJAX, CSRF, SweetAlert, buttons and confirmation remain functional; DataTables, file manager, dashboard widgets and chat are not requested by these previews.
  - Manual verification: open both preview routes and inspect confirmation, cancel, success and error states using safe local data.
  - Evidence: pending.
- [ ] D04-02 — Review CSS selectors and remove proven page-level waste
  - Objective: Audit shared CSS and page-specific styles for duplicate or unused rules.
  - Depends on: D00-01, D00-02, D01-01, D02-01 through D02-08
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; cascade and global selectors cross page boundaries.
  - Required reading: `plugins.bundle.css`, `style.bundle.css`, DataTables CSS, Yearpicker CSS, Gateway CSS and all view class usage.
  - Affected flows: every admin page, login, forms, modals, tables, date/year pickers and Gateway tabs.
  - Allowed scope: removal/splitting of confirmed unused CSS rules after selector tracing.
  - Out of scope: redesign, broad CSS purge or replacing Metronic.
  - Expected files / shared resources: scoped CSS and layout stacks.
  - Acceptance: every removed rule has no rendered consumer; no broken responsive layout, typography, icons, modal, form, table or date/year picker; CSS transfer is lower on the target pages.
  - Manual verification: compare screenshots for all affected pages and responsive breakpoints.
  - Evidence: pending.
- [ ] D04-03 — Optimize fonts and logos
  - Objective: Reduce external font and logo payload without changing brand appearance.
  - Depends on: D00-01, D01-01
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: yes, after D01 layout acceptance; separate asset files.
  - Required reading: `layout/parts/link.blade.php`, `layouts/app.blade.php`, `layout/template.blade.php`, logo and font asset files.
  - Affected flows: login, admin shell, mobile navigation and shared typography.
  - Allowed scope: font subsets/weights, preconnect or self-hosting decision, SVG/PNG optimization and responsive markup.
  - Out of scope: branding redesign and changing icon libraries.
  - Expected files / shared resources: logo/font assets and relevant layouts.
  - Acceptance: actual browser requests and decoded dimensions are measured; logos remain visually identical at target sizes; no duplicate font family downloads; font fallback/layout shift does not regress.
  - Manual verification: compare desktop/mobile screenshots, inspect image/font requests and confirm branding visually.
  - Evidence: pending.
- [ ] D04-04 — Keep DomPDF report assets independent
  - Objective: Ensure generated PDF templates use only PDF-compatible CSS/images and never inherit browser-only JS bundles.
  - Depends on: D00-02
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: yes, after D04-01 scope is separated.
  - Required reading: `pdf/download-books.blade.php`, `download-books-monthly.blade.php`, `download-books-yearly.blade.php`, `pdf/libro.blade.php`, DomPDF controller actions.
  - Affected flows: book report, monthly/yearly report, PDF stream/download and embedded business logo.
  - Allowed scope: PDF-specific styles and image payload.
  - Out of scope: report calculations, content, data selection or document design changes.
  - Expected files / shared resources: PDF templates and assets.
  - Acceptance: generated PDFs retain page count, fonts, logo, totals and print layout; no browser JS dependency is introduced; generated file size is measured before/after.
  - Manual verification: generate representative PDFs locally and inspect layout, page count, fonts, logo and totals.
  - Evidence: pending.

## Phase Acceptance

- Interactive HTML previews load only required dependencies.
- DomPDF templates remain independent and render correctly.
- CSS removal is selector- and screenshot-verified.
- Font/logo optimization is measured and visually approved.

## Blockers

- No global CSS purge or image replacement without before/after visual evidence.
