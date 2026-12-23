# Frontend Input

## Quick Contract

- **Purpose:** Collect and display editable values while preserving the application input contract.
- **Monetary input:** Use the shared monetary input behavior on every current and future field that accepts money. Keep the form's existing label, input styles, validation constraints and error feedback.
- **Value boundary:** Read the ungrouped decimal string for transport, draft storage and exact calculations. Grouping belongs only to the displayed value.

## Naming Convention

- Use `data-money-scale` on existing styled text controls with `inputmode="decimal"` (or `numeric` for whole units). Set the fractional-digit limit per field and load `public/js/money-input.js` before its consumers.
- Retain domain field names in submissions. Never add a separate API payload field for the formatted value.

## Rules

- Format as the user types or pastes: comma groups of three whole digits and a point before the fractional digits (`250`, `250.8`, `1,250.58`). Do not add fractional zeros just for display.
- Preserve caret and selection semantics across regrouping, including deleting across a group separator. Support dynamically added fields, prefilled values and programmatic updates.
- Use `MoneyInput.read(input)` for the ungrouped string (`null` for invalid input) and `MoneyInput.set(input, value)` for programmatic values. Keep existing amount, range and step checks in the consumer.
- Preserve entered precision up to the field's documented limit. Do not round, truncate or convert the amount through binary floating-point for formatting. Invalid or ambiguous input must not become a different valid amount.
- Apply this behavior only to money. IDs, counts, years, rates and other nonmonetary fields keep their own input behavior.
