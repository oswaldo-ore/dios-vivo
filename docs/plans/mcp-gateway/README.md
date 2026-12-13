# Dios Vivo — WhatsApp / Gateway / MCP integration

Status: **CONTRACT v1.0 and consolidated roadmap proposed; implementation remains gated by DV00-04 approval.**
Owner: Dios Vivo repository. Gateway is a separate NestJS application.
Baseline: PR #4, `feature/mcp`, inspected head `de7ed9b0d1c96fb37c70432f62b8a6b2aee0cd07`.
Planning method: `.opencode/skills/create-plan/SKILL.md` and `references/PLANNING_CHECKLIST.md`.

## Goal
From Dios Vivo's administration UI, manage one WhatsApp assistant through Gateway/Evolution; connect Gateway as one authenticated MCP client; let existing active Dios Vivo users authenticate from WhatsApp and consult/register financial data through Gemini and MCP.

## Non-negotiable order
1. WhatsApp administration and service-to-service integration.
2. Three read-only finance Tools and Gemini consumption fixtures.
3. Income/expense write Tools built and tested only with synthetic identities.
4. **End-user WhatsApp authentication LAST**, followed by signed actor verification and guarded registration of the five finance Tools.
5. Joint acceptance and operations.

End-user authentication (link, six-digit code, callback, fixed 24-hour session, signed actor assertion and replay protection) must not start before Sections 1–3 are accepted. Service credentials and manager authorization are earlier administrative prerequisites, not WhatsApp end-user authentication. Before the final section, finance calls on the normal MCP route must fail closed; no real user's financial data or writes may be exposed.

## Product and architecture decisions
- One Evolution assistant instance is managed by Gateway; Dios Vivo owns the administrator panel and calls Gateway REST. Do not duplicate the panel in Gateway.
- One remote Streamable HTTP MCP endpoint `/mcp/dios-vivo`, one Gateway technical client configuration. Reuse the official Laravel MCP SDK and accepted D04 infrastructure.
- Existing active Dios Vivo users use the existing account/login. They share the existing singleton business ledger; no per-user ledger, new roles, duplicate ACL or manual per-tool approvals.
- Option A user login: Gateway sends a high-entropy link and separate six-digit code to the originating WhatsApp sender. User signs into Dios Vivo and enters the code. Both expire together after 10 minutes, are single-use and allow at most five incorrect attempts. Gateway owns the persistent WhatsApp identity link and fixed, non-sliding 24-hour session.
- Gemini proposes; Gateway validates and confirms writes; Laravel independently authorizes and executes. Gemini cannot choose identity, URL, credentials or permissions.
- Gateway never accesses Dios Vivo MySQL or duplicates finance rules.
- No merge, deployment, live WhatsApp test or production data access is implied by this plan.

## Baseline
- Laravel upgrade D00–D03 and MCP infrastructure D04 are accepted historical work; do not reimplement them.
- PR #4 at inspected head `de7ed9b`: 11 commits, 43 changed paths, 1,748 additions and 223 deletions.
- Current MCP route uses Sanctum and correlated error middleware. The server currently registers only temporary `smoke_test`; the five finance Tools are not yet implemented.
- Superseded D04–D08 plans and the original standalone MCP plan were removed after their applicable requirements were reconciled into the active phases, CONTRACT and retained audit/history evidence. There is no executable legacy plan directory.
- Completed discovery and evidence remain in [DV00](phases/DV00_DISCOVERY.md), [account/finance audit](audits/DV00_ACCOUNT_FINANCE.md), [Gateway contract audit](audits/DV00_GATEWAY_CONTRACT.md) and [PR4 audit](audits/PR4_AUDIT.md).

## Authoritative delivery sections

There is one checklist per delivery section. The original DV task IDs are preserved inside the consolidated files; do not recreate the removed phase files or duplicate their checklists.

