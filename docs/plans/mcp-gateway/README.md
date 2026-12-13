# Dios Vivo — WhatsApp / Gateway / MCP integration

Status: **CONTRACT v1.0 and reordered roadmap proposed for review**. Implementation is not authorized.
Owner: Dios Vivo repository. Companion implementation: Gateway (independent NestJS application).
Baseline: PR #4, branch feature/mcp, commit bc1e9c40c94b0dc691783c9477542b269e27ef50 (12 December 2026).
Planning method: .opencode/skills/create-plan/SKILL.md and references/PLANNING_CHECKLIST.md.

## Goal
From the Dios Vivo administration UI, manage a WhatsApp assistant through Gateway/Evolution API; connect Gateway as one authenticated MCP client; allow existing active Dios Vivo users to authenticate from WhatsApp and consult/register financial data through Gemini and MCP.

## Product decisions
- WhatsApp assistant number: one Evolution instance managed by Gateway; QR and connection status surfaced in Dios Vivo administration. This is NOT end-user authentication.
- MCP: one remote Streamable HTTP endpoint /mcp/dios-vivo, one gateway technical client configuration for the project. Reuse the official Laravel MCP SDK and existing D04 infrastructure.
- Users: already exist in Dios Vivo; **all active users may read and register** within the existing singleton shared business ledger. No new user roles, ACL mirror, per-tool approvals or per-user ledgers.
- User login: **Option A — link + six-digit one-time code**. Gateway sends a high-entropy login link and separate code to the originating WhatsApp sender. User opens the link, signs in through Dios Vivo's existing web login, and enters the code. Dios Vivo signs the server-to-server callback; Gateway verifies both proofs and creates the channel identity link/session. Never ask for passwords in WhatsApp.
- Gateway owns the persistent WhatsApp identity link and a **fixed 24-hour session**. Session expires absolutely after 24 hours, without sliding or message-based renewal; user repeats link + code + Dios Vivo login after expiry. Dios Vivo remains the IdP and financial authorization authority.
- The URL challenge and six-digit code expire together after **10 minutes**, are single-use and allow at most five incorrect attempts.
- MVP administration covers only assistant WhatsApp setup and MCP integration. User-binding/session listings and individual revoke controls are explicitly deferred; internal security/operations revocation remains available.
- Gemini proposes tool calls; Gateway validates, obtains confirmation for financial writes and executes; Laravel independently authorizes and executes. No direct Gemini-to-MCP transport or user-supplied actor keys.
- Gateway stays generic/reusable; no direct access to Dios Vivo MySQL or replicated finance rules.
- No merge, deployment, external WhatsApp test or production data access covered by planning authorization.

## Baseline and migration
- D00–D03 of update-laravel accepted and retained there. D04 infrastructure accepted in the historical plan and evidence moved here, **not reimplemented**.
- Currently registered: /mcp/dios-vivo, auth:sanctum, CorrelateMcpErrors, McpServer, temporary smoke_test only; five finance tools **not present** in PR #4.
- Old D04–D08 checklists and MCP_SERVER_PLAN archived unchanged under [legacy/](legacy/). They are **reference only**, not executable checklists. Original IDs retained in archive.
- New authoritative checklist IDs: DV00–DV08. Gateway companion uses GW00–GW06 and must be adapted after inspecting its local code.
- The original Laravel upgrade history was kept for D00–D03; the D04 execution evidence now lives in [HISTORY.md](HISTORY.md).
- Existing architecture documentation may describe independent MCP without Gateway. Resolve its conflicts in DV00/DV04, never silently interpret it as current implementation authorization.

## Proposed execution order and scope

Stage numbers give scheduling priority; the existing DV and GW task IDs and owning checklists remain authoritative. Scope estimates are relative to this plan and exclude Gateway implementation. All stages require approval of both the contract and this roadmap. Dios Vivo implements against synthetic fixtures first; Gateway's stages run later under separate authorization.

