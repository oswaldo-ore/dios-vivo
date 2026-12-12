# Dios Vivo MCP MVP

## Goal
Expose a small, authenticated MCP interface over existing Dios Vivo business capabilities. Use the official laravel/mcp SDK and preserve modular DDD. Complete only after D03 (latest stable Laravel target) is accepted.

## MVP boundaries
Included: one remote Streamable HTTP server, one central application Server class named McpServer (extending Laravel\\Mcp\\Server), explicit native SDK Tool registration, authentication, server-side business identity, bounded read Tools, two financial write Tools, structured schemas/responses, persistent write idempotency, automated tests and MCP Inspector verification.

Excluded: custom ToolCatalog/ToolDefinition, ToolSearch, Resources, Prompts, Apps, Skills, streaming, local STDIO, multiple servers, Passport/OAuth unless existing auth/client constraints require it, Gateway integration (D08), WhatsApp, AI provider, custom protocol, broad refactoring, new business features and production deployment.

## Architecture
```
app/Mcp/Presentation/
  Servers/McpServer.php
  Middleware/                 # only when route middleware is insufficient
  Tools/
    Finance/
      Categories/ListCategoriesTool.php
      Balances/GetBalanceTool.php
      Movements/ListMovementsTool.php
      Movements/RegisterIncomeTool.php
      Movements/RegisterExpenseTool.php

app/Modules/Finance/
  Domain/
  Application/{Context}/{Actions,DTOs}/
  Infrastructure/{Models,Repositories,Providers}/
  Presentation/Http/{Controllers,Requests,Resources}/

routes/ai.php                 # official SDK route registration
```

MCP is an inbound Presentation adapter. The Server registers Tools; it owns no business logic. Tools validate MCP input, derive identity from authenticated context, map to DTOs, invoke one Application Action and return SDK responses. Actions are transport-independent and shared with HTTP where contracts match. Repositories and Models remain in the business module. Do not add MCP Domain/Application/Infrastructure layers or a custom catalogue.

Laravel documents its generator default as app/Mcp/Servers. Keep the agreed app/Mcp/Presentation path only after verifying Composer autoloading, namespace resolution, SDK discovery and generator workflow. Adapt generated class location deliberately; do not create duplicate Servers. Use official routes/ai.php registration.

## MVP tools
| Tool | Operation | Access |
|---|---|---|
| list_categories | Read existing categories | Read |
| get_balance | Read current business balance | Read |
| list_movements | Bounded, filtered movement query | Read |
| register_income | Existing income use case | Write |
| register_expense | Existing expense use case | Write |

Names are candidates. D01 must confirm real flows, inputs, outputs, ownership/business scope and HTTP behavior. If a capability does not exist, exclude it; do not invent accounts, currencies, transfers, edit/delete, closures or reports.

## Implementation rules
- Use official SDK Server, Tool, Request, Response, schema, route and testing APIs from the Composer-locked version. Verify signatures against installed package source.
- One PHP file per Tool. Explicit registration in central Server. SDK discovery is authoritative; no duplicate custom registry.
- Constructor DI where SDK supports it. If base Tool contract prevents it, document the SDK-specific exception and use Laravel container resolution.
- Define input and output schemas; bounded pagination and date ranges. Use decimal-safe amounts, never floating-point money.
- Authenticate at HTTP route. Prefer existing supported token auth (e.g. Sanctum if already installed); do not add Passport/OAuth or a new identity system without evidence and approval.
- Derive user/business identity from authenticated context. Never trust caller-supplied actor_id, user_id or business_id. Enforce existing authorization in each Action.
- Write Tools require persistent idempotency scoped by principal/business, Tool and key; canonical payload comparison; concurrency-safe uniqueness; atomic mutation/result; same-result replay; changed-payload conflict. Reuse existing safe mechanism if available; otherwise approve the minimum persistence change.
- No direct Eloquent, DB, HTTP or business calculations in Tools. Actions depend on repository contracts; preserve HTTP behavior when extracting shared use cases.
- Return structured minimal data; do not expose internal exceptions, secrets or unrelated financial data. Apply rate limits and redact logs.
- Automated tests use synthetic DB fixtures and local SDK calls; no external network. Test auth, business isolation, schemas, discovery, happy paths, failures, idempotency, concurrency and rollback.

## D04 — SDK and server foundation
Install compatible SDK; publish/register routes/ai.php; configure one Streamable HTTP endpoint, central McpServer metadata/instructions and explicit Tool registration. Verify initialize, tools/list and tools/call with a harmless Tool. Verify custom directory/namespace and constructor DI against installed SDK. Keep endpoint private/authenticated.

## D05 — Security
Use existing authentication integration; derive principal/business scope server-side; reuse business authorization; rate-limit; redact logs; implement and test write idempotency and transaction boundaries. No custom ACL or per-Tool approval workflow.

## D06 — Five MVP Tools
Confirm catalogue against D01. Implement one Tool at a time, reusing or minimally extracting existing Actions/DTOs/repository contracts. If no existing use case exists, implement only the exact capability approved; no unrelated refactoring. Remove unsupported candidates.

## D07 — Acceptance
Use SDK automated tests and MCP Inspector. Verify authenticated remote connection, discovery, schemas, read/write behavior, unauthorized and cross-business denial, duplicate/concurrent writes, rollback, structured errors and full D02 regression. Produce concise client setup documentation without secrets. No Gateway dependency.

## Completion
All approved MVP Tools work through authenticated remote MCP; only approved capabilities are exposed; HTTP/Blade regressions remain green; security/idempotency tests pass; no direct persistence/business logic in MCP Presentation; Inspector evidence and client handoff recorded.

## Future, not MVP
ToolSearch/native searchable catalogue only when tool count justifies it; Resources and Prompts for concrete client workflows; Apps, Skills and streaming only for demonstrated needs. D08 Gateway integration remains separately gated.
