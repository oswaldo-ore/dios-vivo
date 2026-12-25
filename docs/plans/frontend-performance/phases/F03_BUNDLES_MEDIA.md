# F03 — Vendor bundles and media

## Goal

Address remaining heavy resources only where F01/F02 and browser observations show a concrete benefit.

## Work

1. Map dependencies and consumers inside Metronic bundles before considering any split or removal.
2. Confirm whether DataTables and File Manager are used by active pages, dynamic fragments or Metronic components. Keep them if their consumer cannot be safely removed.
3. Review `widgets.bundle.js` and `custom/widgets.js`; avoid loading dashboard initializers outside dashboard pages.
4. Review Laravel Mix 6 output only if the current build configuration causes an identified issue. Do not migrate to Vite or upgrade dependencies.
5. Inspect logo, font and image requests. Optimize only assets whose transfer cost is material and whose visual fidelity can be preserved.
6. Treat interactive HTML close-box previews separately from DomPDF templates. Give the previews only their required jQuery/AJAX/confirmation resources; do not inject browser bundles into DomPDF templates.
7. Consider cache/versioning, compression and source-map policy only when deployment/runtime evidence identifies a problem and the change is in scope.

## Done when

Every changed bundle or media resource has a verified consumer or a documented reason for removal, and the change reduces unnecessary loading without breaking dependent pages.

## Manual review

Inspect only the pages affected by each bundle/media change and the relevant PDF/preview output. No blanket asset purge or build-system rewrite.
