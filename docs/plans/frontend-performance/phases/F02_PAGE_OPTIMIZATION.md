# F02 — Page-by-page optimization

## Goal

Assign each page and partial only the assets it uses. Use [PAGE_MATRIX.md](../PAGE_MATRIX.md) as the inventory, not as a requirement to create a separate bundle for every view.

## Work groups

1. **Dashboard and management:** scope Chart.js plugins and Metronic widgets to actual dashboard consumers. Dashboard table classes alone do not prove DataTables is initialized.
2. **Finance and transfer:** movement registration, detail/category partials and transfer. Remove Yearpicker CSS from transfer only after confirming no rendered/transitive consumer.
3. **Categories, users and profile:** keep Select2 and modal dependencies available only where needed. Remove the empty category modal script push when touching that partial.
4. **Business and closure:** preserve legacy WhatsApp Business, Yearpicker/Flatpickr, contact modals and closure behavior.
5. **Reports:** scope date/year selectors, report scripts and AJAX result fragments.
6. **Gateway WhatsApp/MCP:** preserve separate tab files and current conditional WhatsApp asset loading. MCP must not load WhatsApp-only assets.
7. **Other reachable pages and partials:** confirm route reachability before treating a view or asset as unused. Review AJAX fragments in their rendered parent page.

## Rules

- Work page group by page group; do not create generic bundles without proven consumers.
- Do not change controllers, routes, business rules, calculations, API contracts or integrations.
- Do not delete a view or vendor asset merely because a direct reference was not found.
- Keep legacy and current WhatsApp implementations separate.

## Done when

Each reachable page group has an explicit asset owner, unnecessary requests are removed where safe, and its existing visible workflow remains intact.

## Manual review

Review the changed page group in the browser: Network, console, visual appearance and the primary interaction. Use safe local state; do not send real WhatsApp messages or invoke live external Gateway actions.
