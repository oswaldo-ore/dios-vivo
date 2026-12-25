# F01 — Shared assets and layouts

## Goal

Stop sending page-specific CSS and JavaScript to every page while preserving the shared admin shell.

## Files and areas

- `resources/views/layout/app.blade.php`
- `resources/views/layout/template.blade.php`
- `resources/views/layout/parts/link.blade.php`
- `resources/views/layout/parts/scripts.blade.php`
- `resources/views/layouts/app.blade.php`
- Login and password-confirmation views.

## Work

1. Identify the minimum assets required by the shared admin shell.
2. Move DataTables, File Manager, widgets, chat and modal scripts out of the global partial when their consumers are page-specific.
3. Keep shared helpers and dependencies global only when multiple active pages actually need them.
4. Separate login and password-confirmation assets from authenticated admin assets where possible. Keep the other Laravel UI auth layout separate.
5. Preserve CSS and JavaScript load order, inline-script dependencies, Toastr messages and `getFormatNumber` consumers.

## Done when

- Every shared asset has a genuine cross-page consumer.
- Page-specific assets have an explicit owner.
- Login does not download unrelated admin-only resources.
- The admin shell and its navigation still render and behave as before.

## Manual review

Review login, password confirmation, both closure previews, and each affected admin page and dynamic component listed in [PAGE_MATRIX.md](../PAGE_MATRIX.md) using Network, console and visual inspection.

## Implementation status: incomplete — browser acceptance pending

The branch was clean and matched its remote after fetch. The layout and asset audits were performed by two read-only reviewers and reconciled against Git, the Blade include graph, route registrations, AJAX endpoints, and the vendor source.

### Consolidated findings

| Severity | Evidence and impact | F01 disposition |
|---|---|---|
| High | `layout/parts/scripts.blade.php` globally loaded a 2,991,466-byte DataTables JS file (local HTTP body). Actual calls were in unloaded vendor features or in guarded File Manager/widget initializers. Both dashboard views have `.dataTable` CSS consumers without a JS initializer. | Remove the JS reference. Load the existing CSS only on the two dashboard views, at the same position in the cascade. |
| Medium | `public/assets/js/widgets.bundle.js` and `public/assets/js/custom/widgets.js` initialize specific DOM targets absent from application markup/fragment sources. Management's canvases use `window.Chart` from `plugins.bundle.js`, independent of widget demo scripts. | Remove both global widget references and retain the actual chart dependencies. |
| Medium | File Manager, chat, upgrade-plan, create-app and users-search initializers target exact IDs/data attributes without live callers, including AJAX. The only Create App trigger is in the Blade-commented toolbar of `layout/template.blade.php`. | Remove the five global references; leave the vendor files in place. |
| Medium | `admin/book/search-category.blade.php` and `admin/report_book/index.blade.php` call the shared number formatter. The annual/monthly HTML previews use jQuery and SweetAlert. | Prepend the formatter only for its two feature pages. Keep the Metronic base together for shared consumers, including both previews. |
| Low | Transfer loads Yearpicker CSS without a source initializer. Broader mixed vendor bundles still include code that individual pages do not use. | Keep the transfer stylesheet and existing vendor bundles for the F02/F03 investigations. No empty-stack or other unrelated cleanup. |

No critical findings were confirmed.

### Files modified and asset order

- `resources/views/layout/parts/{link,scripts}.blade.php`: add `vendor-css` before global styles; keep the Metronic base and flash messages in their existing order; drop eight unused script links.
- `resources/views/admin/dashboard/{index,index-management,table-styles}.blade.php`: both pages include the single DataTables CSS owner. Management still loads Chart.js from the global vendor file, then datalabels and zoom before its inline charts.
- `resources/views/admin/book/{index,format-number}.blade.php` and `resources/views/admin/report_book/index.blade.php`: load `getFormatNumber` before both consumers' pushed callbacks. No fragment loads a second copy.
- This phase, [PAGE_MATRIX.md](../PAGE_MATRIX.md), [README.md](../README.md), and [HISTORY.md](../HISTORY.md): record inventory, ownership, and evidence.

