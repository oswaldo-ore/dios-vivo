# Dios Vivo — MCP finance integration (WhatsApp plan deprecated)

> **DEPRECATED — WHATSAPP SCOPE ONLY.** This folder remains the historical/active record for its MCP finance delivery. Its former WhatsApp administration checklist is no longer authoritative for future WhatsApp work. Use [the new WhatsApp integration plan](../whatsapp-integration/README.md). Do not deprecate or reopen the MCP/finance work recorded here.

Status: **DV01–DV05 accepted locally.** DV09 awaits an isolated MySQL rehearsal for the revised price scale. Live Gateway parity, owner-run E2E and release authorization remain open. Task acceptance is recorded in the phase checklists.
Owner: Dios Vivo (Laravel). Gateway (NestJS) is an external dependency; this repository does not implement or modify Gateway.

## Objective

Historical delivery included WhatsApp assistant administration recorded in DV01. Future WhatsApp assistant changes are owned by [the new plan](../whatsapp-integration/README.md). This folder remains the record for the MCP finance delivery: identity adapter, finance Tools, MCP compatibility and operational acceptance.

## Confirmed scope and exclusions

- Historical WhatsApp administration was delivered under DV01. Do not use this historical scope for new implementation; follow [the new WhatsApp integration plan](../whatsapp-integration/README.md).
- Gateway owns Evolution, provider sessions, webhooks, WhatsApp conversation, Gemini, channel linking and login challenges, and the fixed 24-hour WhatsApp session. Follow the delegated authentication plan for the current login and credential handoff. Do not implement or modify Gateway responsibilities in this repository.
- Historical DV01–DV05 delivery included the Laravel admin panel, Gateway REST client, MCP endpoint, technical service authentication and the former signed actor assertion. The current login/PAT handoff and MCP credential contract are owned by the [delegated authentication plan](../gateway-delegated-authentication/README.md). Dios Vivo continues to own finance Tools, financial rules and ledger persistence.
- Historical identity implementation used a Laravel-side signed-assertion verifier and externalSubject lookup. That mechanism is superseded; do not extend it. Follow the delegated PAT plan for current request identity and keep finance authorization/business rules in the existing Finance Actions.
- The local catalog has five Tools: `list_categories`, `create_category`, `get_balance`, `list_movements`, and `register_movements`. Every batch row is attributed to the verified user. Category creation does not register a movement.
- books.user_id remains non-nullable. Do not change it to nullable, use a fake/default user, or attribute operations to the technical Gateway principal.
- No Gemini runtime, WhatsApp conversation orchestration, QR provider logic, user challenge/code/session implementation, Gateway code, Gateway plan execution, or direct Gateway database access in Dios Vivo.
- The signed-identity statement above is historical and superseded by the delegated PAT contract. Never trust unsigned user IDs, Gemini arguments or the Sanctum technical token owner as a financial actor.
- No broad legacy refactor. Migrate only directly affected files and preserve existing HTTP behavior.

## Current extension: bulk movement registration

[DV09](phases/DV09_BULK_MOVEMENTS.md) replaces the two MCP movement writes with `register_movements`. It reuses the web batch Action and the existing ledger, details and receipt tables. The four unrelated tools and delegated authentication remain in scope only for regression verification.

