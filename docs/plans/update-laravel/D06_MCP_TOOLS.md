# D06 — Implement Dios Vivo MCP MVP Tools

## Objective
Expose only five verified existing business capabilities through the central MCP Server.

## Prerequisites
D05 accepted. Confirm each capability and contract against D01 audit and baseline tests before implementation.

## MVP catalogue
- [ ] D06-01 — list_categories (read)
- [ ] D06-02 — get_balance (read)
- [ ] D06-03 — list_movements (read; bounded filters/pagination)
- [ ] D06-04 — register_income (write; idempotent)
- [ ] D06-05 — register_expense (write; idempotent)

Each task is serial and limited to its Tool, central registration, exact public Action/DTO/repository adapter required, and focused tests. Reuse existing logic. Extract only the necessary operation into an Action when none exists; preserve HTTP/Blade behavior. No broad refactoring or unrelated defect fixes.

## Contract required before coding each Tool
Record name, description, input/output schema, required/optional fields, date and decimal semantics, authenticated business scope, authorization, side effects, errors, idempotency (writes), result bounds and regression mapping.

## Acceptance per Tool
- SDK discovers explicitly registered Tool.
- Input/output schemas are correct.
- Authenticated user sees only authorized business data.
- Happy path and invalid/unauthorized/failure paths pass.
- Reads are bounded; writes atomic and idempotent.
- Existing HTTP/Blade behavior remains unchanged.
- No direct Model, DB or business logic in Tool.

## Exclusions
Accounts, currencies, transfers, update/delete movements, closures, reports, custom catalog, ToolSearch, Resources, Prompts, Apps, Skills and streaming. Add only through separately approved scope change.

## Acceptance
All supported MVP Tools verified; unsupported candidates documented as excluded.
