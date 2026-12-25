# Blade page and asset ownership matrix

Baseline: `main` at `e605b9954332d5e92ef687bea4b4b9f8d61d8ffa`.

All 56 tracked Blade templates under `resources/views` were enumerated and scanned for inheritance, includes, asset references, CSS/JS stacks, inline scripts, common plugin usage and page-specific UI. This matrix is the authoritative checklist for D02/D04. A file's presence here does not mean it should receive a new bundle: first prove its rendered consumers.

## Admin entry pages

| Page / route | Blade entry | Initial source observations | Planned review |
|---|---|---|---|
| Dashboard `admin/` | `admin/dashboard/index.blade.php` | Table-like markup and a page JS stack; no first-party DataTables initialization found in the view. | Determine required table styles and whether global widgets are needed. |
| Management `admin/management` | `admin/dashboard/index-management.blade.php` | Chart.js canvas and page-loaded datalabels/zoom plugins. | Isolate chart libraries/plugins and dashboard widget dependencies. |
| Categories `admin/category` | `admin/category/index.blade.php` | Includes category modal/edit/delete/enable partials; page JS stack. | Trace Select2 and modal dependencies; remove empty partial script push. |
| Register movement `admin/book` | `admin/book/index.blade.php` | Includes two modal/search partials; loads money-input and Flatpickr locale; inline JS. | Map all controls and script dependencies; split only after preserving registration and batch behavior. |
| Transfer `admin/transfer` | `admin/transfermoney/index.blade.php` | Loads money-input; includes Yearpicker CSS although no Yearpicker control/initializer appears in the view. | Confirm rendered DOM and remove the unused stylesheet if no transitive consumer exists. |
| Book report `admin/report` | `admin/report_book/index.blade.php` | Flatpickr locale, Select2 controls and inline report JS. | Isolate report filters and any required table styles. |
| Yearly report `admin/report/yearly` | `admin/report_yearly/index.blade.php` | Yearpicker CSS/JS and Flatpickr locale. | Keep year picker scoped here; inspect AJAX result partial separately. |
| Annual close box `admin/close-box` | `admin/close_box/index.blade.php` | Yearpicker CSS/JS and Flatpickr locale. | Keep year picker scoped; verify closure flow. |
| Monthly closure `admin/monthly-box` | `admin/monthly_closure/index.blade.php` | Includes two modal partials; Flatpickr locale and inline JS. | Map modal/contacts dependencies and closure flow. |
| Business settings `admin/business` | `admin/business/index.blade.php` | Yearpicker CSS/JS, Flatpickr locale and WhatsApp Business modal. | Keep legacy WhatsApp Business intact; scope date/year controls. |
| User administration `admin/users` | `admin/users/index.blade.php` | Includes search and user modal; empty CSS stack; page JS. | Trace modal/Select2 dependencies and authorization flow. |
| Profile `admin/users/profile/{user}` | `admin/users/update.blade.php` | Empty CSS stack and page JS. | Identify actual page controls and remove empty stack if safe. |
| Gateway WhatsApp / MCP `admin/gateway/whatsapp` | `admin/gateway/whatsapp/index.blade.php` | Chooses one tab include; WhatsApp CSS and JS are scoped in its partial; MCP partial has no custom assets. | Preserve separate WhatsApp/MCP loading; verify configured and unconfigured WhatsApp states. |
| Roles | `admin/rol/index.blade.php` | Page JS stack; corresponding routes are commented in `routes/web.php`. | Confirm whether still reachable through another route/binding before any asset cleanup; do not delete the view in this plan. |

## Admin partials and AJAX-rendered fragments

| Blade file | Current role / observed dependencies | Planned review |
|---|---|---|
| `admin/book/modal-more-description.blade.php` | Movement detail modal; pushes inline JS. | Include only on movement registration; validate detail calculations and modal behavior. |
| `admin/book/search-category.blade.php` | Search/category result partial; Select2 markup and inline JS; uses global `getFormatNumber`. | Confirm AJAX insertion lifecycle and dependency on global helpers. |
| `admin/business/modal/modal-whatsapp.blade.php` | Legacy WhatsApp Business QR modal; inline JS. | Preserve existing WhatsApp Business behavior and keep separate from Gateway WhatsApp. |
| `admin/category/modal-category.blade.php` | Category modal; contains an empty pushed script block. | Remove empty block only as part of scoped category task. |
| `admin/category/modal-delete.blade.php` | Category delete modal. | Verify whether it depends on global modal/plugin behavior. |
| `admin/category/modal-edit.blade.php` | Category edit modal; Select2 markup. | Verify Select2 availability when included. |
| `admin/category/modal-is-enable.blade.php` | Category state modal. | Verify modal dependency. |
| `admin/category/sub-category.blade.php` | Recursive category partial. | Verify recursion and that it remains presentation-only. |
| `admin/gateway/whatsapp/mcp-tab.blade.php` | Static MCP server information; no page-specific JS/CSS. | Keep independent of WhatsApp assets. |
| `admin/gateway/whatsapp/whatsapp-tab.blade.php` | WhatsApp panel; CSS scoped; JS conditionally pushed when configured. | Preserve existing conditional load and QR lifecycle. |
| `admin/monthly_closure/modal-monthly-closure.blade.php` | Monthly closure modal. | Verify modal-only dependencies. |
| `admin/monthly_closure/modal/modal-select-group.blade.php` | Contact selection/send modal; inline JS and Toastr. | Verify lazy contact table loading and loading states. |
| `admin/monthly_closure/modal/table-contacts-v2.blade.php` | AJAX contact-table fragment. | Confirm returned markup does not require duplicate global assets. |
| `admin/monthly_closure/modal/table-contacts.blade.php` | Legacy contact-table fragment. | Reverse-search callers; retain unless proven unused and separately approved. |
| `admin/report_yearly/search.blade.php` | AJAX yearly-report result fragment. | Verify inserted markup relies only on already-loaded styles and no page-level scripts. |
| `admin/users/modal-is-enable.blade.php` | User state modal. | Verify modal dependency. |
| `admin/users/modal-user-delete.blade.php` | User deletion modal. | Verify modal dependency. |
| `admin/users/modal-user-edit.blade.php` | User edit modal; Select2 markup. | Verify Select2 availability and modal initialization. |
| `admin/users/modal-user.blade.php` | User creation modal; inline JS and Select2 markup. | Verify password validation and Select2 behavior. |
| `admin/users/search.blade.php` | User search partial; includes enable/edit/delete modals. | Trace inclusion from user administration and avoid duplicate modal assets. |