The [reusable movement Actions follow-up](phases/DV09_BULK_MOVEMENTS.md#reusable-movement-actions) covers the typed Finance write contracts and web/MCP adapters without a schema change.

The [integration architecture review](phases/GLOBAL_ARCHITECTURE_REVIEW.md) coordinates the next audit and corrections across Finance, MCP, Gateway, WhatsApp and affected administrative consumers.

## Retained delivery history

| Original order | Historical phase | Delivered scope | Original task IDs retained |
| --- | --- | --- | --- |
| 0 | [Discovery and contract closure](phases/DV00_DISCOVERY.md) | Reuse completed audits; align contract and scope. No new audit. | DV00-01–04 |
| 1 | [Historical WhatsApp administration](phases/DV01_WHATSAPP_INTEGRATION.md) | Accepted historical delivery only; new work is in [the new WhatsApp plan](../whatsapp-integration/README.md). | DV01-01–04, DV02-01–02 |
| 2 | [Historical Gateway identity adapter](phases/DV02_GATEWAY_IDENTITY.md) | Records the original technical principal, signed actor verification, subject resolution and replay protection. Current MCP identity is owned by delegated authentication. | DV01-02, DV04-01–05 |
| 3 | [Historical five-tool delivery](phases/DV03_FINANCIAL_WRITES.md) | Records the original three reads and two ledger writes, before the separate category-creation Tool. | DV05-01–04, DV06-01–05 |
| 4 | [MCP client compatibility](phases/DV04_MCP_COMPATIBILITY.md) | Dios Vivo endpoint/protocol/tool compatibility fixtures for the external Gateway/Gemini client. No Gemini implementation or Gateway changes. | DV02-05, relevant DV07-01/04 |
| 5 | [Acceptance and operations](phases/DV05_ACCEPTANCE_OPERATIONS.md) | Laravel regression, security, external contract parity evidence, user-run E2E and release readiness. | DV07-02–06, DV08-01–04 |

Applicable original DV task IDs and phase checklists are retained for traceability, not as a current execution order. Original DV03 link/code/session implementation tasks were excluded from Dios Vivo because Gateway owned them. Use the owning plans for current work. Do not recreate removed legacy plans or duplicate checklists.

## Current authority and historical references

- [WhatsApp provider ownership](WHATSAPP_PROVIDER_OWNERSHIP.md): deprecated historical evidence and account-based contract; not an active execution plan.

- [Delegated C05](../gateway-delegated-authentication/CONTRACTS.md#c05--mcp-technical-and-delegated-credentials) and [C06](../gateway-delegated-authentication/CONTRACTS.md#c06--mcp-methods-errors-and-recovery) govern current MCP authentication, protocol and recovery. Every MCP RPC needs the project-bound technical Sanctum PAT in `X-Gateway-MCP-Token` and the complete delegated user Sanctum PAT in `Authorization: Bearer`. Only the directly validated delegated user is the financial actor.
- The retained [CONTRACT](CONTRACT.md), [RUNBOOK](RUNBOOK.md) and [schema and verification notes](references/CONTRACT_SCHEMA_AND_VERIFICATION.md) are historical for MCP HMAC actor assertions and their replay checks. C05/C06 supersede their assertion configuration, retry/JTI instructions, obsolete `mcp.actor_assertion_failed` telemetry, and replay schema/test requirements. Do not recreate the verifier or replay store; the historical migration remains unchanged. Business write idempotency is still required.
- [EXECUTION.md](EXECUTION.md): execution authorization, read-only Gateway preflight, test and safety rules.
- [GATEWAY_PLAN.md](GATEWAY_PLAN.md) and [GATEWAY_AUTHENTICATION.md](references/GATEWAY_AUTHENTICATION.md): superseded Gateway handoff and authentication evidence; neither is an execution source.
- [HISTORY.md](HISTORY.md) and [audits/](audits/): retained evidence. Do not repeat completed audits unless new evidence invalidates them.

## Cross-repository project provisioning

The [Gateway project integration plan](../gateway-project-integration/README.md) records the earlier project token, keyless REST and authentication work. The [delegated Sanctum PAT master plan](../gateway-delegated-authentication/README.md) defines the next refactoring and supersedes the former human callback and actor authentication contracts. DV01–DV05 checklists remain historical acceptance for the earlier delivery.

The updated [Gateway integration audit](audits/DV00_GATEWAY_CONTRACT.md) is the current-main evidence baseline. The older Gateway-specific statements in the v1.0 contract and historical reference docs must be treated as superseded for the project REST authentication/provisioning topics covered by the new master plan until their final implementation contract is approved.

## Architecture constraints

- Laravel 13 / PHP 8.3; preserve accepted upgrade and MCP infrastructure.
- One native MCP server and one canonical endpoint: /mcp/dios-vivo.
- Tool → validated DTO → Action → repository contract → infrastructure. Tools contain no Eloquent, direct DB, or finance rules. Actions depend on contracts, repositories own Eloquent, and clients own HTTP.
- Controllers invoke one Action. One file per Action, DTO, Request, Resource and Job responsibility. Split complex Actions into focused private methods/use-case collaborators; no giant integration service.
- Keep the Gateway technical principal separate from the per-request financial user. Never mutate global Laravel Auth or cache actor identity in a singleton.
- Existing ledger and books.user_id remain authoritative. No per-user ledger, new role system, duplicate finance ACL or manual per-tool approval catalog.
- Unit and Feature tests are performed during implementation using isolated DBs, synthetic identities and mocked external services. The owner performs real E2E tests.
- No merge, deployment, production data access or live WhatsApp test is implied.

## Current authorization

The owner authorized continuous local execution of DV01–DV05 in delivery order and confirmed isolated verification of the revised DV01-01 migration. Subsequent migrations still require their task-specific preflight and explicit approval before DDL. Live Gateway calls, changes to Gateway, live E2E, production access, remote commit/push, merge and deployment require separate authorization.

The owner authorized continuous local implementation and automated verification of DV09 on the existing PR branch. This includes preparing forward migrations; applying them still requires explicit DDL approval. Prior phase checklists are retained.

The owner authorized local implementation and verification of the [shared financial input contract](phases/GLOBAL_ARCHITECTURE_REVIEW.md#shared-financial-input), including the common amount ceiling after precision verification. No new migration or remote publication is part of this correction.