| Order | Section and authoritative checklist | Included original tasks | Exit |
| --- | --- | --- | --- |
| 0 | [Discovery and approval](phases/DV00_DISCOVERY.md) | DV00-01–04 | Contract, manager rule and exact schema approved before implementation. |
| 1 | [WhatsApp and technical integration](phases/DV01_WHATSAPP_INTEGRATION.md) | DV01-01–04; DV02-01–03 | Manager-only panel, Gateway REST client, assistant connection/QR/status lifecycle and technical MCP configuration. No end-user login. |
| 2 | [Read Tools and Gemini fixtures](phases/DV02_READ_TOOLS_GEMINI.md) | DV05-01–03; DV02-05 | Three read Tools and shared synthetic catalog/proposal/result/error fixtures. No live finance exposure. |
| 3 | [Financial writes — isolated](phases/DV03_FINANCIAL_WRITES.md) | DV06-01–04 | Two write Tools, exact-money/idempotency behavior and isolated MySQL concurrency with synthetic actors. Not enabled on normal route. |
| 4 | [End-user authentication — LAST](phases/DV04_USER_AUTH_LAST.md) | DV03-01–07; DV04-01–05; DV05-04; DV06-05 | Link/code, 24h session, signed actor/replay protection, request-scoped identity and guarded registration of exactly five finance Tools. |
| 5 | [Joint acceptance and operations](phases/DV05_ACCEPTANCE_OPERATIONS.md) | DV07-01–06; DV08-01–04 | Cross-project contract tests, full regression, user-owned live E2E, rollback and explicit release approval. |

Task IDs and acceptance criteria inside these six files are the only active Dios Vivo checklist. Original IDs are retained for evidence and traceability. Dependencies are sequential by section; tasks may run in parallel only where the checklist explicitly identifies disjoint write sets and independent test resources.

## Shared documents
- [CONTRACT.md](CONTRACT.md): proposed v1.0 normative contract. Do not alter decisions without approval.
- [EXECUTION.md](EXECUTION.md): authorization, read-only Gateway preflight, safety and verification rules.
- [GATEWAY_PLAN.md](GATEWAY_PLAN.md): companion handoff for the separate Gateway repository; no Gateway edits authorized here.
- [CONTRACT_SCHEMA_AND_VERIFICATION.md](references/CONTRACT_SCHEMA_AND_VERIFICATION.md): schema proposals and migration-specific approval gates.
- [GATEWAY_AUTHENTICATION.md](references/GATEWAY_AUTHENTICATION.md): audited Gateway identity/callback comparison.
- [HISTORY.md](HISTORY.md): concise verified history.
- [audits/](audits/) and [HISTORY.md](HISTORY.md): retained evidence and historical execution results; the active phases and CONTRACT are the only implementation sources of truth.

## Current authorization
Only documentary consolidation on `feature/mcp` is authorized by the current request. DV00-04 remains open. No runtime code, migration, Gateway modification, external E2E, merge, deployment or release is authorized. After explicit contract/schema approval, Section 1 is the first implementation section.

## Hard constraints
- Preserve Laravel 13/PHP 8.3 and existing Pest regression behavior; no broad refactoring or unrelated HTTP/Blade changes.
- Exactly one MCP server. Retire `smoke_test` only when final guarded registration is accepted.
- Tool → DTO → Action → repository contract → infrastructure. No Eloquent/DB/business logic in Tools. Controllers call one Action; Actions use repository/client contracts, not Models; repositories own Eloquent; clients own HTTP. One file per Action/DTO/Request/Resource/Job responsibility.
- The Gateway integration must be a modular Laravel slice, not one giant service/controller file. Create directories incrementally when a task needs them; no empty scaffolding.
- Keep technical service identity distinct from WhatsApp end-user identity. Never use the Sanctum technical token owner as the finance actor.
- No per-user binding/session admin UI in MVP; retain internal security revocation.
- Tests use synthetic fixtures, isolated databases and mocked Gateway/Evolution/Gemini/MCP services; unexpected external traffic must fail.
