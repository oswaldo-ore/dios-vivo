# F04 — Final manual review

## Goal

Confirm that the completed asset changes improve loading and preserve the pages they affect.

## Review

1. Revisit every page changed in F01–F03.
2. Compare its Network requests with the recorded pre-change baseline.
3. Check the browser console for missing dependencies and JavaScript errors.
4. Confirm the page still looks correct and its primary interaction works.
5. Review changed AJAX fragments in their parent page.
6. Review changed interactive previews and representative generated PDFs where applicable.
7. Summarize which resources were removed, relocated or retained, with the reason.

## Completion

- No known missing asset, console error or visual/interaction regression remains in the changed pages.
- Unresolved issues and assets intentionally retained are documented.
- Do not claim a quantified performance improvement unless the before/after browser measurements support it.

## Verification policy

Manual browser review only. Do not add or run Pest, PHPUnit, browser automation or the full application test suite for this task. No extra acceptance phase or repeated full-page validation is required.
