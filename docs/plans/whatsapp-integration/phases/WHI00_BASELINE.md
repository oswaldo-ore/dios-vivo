# WHI00 — Baseline and file inventory

## Objective
Reuse existing audits and accepted evidence to pin the Dios Vivo baseline, reconcile the real Gateway REST contract and complete file-by-file dispositions. No broad repeat audit and no runtime edits.

## Prerequisites
- Read `AGENTS.md` and `.opencode/skills/create-plan/SKILL.md`.
- Read this plan's [INVENTORY.md](../INVENTORY.md).
- Reuse the [delegated authentication audit](../../gateway-delegated-authentication/audits/AUDIT.md), [Dios Vivo source audit](../../../audits/2026-12-14-dios-vivo-source/AUDIT.md), [DV01 panel audit](../../mcp-gateway/audits/DV01_PANEL_SCOPE.md) and accepted [DV01 evidence](../../mcp-gateway/phases/DV01_WHATSAPP_INTEGRATION.md).


## Affected components

- Current Dios Vivo Git branch/PR and the pinned source audits.
- `app/Modules/Gateway/**`, routes, provider bindings, config, panel/JS and direct tests (read-only).
- Legacy WhatsApp Business controllers, utilities, routes and views (consumer mapping/protection only).
- Gateway repository routes/controllers/requests/resources (read-only contract comparison).

## Tasks

- [x] **WHI00-01 — Pin current source and plan baselines.**
  - Objective: identify exact Dios Vivo branch/head, current PR diff and source state.
  - Depends on: none
  - Complexity: low
  - Recommended agent: orchestrator
  - Parallelizable: no; establishes baseline.
  - Required reading: `AGENTS.md`, plan README and referenced audits.
  - Affected flows: new Gateway WhatsApp panel/lifecycle only.
  - Allowed scope: read-only Git/source inspection and plan evidence.
  - Out of scope: source edits, Gateway writes, broad new audit.
  - Expected files / shared resources: Git refs, PR diff and audit references.
  - Acceptance: exact branch/head and audit baselines recorded; source drift listed with evidence.
  - Required tests: none.
  - Evidence: pinned static verification in CONTRACT.md and INVENTORY.md; see handoff below.

- [x] **WHI00-02 — Complete direct-consumer inventory.**
  - Objective: search every new-integration file and its direct/indirect consumers; finalize KEEP / MODIFY / REPLACE / REMOVE / BLOCKED for each exact path.
  - Depends on: WHI00-01
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; one reconciled inventory owns all dispositions.
  - Required reading: `INVENTORY.md`, source audit and relevant repository-search evidence only when it resolves a concrete unknown.
  - Affected flows: six assistant lifecycle operations; legacy business flows for protection only.
  - Allowed scope: references, DI, routes, views, JS, tests, Composer/env/docs searches; inventory edits only.
  - Out of scope: modifying/deleting application code or unrelated legacy cleanup.
  - Expected files / shared resources: `app/Modules/Gateway/**`, `routes/web.php`, `app/Providers/AppServiceProvider.php`, Gateway Blade/JS, tests, `app/Utils/Whatsapp*`, legacy controllers and their views.
  - Acceptance: every candidate has exact references, flow impact, replacement (if any), risk and test coverage; protected Business WhatsApp consumers are mapped; no unsupported REMOVE status remains.
  - Required tests: none; static search evidence only.
  - Evidence: pinned static verification in CONTRACT.md and INVENTORY.md; see handoff below.

- [x] **WHI00-03 — Reconcile current Gateway REST contract.**
  - Objective: compare each Laravel operation with actual Gateway route, method, auth, body, response DTO, status mapping, idempotency and QR cache behavior.
  - Depends on: WHI00-01
  - Complexity: high
  - Recommended agent: orchestrator
  - Parallelizable: no; contract is shared by client and panel.
  - Required reading: historical provider contract, delegated-authentication contract and retained Gateway audit.
  - Affected flows: create, account, QR, status, disconnect and reconnect.
  - Allowed scope: read-only Gateway inspection when authorized; local contract mapping/documentation.
  - Out of scope: Gateway changes or guessed paths.
  - Expected files / shared resources: `GatewayRestAssistantClient.php`, `GatewayAssistantResponse.php`, `GatewayEndpoint.php` and Gateway route/controller/request/resource sources.
  - Acceptance: exact route/DTO matrix has source references; every mismatch is recorded before client changes.
  - Required tests: none.
  - Evidence: pinned static verification in CONTRACT.md and INVENTORY.md; see handoff below.

## Phase Acceptance
- Baseline pinned and reproducible.
- File inventory has a disposition for every exact in-scope file.
- Legacy WhatsApp Business consumers mapped.
- Current Gateway contract source-backed.
- No runtime file changed/deleted.

## Blockers
- Gateway read-only inspection requires authorization if retained evidence is insufficient.
- Unknown consumers remain BLOCKED.

## New Gateway alignment
Use [current contract](../CONTRACT.md). Independent QR renewal is excluded; do not refactor renewal-only artifacts. Remove them during WHI02 after route/UI cutover. Protected MCP/login are separate blocked compatibility concerns, not WhatsApp prerequisites. Preserve security and reconcile uncertain mutations without assuming legacy provider idempotency.

## Static verification handoff
Pinned Dios Vivo bc035e61fbc3586c8fb9f4165dc772fbc87af022 and AI Gateway 71e0e862c411e7c333953cc9ac6dee50ae37fef0. Auth, identity, response wrapper, enums and direct renewal/shared-service consumers verified in CONTRACT and INVENTORY. WHI00-01 and WHI00-03 complete for static planning. WHI00-02 targeted disposition complete; exhaustive reverse-reference proof is deferred to WHI02 before deletion. No runtime tests executed. Proceed to WHI01 without repeating broad audit.
