# Dios Vivo — Standard MCP OAuth migration

**Status:** Planning only. Runtime implementation, dependency changes, migrations, deployment and live verification are not authorized.

## Objective and requirements

Replace the existing Gateway-specific dual-credential authentication on /mcp/dios-vivo with standard MCP OAuth user-delegated authorization, using Laravel MCP and Laravel Passport. Keep Dios Vivo an independent MCP server usable by any compatible client. All four phases, including compatibility, implementation, cleanup and acceptance, are independent of any consumer repository, implementation status, deployment or release. Validate the replacement with a generic isolated MCP test client; real-consumer interoperability and production cutover are separate, owner-approved activities. The current AI Gateway is the AdonisJS repository, not the historical NestJS Gateway.

- [ ] Existing web login authenticates the real user and resumes OAuth consent; the server validates the user and business permissions on every protected call.
- [ ] Standard resource/authorization-server metadata, authorization-code grant with S256 PKCE, Bearer access tokens, provider-controlled expiry and optional refresh/rotation/revocation work with a generic MCP client.
- [ ] Preserve the exact five-tool catalog, DTOs, finance Actions/repositories, idempotency, bounded reads, strict MCP validation, safe errors and existing WhatsApp/REST management.
- [ ] Remove the legacy MCP-only technical/PAT contract and stale settings API after the replacement is proven on isolated fixtures. Real credential revocation and production cutover remain separately approved after affected consumers are ready. MCP tab remains informational and independent of a particular client.

These are functional review items, not executable task checkboxes.

## Current state and evidence

Reviewed 2026-12-26 against [Dios Vivo main 273964c](https://github.com/oswaldo-ore/dios-vivo/tree/273964cc4f779973710ef44c783c987472fd62da) and [AI Gateway main 79a5697](https://github.com/oswaldo-ore/ai-gateway/tree/79a5697eaade133d5fd7bad75fe1fdc5e8325a66).

- composer.lock: Laravel 13.46.0, laravel/mcp 1.4.0, Sanctum 4.5.0; Passport absent.
- routes/ai.php registers the server with RequireGatewayMcpPrincipal and CorrelateMcpErrors. The first requires technical X-Gateway-MCP-Token plus a user's gateway-mcp Sanctum PAT even on discovery; resolves the enabled user into GatewayFinancialActor. It also owns request size/strict JSON and RPC restrictions. The historical browser handoff has been retired; do not restore it.
- The current five Tools (list_categories, create_category, get_balance, list_movements, register_movements) use a verified actor rather than caller-supplied user_id. Keep their business Actions/DTOs stable.
- GatewayRestAssistantClient still reads/writes /api/v1/mcp/connections; the new Gateway has no such route and stores its endpoint on projects.mcp_endpoint. ShowWhatsAppPanelAction still calls readMcp() on the MCP tab though mcp-tab.blade.php is informational. The PUT route and legacy settings contract are candidates for deletion, not a reason to restore that Gateway API.
- The [legacy delegated authentication plan](../gateway-delegated-authentication/README.md) records the old contract, not the new target. Current protections remain until the authorized cutover.

## Solution

Read [DECISIONS.md](DECISIONS.md) for library versions, compatibility and security choices; [DATA_MODEL.md](DATA_MODEL.md) for Passport-owned tables and legacy token retirement. Freeze the server contract against the MCP OAuth standard and a generic isolated client, without introducing consumer-specific domain logic, proprietary OAuth callbacks or channel state in Dios Vivo.

## Exclusions

No finance refactor, role redesign, new users/memberships, new MCP tools, WhatsApp QR/provider lifecycle changes, old Gateway handoff/auth API, custom OAuth engine or broad Sanctum removal. No browser redesign or MCP settings UI; keep information about a generic MCP endpoint. No general dependency upgrades or destructive historical migration edits.

## Execution sequence

| Phase | Dependency / outcome |
| --- | --- |
| [D01 — Compatibility](phases/D01_COMPATIBILITY.md) | Independent Laravel MCP/Passport compatibility and source-backed OAuth contract with a generic test client. |
| [D02 — OAuth server](phases/D02_OAUTH_SERVER.md) | After D01; implement Passport/MCP auth and prove replacement with a generic isolated client. |
| [D03 — Legacy cleanup](phases/D03_LEGACY_CLEANUP.md) | After D02 isolated replacement proof; remove obsolete code and rehearse retirement on disposable fixtures only. |
| [D04 — Final acceptance](phases/D04_ACCEPTANCE.md) | After D03; independent regressions and release candidate acceptance, not deployment. |

The only task dependencies are DV-OAUTH-01 → DV-OAUTH-02 → DV-OAUTH-03 → DV-OAUTH-04 and existing owner approval gates. Within this repo run serially because auth, providers, views and tests overlap. No consumer sign-off or integration proof blocks phase acceptance. Validate the complete replacement on disposable fixtures before deleting obsolete code; do not revoke real credentials or deploy the replacement until affected consumers are ready and the owner separately authorizes cutover.

## Verification and rollback

Use current Pest/isolated MySQL strategy; fake external HTTP/Gateway/Evolution/AI, exercise real local protocol handlers and existing finance Actions. Targeted regressions per phase; full relevant suite once at final acceptance. No Docker per suite, live calls, actual user data or secrets. Separate owner approval for real WhatsApp E2E. Rehearse package migrations and rollback in a disposable DB; do not enable two auth mechanisms as an unnoticed fallback, drop historical migration files or delete unrelated data. Before separately authorized production cutover, verify affected consumers are ready, the compatible client, backups/rollback and exact real token revocation inventory; obsolete tokens are not resurrected by rollback. These operational checks do not block independent D04 acceptance.

## Current status and resume

- Next eligible research task: DV-OAUTH-01; execution requires owner authorization. No consumer-owned task or phase is a prerequisite.
- No task accepted. This plan does not supersede live middleware until replacement validation and cutover. Read AGENTS.md and applicable architecture/skill contracts before execution.
- Evidence: [HISTORY.md](HISTORY.md). One cohesive commit per PR update; no merge/deployment implied.
