# Dios Vivo MCP MVP

## Goal
Expose a small, authenticated MCP interface over existing Dios Vivo business capabilities. Use the official `laravel/mcp` SDK and preserve the modular architecture. Complete only after D03 (latest stable Laravel target) is accepted.

## MVP boundaries
Included: one remote Streamable HTTP server at `/mcp/dios-vivo`, one central application Server class named `McpServer` (the Dios Vivo server; do not create a separate `DiosVivoServer` alias), explicit native SDK Tool registration, existing Sanctum authentication, server-side actor/business resolution, three bounded read Tools, two financial write Tools, structured schemas/responses, persistent write idempotency, rate limiting, safe errors, automated tests and MCP Inspector verification.

Excluded: custom ToolCatalog/ToolDefinition, ToolSearch, Resources, Prompts, Apps, Skills, streaming, local STDIO, multiple servers, Passport/OAuth, Gateway integration (D08), WhatsApp, AI providers, custom protocol, broad refactoring, new business features, multi-business architecture and production deployment.

## Architecture
```text
app/Mcp/Presentation/
  Servers/McpServer.php
  Middleware/                 # MCP-specific route middleware
  Tools/
    Finance/
      Categories/ListCategoriesTool.php
      Balances/GetBalanceTool.php
      Movements/ListMovementsTool.php
      Movements/RegisterIncomeTool.php
      Movements/RegisterExpenseTool.php

app/Modules/Finance/
  Domain/{Entities,ValueObjects,Contracts}/
  Application/{Categories,Balances,Movements,Idempotency}/{Actions,DTOs}/
  Infrastructure/{Mappers,Repositories,Transactions,Providers}/
  Presentation/Http/{Controllers,Requests,Resources}/

routes/ai.php                 # official SDK route registration
```

MCP is an inbound Presentation adapter. The Server registers Tools; it owns no business logic. Tools validate MCP input, derive identity from the authenticated context, map to DTOs, invoke one Application Action and return SDK responses. Actions are transport-independent and are shared with HTTP where contracts match. Repositories and Models remain in the business module. Do not add MCP Domain/Application/Infrastructure layers or a custom catalogue.

Laravel documents its generator default as `app/Mcp/Servers`. The accepted D04 implementation uses `app/Mcp/Presentation/Servers/McpServer` after verifying Composer autoloading, namespace resolution, SDK discovery and the generator workflow. Do not create duplicate Servers. Use official `routes/ai.php` registration.

## Verified application constraints
- **One business:** `Business::getBusiness()` resolves or creates the first business row. There is no `business_id` on users, categories or books. All authenticated users share the same ledger. Do not invent multi-tenancy.
- **Authentication:** the MCP route uses `auth:sanctum`. The login flow rejects disabled accounts; MCP must repeat that active-account check for token-authenticated requests.
- **Authorization:** the existing finance HTTP flows apply authentication only; role checks are presentation-only. MCP preserves that rule and does not add a new ACL, policy or per-Tool approval mechanism. Role-restricted writes require separate approval.
- **Financial representation:** `books.debe`, `books.haber`, `books.saldo` and `businesses.saldo_total` are legacy `DOUBLE` columns. Keep their schema. Validate amounts as canonical decimal strings and use exact integer/decimal logic internally; do not introduce floating-point arithmetic in the Tool contract.
- **Existing write behavior:** `book.store` stores income as `debe=0, haber=amount` and expense as `debe=amount, haber=0`, updates the single business balance, and does not reject a negative resulting balance. Preserve these rules. The legacy batch has no encompassing transaction (AUD-004); MCP writes must be atomic.