Both close-box previews retain the shared CSS and JS partials ahead of each inline confirmation and AJAX flow.

### Before/after asset evidence

Counts below are direct CSS/JS links, including the external stylesheet but excluding inline code, fonts fetched from CSS, images and metadata. `M` is Poppins + `plugins.bundle.css` + `style.bundle.css`; `V` is `plugins.bundle.js`; `U` is `scripts.bundle.js`. `D` is DataTables CSS. `X` is the eight removed JS links: DataTables, File Manager, `widgets.bundle.js`, `custom/widgets.js`, chat, upgrade-plan, create-app and users-search. `P` is the unchanged CSS/JS for each page listed in the [full matrix](../PAGE_MATRIX.md).

| Page | Before (CSS; JS) | After (CSS; JS) | Removed from page | Preserved |
|---|---|---|---|---|
| Login, password confirmation, standalone `welcome` | `M+D; V+U+X` | `M; V+U` | `D`, `X`, global formatter | Forms, theme/scrolltop, Toastr flash |
| Dashboard | `M+D; V+U+X` | `M+D; V+U` | `X`, global formatter | Static table CSS, CountUp and navigation |
| Management | `M+D; V+U+X+P` | `M+D; V+U+P` | `X`, global formatter | Static table CSS, Chart.js, datalabels and zoom |
| Movement registration and book report | `M+D+P; V+U+X+P` | `M+P; V+U+P` | `D`, `X` | Existing page assets, formatter scoped to these two pages |
| Other admin pages and their included/AJAX content | `M+D+P; V+U+X+P` | `M+P; V+U+P` | `D`, `X`, global formatter | Admin controls, Select2, date pickers, Bootstrap modals, Toastr and existing page assets; WhatsApp CSS/JS still conditional |
| Annual and monthly closure previews | `M+D; V+U+X` | `M; V+U` | `D`, `X`, global formatter | Metronic base, inline styling, flash messages, jQuery/AJAX and SweetAlert |
| Laravel UI auth/home, public report and generated PDFs | Laravel UI bundles, standalone Bootstrap, or inline CSS, per view | Same | None | Separate asset ownership |

Local `GET /admin/login` returned HTTP 200 before and after. Each linked same-origin CSS/JS file was requested with `curl --compressed` against `127.0.0.1:8000`; the local server sent uncompressed bodies. Actual downloaded body sizes: **13 requests / 9,151,545 bytes → 4 requests / 5,780,494 bytes**, a reduction of **3,371,051 bytes** in that HTTP sample. The Poppins stylesheet, images, fonts, cache effects, and browser execution were not measured. Other rows describe source or rendered asset tags, not transfer measurements.

### Verification and acceptance

- [x] Reconciled every baseline and new Blade path with the whole-site matrix. Traced inheritance, includes, fragment endpoints, shell controls and removed global references.
- [x] Checked CSS placement and the relative script order. Inspected locally rendered HTML for login and isolated Blade renders with synthetic data for password confirmation, welcome, all admin entries (including the configured/unconfigured Gateway tab and connected/disconnected monthly closure variants), and both closure previews. DataTables CSS stayed in order on both dashboard views. No application view or fragment initializes DataTables JS. The core vendor and feature dependencies remain in their expected order.
- [x] Checked local HTTP for the separate registration, reset request and reset form pages: HTTP 200 with Laravel UI tags before and after. Their existing compiled `css/app.css` and `js/app.js` are missing on this local installation (HTTP 404 before and after); no build entries changed. Unauthenticated home and password-confirm routes redirect to login; no verification-email route or standalone welcome route is registered.
- [x] Reviewed Git diff and whitespace; no automated tests, browser automation or asset build run.
- [ ] Manual interactive browser review of the affected inventory, including shell navigation, dashboard table appearance and charts, login/confirmation, finance filters/forms, Bootstrap modals, AJAX flows, Gateway states, and close-box confirmation/cancellation. No interactive browser controls are available in this session, so visual behavior, console, execution and full browser Network remain unverified. Keep F01 unchecked.
