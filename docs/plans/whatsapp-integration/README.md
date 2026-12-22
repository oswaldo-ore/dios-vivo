# WhatsApp integration — modernization and cleanup

**Status:** Planning baseline. Creating this plan does not authorize runtime implementation.

## Objective

Consolidate the new Gateway-backed WhatsApp assistant integration in Dios Vivo as the only supported administrator integration. Improve its architecture and behavior, then remove only code proven obsolete after replacement.

## Scope

- New Dios Vivo integration under `app/Modules/Gateway`: WhatsApp administration, its Gateway REST client, configuration, routes, panel, JS and direct tests.
- Six operations: create account, show account, show QR, show status, disconnect and reconnect.
- Correct Action/Repository/DTO/Request/Resource/Controller boundaries, client transport, security, error handling and UI state.
- File-by-file disposition inventory for every candidate.
- Compatibility with actual Gateway routes, DTOs, authentication and errors. Gateway is external and read-only; this plan never changes its repository.
- Login handoff and delegated MCP credentials remain governed by the [delegated authentication plan](../gateway-delegated-authentication/README.md). Do not create a second login, callback, PAT or MCP identity implementation.

## Protected scope — legacy WhatsApp Business

Do not modify, replace, delete, rename or route around:
- `app/Utils/WhatsappBussines.php`
- `app/Utils/WhatsappNodeJs.php`
- `app/Http/Controllers/WhatsappController.php`
- `app/Http/Controllers/BusinessController.php`
- `app/Http/Controllers/MonthlyClosureController.php`
- Their existing routes, views, business configuration, contact data, notifications, PDF/media flows and dependencies.

The source search confirms `WhatsappBussines` is consumed by `WhatsappController`, `BusinessController` and `MonthlyClosureController`, and depends on `WhatsappNodeJs`. These files are not obsolete because a newer Gateway integration exists. Keep them unchanged. Any migration of WhatsApp Business requires a separate plan and authorization.

## Current state and audit references — reuse, do not repeat

- [Delegated authentication audit](../gateway-delegated-authentication/audits/AUDIT.md) and [removal inventory](../gateway-delegated-authentication/REMOVAL_INVENTORY.md): cross-project boundaries and final PAT contract.
- [Dios Vivo source audit](../../audits/2026-12-14-dios-vivo-source/AUDIT.md): findings on modified PR files, including Gateway module boundaries and DTO/Request conventions. Its coverage limitation applies; it is not a full audit of untouched files.
- [Previous WhatsApp phase](../mcp-gateway/phases/DV01_WHATSAPP_INTEGRATION.md): accepted historical implementation and test evidence; do not duplicate its checklist or claim historical tests were rerun.
- [Previous provider ownership record](../mcp-gateway/WHATSAPP_PROVIDER_OWNERSHIP.md): historical contract/evidence only.
- [Panel authorization audit](../mcp-gateway/audits/DV01_PANEL_SCOPE.md): role mapping, view-composer exception and regression constraints.

Do not repeat these audits unless current source or verified Gateway contract contradicts them. Record exact contradictions and inspect only affected flows.

## Affected flows and risks

| Flow | Scope / risk |
|---|---|
| Administrator opens assistant panel | Panel data must come from the current Gateway REST contract; no secret or provider state is mirrored into browser storage. |
| Start connection and QR | Conflict reconciliation, transient QR, bounded decoding and no-store responses must remain. |
| Status and QR retrieval | Show authoritative Gateway state; clear stale QR after expiry, failure or generation change. |
| Disconnect and reconnect | Require existing administrator confirmation; reconcile uncertain mutations before another attempt. |
| Gateway transport | Endpoint/path/DTO drift, TLS/IP pinning, redirects, timeouts and redaction are integration risks. |
| Legacy WhatsApp Business | Protected regression boundary: business session, notifications and monthly-closure media must not change. |
| Login and MCP handoff | Cross-plan dependency only; delegated PAT and MCP credentials are governed by the delegated-authentication plan. |

Primary risks are accidental deletion of shared legacy WhatsApp dependencies, route/DTO mismatch with Gateway, lifecycle duplication or blind retries, direct persistence/HTTP in Actions, and unintended changes to shared routes/config/provider bindings. WHI00 resolves uncertain consumers and contract drift before implementation.

## Target architecture