## MVP tools
| ID | Tool | Operation | Access | Input | Output |
| --- | --- | --- | --- | --- | --- |
| D06-01 | `list_categories` | Read categories | Read | `include_disabled?` | Bounded category tree |
| D06-02 | `get_balance` | Read current business balance | Read | none | Business identity, currency, decimal balance |
| D06-03 | `list_movements` | Bounded, filtered movement query | Read | dates, category, type, page, per_page | Movement page + pagination |
| D06-04 | `register_income` | Register one income | Write | idempotency key, date, amount, description, category | Movement + balance after |
| D06-05 | `register_expense` | Register one expense | Write | idempotency key, date, amount, description, category | Movement + balance after |

The exact schemas, field rules, bounds and error behavior are defined in [D06_MCP_TOOLS.md](D06_MCP_TOOLS.md). The catalogue is exactly these five Tools; do not add aliases or unsupported candidates.

## Security and retry model
- Authenticate at the HTTP route with Sanctum; reject inactive users; derive the actor from the token only.
- Resolve the business from the server-side singleton. Reject caller-supplied `user_id`, `actor_id`, `business_id`, role and business keys.
- Rate-limit per authenticated user (default 60 requests/minute) with a structured 429 response.
- Redact tokens, request payloads, descriptions, amounts, SQL, paths and traces from logs and errors.
- Write Tools require a persistent idempotency key scoped by business, user, Tool and key. Canonicalize the payload, hash it, enforce a unique index, store the result, replay the original result for the same payload, and conflict on a changed payload. Movement, balance and idempotency state commit or roll back together.
- No custom ACL, per-Tool approval, OAuth or Passport.

## Implementation rules
- Use official SDK Server, Tool, Request, Response, schema, route and testing APIs from the Composer-locked version. Verify signatures against the installed package source.
- One PHP file per Tool. Explicit registration in the central Server. SDK discovery is authoritative; no duplicate custom registry.
- Constructor injection where the SDK supports it. The installed SDK resolves Tool instances and invokes handlers through the Laravel container; use constructor injection for Actions/repositories.
- Define input and output schemas; bound pagination and date ranges. Amounts are decimal strings; dates are `Y-m-d`.
- Reuse existing Application logic where it exists. If no reusable Action exists, extract only the exact single-entry/batch movement operation required, or the read projection required by the Tool. Keep HTTP/Blade behavior unchanged and run the mapped regression.
- No direct Eloquent, DB, HTTP or business calculations in Tools. Actions depend on repository contracts.
- Tests use synthetic DB fixtures and local SDK/HTTP calls; no external network. Test auth, identity, schemas, discovery, happy paths, failures, idempotency, concurrency and rollback.

## Phase summary
- **D04 — SDK and server foundation:** install the compatible SDK; publish/register `routes/ai.php`; configure one Streamable HTTP endpoint, the central `McpServer` metadata/instructions and explicit Tool registration; verify `initialize`, `tools/list`, `tools/call`, custom directory/namespace and dependency injection; add safe errors and correlation logs. Accepted.
- **D05 — Security:** reuse Sanctum and the active-account rule; resolve actor/business server-side; add persistent write idempotency and transaction boundaries; rate-limit; redact logs; run the negative security suite.
- **D06 — Five MVP Tools:** implement one Tool per task, reusing or minimally extracting existing Actions/DTOs/repository contracts. Remove the smoke Tool. Preserve HTTP behavior.
- **D07 — Acceptance:** verify authenticated remote connection, exact discovery/schemas, all read/write Tools, identity/isolation, idempotency/concurrency, rollback, safe errors, rate limits, MCP Inspector and the full D02 regression. Produce secret-free client setup documentation.

## Completion
All five approved MVP Tools work through the authenticated remote MCP endpoint; only those capabilities are exposed; HTTP/Blade regressions remain green; security/idempotency/concurrency/rollback tests pass; no direct persistence or business logic exists in MCP Presentation; Inspector evidence and client handoff are recorded. No Gateway dependency.

## Future, not MVP
ToolSearch/native searchable catalogue only when Tool count justifies it; Resources and Prompts for concrete client workflows; Apps, Skills and streaming only for demonstrated needs; multi-business support only after an approved architecture change. D08 Gateway integration remains separately gated.
