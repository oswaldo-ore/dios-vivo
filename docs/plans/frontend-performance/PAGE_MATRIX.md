# Blade page and asset ownership matrix

F01 reconciled all 56 baseline Blade templates at `98090b7` with Git, including root-level `home` and `welcome`. The inventory below covers all 58 templates after adding two asset partials. Paths are relative to `resources/views/`. Included views and AJAX fragments have no independent layout unless indicated.

## Global asset sets

| Set | CSS | JS and shared behavior |
|---|---|---|
| Metronic | Poppins, `assets/plugins/global/plugins.bundle.css`, `assets/css/style.bundle.css` | `assets/plugins/global/plugins.bundle.js` (jQuery, Bootstrap, Toastr, SweetAlert, Select2, Flatpickr, Chart.js and other vendor code), then `assets/js/scripts.bundle.js` for Metronic UI, then inline flash messages. |
| Admin | Metronic | Metronic assets plus the admin shell markup for menu, drawers, scroll, branding and user header. No separate vendor imports in the admin wrapper. |
| Laravel UI | Nunito, `css/app.css` | Deferred `js/app.js`; independent Mix entries. |

## Admin pages

| View / Page | Layout | Global assets | Specific assets / includes | F01 changes |
|---|---|---|---|---|
| `admin/dashboard/index.blade.php` — Dashboard | `layout.template` | Admin | Table markup, server-rendered amounts, inline navigation JS; `admin/dashboard/table-styles.blade.php` | DataTables CSS stays ahead of global CSS for `.dataTable`; no DataTables initializer. The [Dashboard follow-up](../../audits/2026-12-25-frontend-performance/AUDIT.md#dashboard-follow-up) removed CountUp from this page after measuring its layout shifts. |
| `admin/dashboard/index-management.blade.php` — Management | `layout.template` | Admin | Same CSS partial; two chart canvases; `chartjs-plugin-datalabels.js`, `chartjs-plugin-zoom.min.js`, then inline Chart.js setup | Same DataTables CSS ownership. Global vendor `window.Chart` remains before the two plugins. |
| `admin/book/index.blade.php` — Movement registration | `layout.template` | Admin | `js/money-input.js`, `flatpickr-locale-es.js`, Select2, inline form/batch JS; includes movement modal, category search and formatter | Formatter now local; dependencies available to included scripts. |
| `admin/report_book/index.blade.php` — Book report | `layout.template` | Admin | `flatpickr-locale-es.js`, Select2, SweetAlert, inline report/filter code; includes formatter | Formatter now local ahead of filter/report JS. |
| `admin/category/index.blade.php` — Categories | `layout.template` | Admin | Creates/includes category modals; inline navigation and creation code, Bootstrap and Select2 | Shared trim only. |
| `admin/business/index.blade.php` — Business | `layout.template` | Admin | `css/yearpicker.css`, `yearpicker.js`, `flatpickr-locale-es.js`, Select2; inline settings/date JS and conditional legacy WhatsApp modal | Shared trim only. |
| `admin/close_box/index.blade.php` — Annual closure | `layout.template` | Admin | `css/yearpicker.css`, `yearpicker.js`, `flatpickr-locale-es.js`, inline year selection and preview opening | Shared trim only. |
| `admin/monthly_closure/index.blade.php` — Monthly closure | `layout.template` | Admin | `flatpickr-locale-es.js`, inline date/preview/download JS; includes closure modal and, when connected, contact modal | Shared trim only. |
| `admin/report_yearly/index.blade.php` — Yearly report | `layout.template` | Admin | `css/yearpicker.css`, `yearpicker.js`, `flatpickr-locale-es.js`, Select2, inline filters and AJAX results | Shared trim only. |
| `admin/transfermoney/index.blade.php` — Transfer | `layout.template` | Admin | `js/money-input.js`, `css/yearpicker.css`, Select2, SweetAlert, Toastr and inline transfer form | Shared trim only; the page-local Yearpicker candidate belongs to F02. |
| `admin/users/index.blade.php` — User administration | `layout.template` | Admin | Includes user list and create modal; inline JS, Bootstrap modals and Select2 | Shared trim only. |
| `admin/users/update.blade.php` — Profile | `layout.template` | Admin | Inline form, password and AJAX handling | Shared trim only. |
| `admin/gateway/whatsapp/index.blade.php` — Gateway | `layout.template` | Admin | Renders exactly one of `mcp-tab` and `whatsapp-tab`; no direct custom assets | Shared trim only; tab conditions preserved. |
| `admin/rol/index.blade.php` — Roles | `layout.template` | Admin | Inline page JS; controller view exists but routes are commented out | Shared trim if rendered; no view or route removed. |

## Components and AJAX responses

| View / Page | Layout / host | Global assets | Specific assets / includes | F01 changes |
|---|---|---|---|---|
| `admin/dashboard/table-styles.blade.php` | Both dashboard pages | Host | `datatables.bundle.css` in `vendor-css` | Single stylesheet owner. |
| `admin/book/format-number.blade.php` | Movement registration and book report | Host | Inline `getFormatNumber` prepended to `js` | Single formatter owner. |
| `admin/book/modal-more-description.blade.php` | Movement registration | Host | Inline cloned detail fields and handlers via `js` | No fragment imports added. |
| `admin/book/search-category.blade.php` | Movement registration | Host | Inline AJAX search and HTML row rendering via `js`, Select2, formatter | Blade include at page render; AJAX returns data and does not reload this Blade file or its scripts. |
| `admin/business/modal/modal-whatsapp.blade.php` | Business | Host | Inline QR/status AJAX and Bootstrap modal | Existing conditional include and handlers preserved. |
| `admin/category/modal-category.blade.php`, `admin/category/modal-edit.blade.php` | Categories | Host | Modal markup; Select2; creation modal has empty `js` push | Shared plugin initialization preserved. |
| `admin/category/modal-delete.blade.php`, `admin/category/modal-is-enable.blade.php` | Categories | Host | Bootstrap modal and form markup only | Shared plugin preserved. |
| `admin/category/sub-category.blade.php` | Self-recursive; no external caller found | None directly | Category rows only | Retained. |
| `admin/gateway/whatsapp/whatsapp-tab.blade.php` | Gateway WhatsApp tab | Host | `css/gateway-whatsapp.css`; deferred `js/gateway-whatsapp.js` only when configured | Conditions preserved. |
| `admin/gateway/whatsapp/mcp-tab.blade.php` | Gateway MCP tab | Host | Static content | No WhatsApp CSS/JS. |
| `admin/monthly_closure/modal-monthly-closure.blade.php` | Monthly closure | Host | Bootstrap modal and date inputs | Parent owns date JS. |
| `admin/monthly_closure/modal/modal-select-group.blade.php` | Connected monthly closure | Host | Pushed inline contact modal AJAX, selection/send and Toastr | Parent loads vendors once; `.chats` receives HTML. |
| `admin/monthly_closure/modal/table-contacts.blade.php`, `admin/monthly_closure/modal/table-contacts-v2.blade.php` | AJAX, no layout | Host on insertion | Markup; `WhatsappController` renders both variants. The current modal calls `getContactsHtml` for v2. | No duplicate imports; legacy handler/view retained. |
| `admin/report_yearly/search.blade.php` | Yearly report AJAX response | Host on insertion | Result markup inserted into `#cuerpo`; no new CSS/JS | Parent dependencies preserved. |
| `admin/users/search.blade.php` | User administration | Host | List markup includes edit, enable and delete modals | No additional imports. |
| `admin/users/modal-user-edit.blade.php`, `admin/users/modal-is-enable.blade.php`, `admin/users/modal-user-delete.blade.php` | Nested in user list | Host | Bootstrap modal/forms; edit uses Select2 | Parent provides modal and Select2 JS. |
| `admin/users/modal-user.blade.php` | User administration | Host | Select2, Bootstrap modal and pushed password handling | Existing handlers preserved. |

## Authentication, public, and report documents

| View / Page | Layout | Global assets | Specific assets / includes | F01 changes |
|---|---|---|---|---|
| `auth/login.blade.php` and `auth/passwords/confirm.blade.php` | `layout.app` | Metronic | Native forms and validation markup; login has logo | Shared trim removes admin feature assets; common UI/scrolltop and flash remain. |
| `welcome.blade.php` | `layout.app` | Metronic | Only toolbar sections, not yielded by this layout; no active caller found | Shared trim if rendered. |
| `auth/passwords/email.blade.php`, `auth/passwords/reset.blade.php`, `auth/register.blade.php`, `auth/verify.blade.php`, `home.blade.php` | `layouts.app` | Laravel UI | Forms/status; no additional CSS/JS. Register/reset and home routes exist; no verification route is registered. | Unchanged and isolated from Metronic. |
| `pdf/close-box.blade.php`, `pdf/close-box-monthly.blade.php` | No parent; includes `layout.parts.link` and `layout.parts.scripts` | Metronic | Inline report CSS, jQuery/AJAX and SweetAlert confirmation/submission, existing image markup | Shared trim; the Metronic base remains intact. |
| `pdf/libro.blade.php` | Standalone; `/reporte` and admin print/report preview | None | `css/bootstrap.css` (URL in browser, filesystem path in background mode), inline CSS and report markup | Unchanged. |
| `pdf/download-books.blade.php`, `pdf/download-books-monthly.blade.php`, `pdf/download-books-yearly.blade.php` | Standalone DomPDF | None | Inline Bootstrap-derived/report CSS and base64 image; no browser JS | Unchanged. |

## Shared layouts and their partials

| View / Page | Layout / callers | Global assets | Specific assets / includes | F01 changes |
|---|---|---|---|---|
| `layout/app.blade.php` | Metronic document for admin template, login, confirmation and welcome | Metronic | `layout.parts.link` then `css` stack in head; content and scrolltop; inline `hostUrl`, `layout.parts.scripts`, then `js` stack | Inheritance and existing stacks preserved. |
| `layout/template.blade.php` | Extends `layout.app`; inherited by all admin entries | Admin | Sidebar, wrapper, footer, logo assets and menu/content sections | Shell unchanged; the demo Create App trigger is Blade-commented out. |
| `layout/parts/aside-menu.blade.php`, `layout/parts/wrapper.blade.php`, `layout/parts/footer.blade.php` | Included by `layout.template` | Admin | Menu/drawer/user header and footer markup, avatar/media references, no CSS/JS imports | Shared Metronic UI still initializes shell controls. |
| `layout/parts/link.blade.php` | `layout.app` and both closure previews | Metronic CSS | Poppins, favicon, canonical metadata; `vendor-css` before global styles | No unconditional DataTables stylesheet. Existing dashboard cascade preserved. |
| `layout/parts/scripts.blade.php` | `layout.app` and both closure previews | Metronic | Vendor bundle, Metronic UI script, then inline Toastr flash setup | Eight unused script links removed; formatter moved to its two callers. |
| `layouts/app.blade.php` | Laravel UI guest/auth pages and home | Laravel UI | Navbar and content yield; no Metronic stack | Unchanged. |