| Stage | Existing task mapping and prerequisites | Scope and exit |
| --- | --- | --- |
| 0 — Discovery and approval | [DV00](phases/DV00_DISCOVERY.md). Explicit CONTRACT v1.0/schema and roadmap sign-off before any DV01 task. | **Medium**, evidence and approval only. Preserve completed discovery. |
| 1 — WhatsApp administration | [DV01-01, 03, 04](phases/DV01_INTEGRATION_SECURITY.md) → [DV02-01/02](phases/DV02_WHATSAPP_ADMIN.md). Gateway GW01 is external verification, not a local coding dependency. | **Medium**, integration module, manager guard, outbound service credentials, panel, fake connection/QR/status/renew/disconnect/reconnect and safe failure states. |
| 2 — Technical MCP configuration | [DV01-02](phases/DV01_INTEGRATION_SECURITY.md) + Stage 1 prerequisites → [DV02-03](phases/DV02_WHATSAPP_ADMIN.md). | **Medium**, scoped PAT, canonical endpoint, candidate discovery/test, activation/deactivation and revocation tests. Technical discovery is allowed; financial `tools/call` fails closed without the verified actor. |
| 3 — Finance queries | [DV05-01–03](phases/DV05_READ_TOOLS.md) after Stage 2. | **Medium**, three read-only Tools/DTOs/Actions/repos and isolated Unit/Feature tests. No registration of finance Tools in the normal route yet. |
| 4 — Gemini and MCP consumption contract | [DV02-05](phases/DV02_WHATSAPP_ADMIN.md) after the discovery boundary and read Tool schemas. Gateway [GW02 and GW04](GATEWAY_PLAN.md) later consume the same fixtures under separate approval. | **Small in Dios Vivo**, validate native catalog and fake proposal/read/error flow without Gemini/WhatsApp traffic. No duplicate orchestrator or finance logic. Stage 4 local fixture, not Gateway runtime, precedes Stage 5. |
| 5 — Finance writes, isolated | [DV06-01–04](phases/DV06_WRITE_TOOLS.md) after Stage 4 and specific migration approval. Gateway [GW05](GATEWAY_PLAN.md) owns confirmation. | **High**, exact money migration rehearsal, transaction, idempotency, two write Tools and test-only drafts/synthetic actors; no normal-route registration or real writes. |
| 6 — User binding and sessions | [DV03](phases/DV03_USER_AUTH.md) after isolated write preparation. Gateway GW03 later verifies challenge/session behavior against shared fixtures. | **High**, existing login and signed binding, ten-minute link+code/five attempts, 24-hour session contract, internal revocation; no link/session admin UI. |
| 7 — Signed actor and finance enablement checks | [DV04](phases/DV04_DELEGATED_MCP.md) after DV03; then [DV05-04](phases/DV05_READ_TOOLS.md) and [DV06-05](phases/DV06_WRITE_TOOLS.md) for secured registration and local isolated protocol/concurrency evidence. | **High**, actor proof, replay protection, local account checks and parallel identity isolation. Register tools only behind approved guards and disabled live setup; no real user operations until joint acceptance and release approval. |
| 8 — Joint acceptance and operations | [DV07](phases/DV07_ACCEPTANCE.md) after DV02–DV06 and Gateway GW01–GW05 joint evidence; [DV08](phases/DV08_OPERATIONS.md) after DV07 and owner release approval. | **High**, shared Unit/Feature/contract fixtures, true MySQL concurrency, regressions, monitoring/rollback rehearsal. User runs real E2E later. No deployment or live money by default. |

The proposed [Gateway module layout](references/GATEWAY_MODULE_LAYOUT.md) applies to stages 1, 2 and 6. Finance Tools remain in the existing MCP server and delegate to Finance. The priority inversion does not change any CONTRACT v1.0 requirement: before stages 6–7, early Tool verification runs via fixtures, Actions or the SDK testing helper, outside the normal financial execution route.

## Shared documents
- [CONTRACT.md](CONTRACT.md): v1.0 proposal for approval, including the endpoint catalog and linked schema/test budget.
- [GATEWAY_AUTHENTICATION.md](references/GATEWAY_AUTHENTICATION.md): observed Gateway callback, exact headers/payload, selected login flow, 24-hour target, gaps and acceptance matrix.
- [GATEWAY_PLAN.md](GATEWAY_PLAN.md): exportable companion plan for the other application; not an authorization to modify that repository.
- [EXECUTION.md](EXECUTION.md): mandatory discovery, local-directory authorization, approvals, test isolation and change limits.
- [PR4_AUDIT.md](audits/PR4_AUDIT.md): observed implementation, defects/risks and reused evidence.
- [HISTORY.md](HISTORY.md): verified historical and current plan evidence.

## Execution authorization
Current scope: DV00-04 contract/schema proposal and documentary roadmap reordering. Explicit approval of CONTRACT v1.0, its schema budget and the roadmap is required before DV01. Runtime changes, migrations, Gateway edits, external E2E and release actions are outside current authorization.

## Hard architecture constraints
- Preserve Laravel 13/PHP 8.3 and D02 Pest regression baseline. No broad refactoring, no upgrade or production migration.
- One MCP server, five approved finance Tools only after retiring smoke_test; native SDK tools/list is the discovery source.
- Tool -> DTO -> Action -> repository contract -> infrastructure. No Model/DB/business calculations in Tools. No duplicate catalog or business authorization in Gateway.
- Current users, categories and books belong to **one business**, not tenants. Role checks currently appear at Blade presentation level rather than robust HTTP policies; **do not claim role enforcement**.
- Secure the administration panel with server-side privileged access using a minimal approved rule; without a reliable authorized administrator rule, block the panel (do not make it accessible to all active users).
- Define and test service identity vs end-user identity separately; use Gateway's signed actor assertion with a stable Dios Vivo subject claim, not a raw Gateway UUID or a second opaque grant.
- Do not build a per-user binding/session administration panel or per-user revoke UI in the MVP; do not remove internal security revocation capability.