## Authentication, public and shared layouts

| Blade file | Current role / observed dependencies | Planned review |
|---|---|---|
| `auth/login.blade.php` | Extends Metronic `layout.app`; includes large admin asset stack through the layout. | Separate minimal login assets without changing authentication UX. |
| `auth/passwords/confirm.blade.php` | Extends `layout.app`. | Determine whether it needs admin shell or only auth assets. |
| `auth/passwords/email.blade.php` | Extends Laravel UI `layouts.app`. | Keep separate; measure app.css/app.js. |
| `auth/passwords/reset.blade.php` | Extends `layouts.app`. | Keep separate; measure app.css/app.js. |
| `auth/register.blade.php` | Extends `layouts.app`. | Keep separate; measure app.css/app.js. |
| `auth/verify.blade.php` | Extends `layouts.app`. | Keep separate; measure app.css/app.js. |
| `home.blade.php` | Extends `layouts.app`. | Verify whether route remains used and keep minimal public layout. |
| `welcome.blade.php` | Extends `layout.app`. | Confirm whether reachable; avoid loading admin assets for a public landing page if still active. |
| `layout/app.blade.php` | Shared Metronic document shell; includes link/scripts partials and CSS/JS stacks. | Define minimal shared assets and page-specific extension points. |
| `layout/template.blade.php` | Admin shell; sidebar, header, footer and logo markup. | Separate admin-only shell assets and review responsive logo requests. |
| `layout/parts/aside-menu.blade.php` | Shared navigation markup. | Check icon/font dependencies and avoid per-page asset duplication. |
| `layout/parts/footer.blade.php` | Shared footer markup. | Check for external assets or scripts. |
| `layout/parts/link.blade.php` | Global Poppins, DataTables CSS, plugins CSS and Metronic CSS. | Split page vendor styles only after CSS selector and visual proof. |
| `layout/parts/scripts.blade.php` | Global plugins, Metronic, DataTables, file manager, widgets, chat, modal scripts and Toastr/helper inline JS. | Establish shared JS core and page-level asset ownership. |
| `layout/parts/wrapper.blade.php` | Shared user/header wrapper with avatar/logo images. | Inspect actual image requests and responsive usage. |
| `layouts/app.blade.php` | Separate Laravel UI layout; loads `js/app.js`, `css/app.css` and Nunito. | Keep separate from Metronic until consumer and CSS requirements are known. |

## PDF and report templates

| Blade file | Current role / observed dependencies | Planned review |
|---|---|---|
| `pdf/close-box.blade.php` | Interactive HTML closure preview; includes shared admin CSS and script partials; uses jQuery AJAX and SweetAlert. | Replace broad shared bundles with minimal required preview dependencies. |
| `pdf/close-box-monthly.blade.php` | Interactive HTML monthly closure preview; includes shared admin CSS/scripts; uses jQuery AJAX and SweetAlert. | Same as annual preview; preserve irreversible-action confirmation. |
| `pdf/download-books-monthly.blade.php` | DomPDF report template; embeds business logo as base64. | Keep browser JS out; measure generated PDF size and embedded image behavior. |
| `pdf/download-books-yearly.blade.php` | DomPDF yearly report template; embeds business logo as base64. | Keep browser JS out; measure generated PDF size and embedded image behavior. |
| `pdf/download-books.blade.php` | DomPDF report template; embeds business logo as base64. | Keep browser JS out; measure generated PDF size and embedded image behavior. |
| `pdf/libro.blade.php` | HTML report preview with Bootstrap CSS and date/report form. | Verify it does not inherit admin bundles and preserve print/download flow. |

## Asset and runtime checks

- Confirm route/controller mappings from `routes/web.php` and view composers; do not infer reachability from a filename.
- Reverse-search each asset and DOM selector before moving or removing it.
- Inspect the full dependency graph of `plugins.bundle.js`, `scripts.bundle.js`, DataTables, widgets and Metronic custom scripts.
- Capture Network requests for all entry pages and dynamic fragments; the view matrix is not a substitute for runtime evidence.
- Confirm AJAX fragments work after insertion and do not require loading scripts a second time.