`Blade / HTTP Controller → Request → one Application Action → application contract → Repository or Gateway client → DTO / Resource`

- Actions coordinate one use case; no direct Eloquent, DB facade, raw SQL or HTTP calls.
- Repositories own persistence and expose specific operations; they do not orchestrate application workflows.
- Actions own multi-step transaction boundaries when atomicity spans repository operations. Do not hide application workflows inside generic repository transactions.
- DTOs are typed and normalized; Requests validate inbound HTTP; Resources map outbound responses.
- Controllers are transport adapters and invoke one Action.
- Gateway REST transport is centralized. Preserve TLS, host/IP pinning, bounded timeouts/responses, redirect rejection, correlation IDs and secret/QR redaction.
- Browser never receives project tokens, PATs or technical credentials. QR is transient and `no-store`.
- Preserve server-side admin authorization, CSRF and recent-password/explicit-confirmation requirements.
- Preserve idempotency and reconciliation. Never blindly retry uncertain mutations.
- Gateway owns Evolution, provider sessions, webhooks, conversations and Gemini. Dios Vivo must not call Evolution directly.

## Decisions and boundaries

1. This is the authoritative plan for future Dios Vivo Gateway-backed WhatsApp assistant changes.
2. Legacy WhatsApp Business remains separate and untouched.
3. Gateway is external; no Gateway source/schema/migration/docs/branch/deployment writes.
4. Confirm exact REST paths and DTOs from Gateway source before changing the client; do not guess from historical docs.
5. Reuse correct existing components. Age or appearance alone is not a deletion reason.
6. [INVENTORY.md](INVENTORY.md) is the authoritative file disposition register. Every runtime deletion requires fresh reverse-reference search, replacement evidence and regression proof.
7. Historical migrations are immutable. Schema retirement requires a separately approved forward migration.
8. No broad Dios Vivo refactor, finance refactor or unrelated cleanup.

## Phase index

- [x] [WHI00 — Baseline and inventory](phases/WHI00_BASELINE.md) — exact source baseline, Gateway contract and file dispositions reconciled.
- [ ] [WHI01 — Modernize new integration](phases/WHI01_MODERNIZE.md) — architecture and six lifecycle flows accepted.
- [ ] [WHI02 — Replace and remove obsolete code](phases/WHI02_CLEANUP.md) — only proven obsolete files removed/replaced; Business WhatsApp unchanged.
- [ ] [WHI03 — Regression and acceptance](phases/WHI03_ACCEPTANCE.md) — automated regressions and owner-authorized real acceptance evidenced.

## Prerequisites and approval gates

- Planning/inventory is read-only.
- Runtime edits require explicit authorization of the relevant task/phase.
- Gateway read-only inspection requires authorization when retained evidence is insufficient; no Gateway writes.
- DDL, destructive migrations, working DB access, live Gateway/Evolution/WhatsApp calls, production access, merge and deployment require separate authorization.
- Real WhatsApp/Evolution acceptance is owner-run after isolated automated verification.
- Unknown consumers mean BLOCKED, not deletion.

## Verification and rollback

- Use isolated MySQL and deterministic HTTP fakes; unexpected network requests must fail.
- Run focused Unit/Feature tests after each task, then affected Gateway and legacy WhatsApp regressions.
- Preserve route names and behavior outside the new integration.
- Before destructive data changes, record preflight, backup/restore, apply/rollback/reapply evidence and explicit approval.
- If a new-integration change breaks a protected business flow, stop and revert only the conflicting authorized change.

## Current status and resume

- Active phase: WHI01 — implementation pending authorization.
- Authorized execution scope: planning only; implementation awaits explicit approval.
- Resume from the first unchecked task and recorded evidence.

History: [HISTORY.md](HISTORY.md)

## New Gateway alignment
Use [current contract](CONTRACT.md). Independent QR renewal is excluded; do not refactor renewal-only artifacts. Remove them during WHI02 after route/UI cutover. Protected MCP/login are separate blocked compatibility concerns, not WhatsApp prerequisites. Preserve security and reconcile uncertain mutations without assuming legacy provider idempotency.

## Execution handoff
Start WHI01 with REST contract alignment before architectural changes; do not repeat WHI00 contract investigation. Targeted inventory is ready for implementation; WHI02 retains final reverse-reference safety check. No protected MCP/login integration or schema retirement in this scope.
