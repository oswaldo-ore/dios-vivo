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

Review login, password confirmation and representative admin pages using Network, console and visual inspection. Do not repeat this review for unrelated pages until their phase.
