# Dios Vivo — WhatsApp / Gateway / MCP integration

Status: **PLANNING ONLY**. No implementation authorized by this documentation commit.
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

## Plan index (do not duplicate checklist state here)
| Phase | Purpose | Dependency | File |
| --- | --- | --- | --- |
| DV00 | Migration, evidence, contract discovery | PR #4 | [DV00](phases/DV00_DISCOVERY.md) |
| DV01 | Technical integration identity and credential lifecycle | DV00 and approved contract | [DV01](phases/DV01_INTEGRATION_SECURITY.md) |
| DV02 | Gateway/Evolution assistant admin panel | DV01; Gateway endpoint review | [DV02](phases/DV02_WHATSAPP_ADMIN.md) |
| DV03 | WhatsApp account binding and 24-hour login | DV01 | [DV03](phases/DV03_USER_AUTH.md) |
| DV04 | Per-call signed actor assertion and request-scoped actor security in MCP | DV01, DV03 | [DV04](phases/DV04_DELEGATED_MCP.md) |
| DV05 | Finance read Tools | DV04 | [DV05](phases/DV05_READ_TOOLS.md) |
| DV06 | Finance write Tools and idempotency | DV04, DV05; schema approval | [DV06](phases/DV06_WRITE_TOOLS.md) |
| DV07 | Integration acceptance and regressions | DV02, DV03, DV04, DV05, DV06 | [DV07](phases/DV07_ACCEPTANCE.md) |
| DV08 | Operational handoff and controlled release | DV07; explicit deploy approval | [DV08](phases/DV08_OPERATIONS.md) |

## Shared documents
- [CONTRACT.md](CONTRACT.md): proposed versioned transport/security contract, updated to link + code authentication and Gateway's signed actor assertion.
- [GATEWAY_AUTHENTICATION.md](references/GATEWAY_AUTHENTICATION.md): observed Gateway callback, exact headers/payload, selected login flow, 24-hour target, gaps and acceptance matrix.
- [GATEWAY_PLAN.md](GATEWAY_PLAN.md): exportable companion plan for the other application; not an authorization to modify that repository.
- [EXECUTION.md](EXECUTION.md): mandatory discovery, local-directory authorization, approvals, test isolation and change limits.
- [PR4_AUDIT.md](audits/PR4_AUDIT.md): observed implementation, defects/risks and reused evidence.
- [HISTORY.md](HISTORY.md): D04 verified historical evidence; no new phases reported complete.

## Execution authorization
This change **authorizes documentation publication only**. DV00–DV08 tasks are all unchecked; executing code, creating migrations, rotating secrets, changing external systems and production deployment require separate approval. DV00 is the first eligible task. Use the repository's execute-plan/resume-plan skills and acceptance evidence; stop at explicit gates.

## Hard architecture constraints
- Preserve Laravel 13/PHP 8.3 and D02 Pest regression baseline. No broad refactoring, no upgrade or production migration.
- One MCP server, five approved finance Tools only after retiring smoke_test; native SDK tools/list is the discovery source.
- Tool -> DTO -> Action -> repository contract -> infrastructure. No Model/DB/business calculations in Tools. No duplicate catalog or business authorization in Gateway.
- Current users, categories and books belong to **one business**, not tenants. Role checks currently appear at Blade presentation level rather than robust HTTP policies; **do not claim role enforcement**.
- Secure the administration panel with server-side privileged access using a minimal approved rule; without a reliable authorized administrator rule, block the panel (do not make it accessible to all active users).
- Define and test service identity vs end-user identity separately; use Gateway's signed actor assertion with a stable Dios Vivo subject claim, not a raw Gateway UUID or a second opaque grant.
- Do not build a per-user binding/session administration panel or per-user revoke UI in the MVP; do not remove internal security revocation capability.
