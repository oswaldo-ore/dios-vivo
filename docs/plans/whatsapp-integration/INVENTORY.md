# WhatsApp integration — file disposition inventory

**Authority:** this inventory belongs to [the new WhatsApp integration plan](README.md). It covers Dios Vivo only. Gateway source/schema is external and read-only.

## Disposition rules

- **KEEP** — retain as-is; required by the new integration or a protected workflow.
- **MODIFY** — may change only within this plan's scope.
- **REPLACE** — replace only after target implementation and parity proof.
- **REMOVE** — target for deletion only after no-consumer proof and regression.
- **BLOCKED** — do not change until ownership/consumers are resolved.
- **HISTORICAL** — retain as evidence, not an active execution plan.

Every runtime deletion requires reverse search across PHP references, DI, routes, views, Blade, JS, Composer, environment readers, jobs/events, tests, deployment and docs. Record exact evidence in the owning task.

## A. Protected legacy WhatsApp Business — KEEP

| Exact file / surface | Disposition | Evidence / rule |
|---|---|---|
| `app/Utils/WhatsappBussines.php` | **KEEP** | Used by `WhatsappController`, `BusinessController` and `MonthlyClosureController`; performs business notification/session/media work. |
| `app/Utils/WhatsappNodeJs.php` | **KEEP** | Direct dependency of `WhatsappBussines`; not an unused duplicate. |
| `app/Http/Controllers/WhatsappController.php` | **KEEP** | Owns existing `whatsapp/start-session` and `whatsapp/status-session` business routes. |
| `app/Http/Controllers/BusinessController.php` | **KEEP** | Calls `WhatsappBussines` for business/session behavior. |
| `app/Http/Controllers/MonthlyClosureController.php` | **KEEP** | Calls `WhatsappBussines` for monthly-closure delivery. |
| `routes/web.php` legacy `admin.business.whatsapp.*` routes | **KEEP** | Preserve names, controller bindings, middleware and behavior. Only scoped new Gateway routes may change. |
| Existing Blade views/assets rendered by protected routes/controllers | **KEEP** | Enumerate exact paths in WHI00; no blanket view deletion. |
| Business config, contacts, notification/PDF/media dependencies reached by protected files | **KEEP** | Preserve existing data and behavior; do not migrate to assistant integration. |

## B. New Gateway-backed WhatsApp integration — KEEP / MODIFY

| Exact file | Disposition | Intended work |
|---|---|---|
| `app/Modules/Gateway/Application/Contracts/GatewayAssistantClient.php` | **KEEP / MODIFY** | Outbound port; align only to verified Gateway contract. |
| `app/Modules/Gateway/Application/Contracts/GatewayLifecycleLock.php` | **KEEP** | Preserve lifecycle serialization and uncertain-operation safety. |
| `app/Modules/Gateway/Application/Contracts/GatewayQrEncoder.php` | **KEEP** | Preserve QR normalization/encoding boundary. |
| `app/Modules/Gateway/Application/Exceptions/GatewayAssistantException.php` | **KEEP / MODIFY** | Typed, redacted REST failures. |
| `app/Modules/Gateway/Application/Exceptions/GatewayLifecycleException.php` | **KEEP / MODIFY** | Typed lifecycle failures and reconciliation. |
| `app/Modules/Gateway/Application/WhatsApp/Actions/DisconnectWhatsAppAction.php` | **KEEP / MODIFY** | Focused disconnect use case. |
| `app/Modules/Gateway/Application/WhatsApp/Actions/GetWhatsAppStatusAction.php` | **KEEP / MODIFY** | Focused status-read use case. |
| `app/Modules/Gateway/Application/WhatsApp/Actions/ReconnectWhatsAppAction.php` | **KEEP / MODIFY** | Focused reconnect; no blind retry. |
| `app/Modules/Gateway/Application/WhatsApp/Actions/RenewWhatsAppQrAction.php` | **REMOVE** | Independent renewal is absent in new Gateway; remove after normal QR route/UI cutover and zero-reference check.
| `app/Modules/Gateway/Application/WhatsApp/Actions/ShowWhatsAppPanelAction.php` | **KEEP / MODIFY** | Panel read; remove unrelated settings orchestration if present. |
| `app/Modules/Gateway/Application/WhatsApp/Actions/ShowWhatsAppQrAction.php` | **KEEP / MODIFY** | Focused transient QR read. |
| `app/Modules/Gateway/Application/WhatsApp/Actions/StartWhatsAppConnectionAction.php` | **KEEP / MODIFY** | Start use case; preserve stable idempotency and reconciliation. |
| `app/Modules/Gateway/Application/WhatsApp/DTOs/DisconnectWhatsAppDTO.php` | **KEEP / MODIFY** | Typed disconnect input. |
| `app/Modules/Gateway/Application/WhatsApp/DTOs/GatewayAssistantConfiguration.php` | **KEEP / MODIFY** | Typed server-side config; no secrets to browser. |
| `app/Modules/Gateway/Application/WhatsApp/DTOs/ReconnectWhatsAppDTO.php` | **KEEP / MODIFY** | Typed reconnect input. |
| `app/Modules/Gateway/Application/WhatsApp/DTOs/ShowWhatsAppPanelDTO.php` | **KEEP / MODIFY** | Validated panel selection input. |
| `app/Modules/Gateway/Application/WhatsApp/DTOs/StartWhatsAppConnectionDTO.php` | **KEEP** | Typed start result; no input rules. |
| `app/Modules/Gateway/Application/WhatsApp/Services/ChangeWhatsAppConnection.php` | **KEEP / MODIFY** | Shared disconnect/reconnect service; adapt reconciliation. |
| `app/Modules/Gateway/Application/WhatsApp/Services/GatewayAssistantContext.php` | **KEEP / MODIFY** | Resolve server-side context through repository/port; no direct model query. |
| `app/Modules/Gateway/Application/WhatsApp/Services/RequestWhatsAppQr.php` | **MERGE** | Own the projection removed from `GatewayAssistantContext`, shared by ordinary QR and reconnect. |
| `app/Modules/Gateway/Domain/Enums/WhatsAppAccountStatus.php` | **KEEP** | One source for verified account states; public responses and durable markers retain their existing backed values. |
| `app/Modules/Gateway/Infrastructure/Adapters/FileGatewayLifecycleLock.php` | **KEEP** | Preserve durable cross-worker lock and private persistent storage. |
| `app/Modules/Gateway/Infrastructure/Adapters/GatewayQrImageEncoder.php` | **KEEP / MODIFY** | Preserve raw/base64/image QR support and bounded decoding. |
| `app/Modules/Gateway/Infrastructure/Clients/GatewayAssistantResponse.php` | **KEEP / MODIFY** | Central response validation and error mapping. |
| `app/Modules/Gateway/Infrastructure/Clients/GatewayEndpoint.php` | **KEEP** | Preserve host/IP pinning, TLS, redirect rejection, timeout and response limits. |
| `app/Modules/Gateway/Infrastructure/Clients/GatewayRestAssistantClient.php` | **KEEP / MODIFY** | Single REST transport; reconcile methods/paths/headers/bodies/responses against Gateway source. |
| `app/Modules/Gateway/Infrastructure/Models/GatewayIntegration.php` | **KEEP** | Preserve project binding and existing technical principal/storage roles. |
| `app/Modules/Gateway/Infrastructure/Repositories/GatewayIntegrationRepository.php` | **KEEP / MODIFY** | Own persistence; remove direct model access from adapters/actions if found. |
| `app/Modules/Gateway/Presentation/Http/Controllers/DisconnectWhatsAppController.php` | **KEEP / MODIFY** | Thin adapter to one Action. |
| `app/Modules/Gateway/Presentation/Http/Controllers/GetWhatsAppStatusController.php` | **KEEP / MODIFY** | Thin adapter to one Action. |
| `app/Modules/Gateway/Presentation/Http/Controllers/ReconnectWhatsAppController.php` | **KEEP / MODIFY** | Thin adapter to one Action. |
| `app/Modules/Gateway/Presentation/Http/Controllers/RenewWhatsAppQrController.php` | **REMOVE** | Independent renewal is absent in new Gateway; remove after normal QR route/UI cutover and zero-reference check.
| `app/Modules/Gateway/Presentation/Http/Controllers/ShowWhatsAppPanelController.php` | **KEEP / MODIFY** | Thin adapter to one Action. |
| `app/Modules/Gateway/Presentation/Http/Controllers/ShowWhatsAppQrController.php` | **KEEP / MODIFY** | Thin adapter to one Action. |
| `app/Modules/Gateway/Presentation/Http/Controllers/StartWhatsAppConnectionController.php` | **KEEP / MODIFY** | Thin adapter to one Action. |
| `app/Modules/Gateway/Presentation/Http/Middleware/ProtectGatewayWhatsAppResponse.php` | **KEEP** | Preserve no-store and sensitive response protection. |
| `app/Modules/Gateway/Presentation/Http/Middleware/RequireEnabledGatewayAdministrator.php` | **KEEP / MODIFY** | Preserve server-side admin and enabled-account checks. |
| `app/Modules/Gateway/Presentation/Http/Requests/DisconnectWhatsAppRequest.php` | **KEEP / MODIFY** | Validate disconnect boundary. |
| `app/Modules/Gateway/Presentation/Http/Requests/GatewayWhatsAppRequest.php` | **KEEP / MODIFY** | Shared input validation only if cohesive. |
| `app/Modules/Gateway/Presentation/Http/Requests/GetWhatsAppStatusRequest.php` | **KEEP / MODIFY** | Validate status request. |
| `app/Modules/Gateway/Presentation/Http/Requests/ReconnectWhatsAppRequest.php` | **KEEP / MODIFY** | Validate reconnect request. |
| `app/Modules/Gateway/Presentation/Http/Requests/RenewWhatsAppQrRequest.php` | **REMOVE** | Independent renewal is absent in new Gateway; remove after normal QR route/UI cutover and zero-reference check.
| `app/Modules/Gateway/Presentation/Http/Requests/ShowWhatsAppPanelRequest.php` | **KEEP / MODIFY** | Validate panel request. |
| `app/Modules/Gateway/Presentation/Http/Requests/ShowWhatsAppQrRequest.php` | **KEEP / MODIFY** | Validate QR request. |
| `app/Modules/Gateway/Presentation/Http/Requests/StartWhatsAppConnectionRequest.php` | **KEEP / MODIFY** | Reject account-provisioning input; the project identifies the account. |
| `app/Modules/Gateway/Presentation/Http/Resources/DisconnectWhatsAppResource.php` | **KEEP / MODIFY** | Stable response mapping. |
| `app/Modules/Gateway/Presentation/Http/Resources/GatewayWhatsAppErrorResponse.php` | **KEEP / MODIFY** | Safe error envelope; no credential/QR leakage. |
| `app/Modules/Gateway/Presentation/Http/Resources/GetWhatsAppStatusResource.php` | **KEEP / MODIFY** | Stable status mapping. |
| `app/Modules/Gateway/Presentation/Http/Resources/ReconnectWhatsAppResource.php` | **KEEP / MODIFY** | Stable lifecycle mapping. |
| `app/Modules/Gateway/Presentation/Http/Resources/RenewWhatsAppQrResource.php` | **REMOVE** | Independent renewal is absent in new Gateway; remove after normal QR route/UI cutover and zero-reference check.
| `app/Modules/Gateway/Presentation/Http/Resources/ShowWhatsAppPanelResource.php` | **KEEP / MODIFY** | Panel resource without secrets. |
| `app/Modules/Gateway/Presentation/Http/Resources/ShowWhatsAppQrResource.php` | **KEEP / MODIFY** | Transient QR resource. |
| `app/Modules/Gateway/Presentation/Http/Resources/StartWhatsAppConnectionResource.php` | **KEEP / MODIFY** | Stable start response. |
| `resources/views/admin/gateway/whatsapp/index.blade.php` | **KEEP / MODIFY** | New assistant panel only; clear loading/QR/connection/error states. |
| `public/js/gateway-whatsapp.js` | **KEEP / MODIFY** | Browser behavior only; no credentials or blind mutation retries. |
| `routes/web.php` Gateway WhatsApp routes | **KEEP / MODIFY** | Preserve names/middleware and isolate from legacy business routes. |
| `app/Providers/AppServiceProvider.php` Gateway bindings/panel composer exceptions | **KEEP / MODIFY** | Keep bindings and scoped exceptions only; no global behavior changes. |
| `config/gateway.php` Gateway/WhatsApp settings | **KEEP / MODIFY** | Keep only consumed server-side values; no legacy credential aliases. |
| `tests/Feature/Gateway/GatewayRestAssistantClientTest.php` | **KEEP / MODIFY** | REST contract, errors, pinning, redaction and QR behavior. |
| `tests/Feature/Gateway/WhatsAppLifecycleBackendTest.php` | **KEEP / MODIFY** | Locks, idempotency, uncertain outcomes and reconciliation. |
| `tests/Feature/Gateway/WhatsAppLifecycleHttpTest.php` | **KEEP / MODIFY** | Routes, authorization, CSRF, confirmation and headers. |
| `tests/Feature/Gateway/WhatsAppPanelTest.php` | **KEEP / MODIFY** | Panel rendering and admin authorization. |
| `tests/Feature/Gateway/WhatsAppProviderRequestTest.php` | **KEEP / MODIFY** | Provider/account input constraints. |
| `tests/Unit/Gateway/WhatsAppStateMappingTest.php` | **KEEP / MODIFY** | Provider state mapping. |
| `database/migrations/2026_12_12_000002_create_gateway_integrations_table.php` | **KEEP** | Historical schema source; never edit/delete applied migrations. Future schema changes require forward migration and approval. |

## C. Delegated authentication — coordinate, do not duplicate

| Exact file / surface | Disposition | Owner / rule |
|---|---|---|
| `app/Modules/Gateway/Application/Login/**` | **KEEP / COORDINATE** | PAT handoff belongs to [delegated authentication plan](../gateway-delegated-authentication/README.md); no duplicate checklist here. |
| `app/Modules/Gateway/Infrastructure/Adapters/{EncryptedGatewayLoginContextStore,GatewayLoginCallbackEncoder,SanctumGatewayDelegatedTokenStore,CacheGatewayLoginCompletionClaim}.php` | **KEEP / COORDINATE** | Preserve encrypted context and exact retry semantics under delegated-auth plan. |
| `app/Modules/Gateway/Infrastructure/Clients/GatewayEndpoint.php` | **KEEP / SHARED** | Shared transport security; no fork or weakening. |
| `app/Modules/Gateway/Infrastructure/Models/GatewayIntegration.php` and `GatewayIntegrationRepository.php` | **KEEP / SHARED** | Shared integration binding and persistence. |
| `routes/web.php`, `config/gateway.php`, `app/Providers/AppServiceProvider.php` | **MODIFY ONLY WITH COORDINATION** | Shared files; scoped changes and one authoritative task per concern. |

## D. Obsolete candidates and current decisions

| Exact file / surface | Current decision | Removal/replacement condition |
|---|---|---|
| `app/Utils/WhatsappNodeJs.php` | **NOT OBSOLETE — KEEP** | `WhatsappBussines.php` depends on it. Never remove under this plan. |
| `app/Utils/WhatsappBussines.php` | **NOT OBSOLETE — KEEP** | Active consumers: `WhatsappController`, `BusinessController`, `MonthlyClosureController`. |
| `app/Http/Controllers/WhatsappController.php` | **NOT OBSOLETE — KEEP** | Existing legacy business routes call it. |
| `app/Modules/Gateway/Application/WhatsApp/Services/ChangeWhatsAppConnection.php` | **KEEP / MODIFY** | Both lifecycle Actions consume it. |
| `app/Modules/Gateway/Application/WhatsApp/Services/RequestWhatsAppQr.php` | **KEEP / MODIFY** | ShowWhatsAppQrAction consumes it. |
| Any additional assistant-only file discovered by WHI00 | **CANDIDATE REMOVE** | Add exact path, references, replacement and test proof before WHI02 removes it. No wildcard deletion. |
| Old WhatsApp plan documents under `docs/plans/mcp-gateway/` | **HISTORICAL / DEPRECATED** | Keep accepted evidence; future execution uses this plan. Do not deprecate MCP/finance phases. |

## E. Previous WhatsApp planning documents — HISTORICAL / REPLACED

| Exact file | Disposition | Replacement / rule |
|---|---|---|
| `docs/plans/mcp-gateway/README.md` | **MODIFY / HISTORICAL FOR WHATSAPP** | WhatsApp scope and phase link point to this plan; MCP/finance plan remains available. |
| `docs/plans/mcp-gateway/EXECUTION.md` | **HISTORICAL FOR WHATSAPP** | WhatsApp execution instructions superseded by this plan; MCP/finance execution remains. |
| `docs/plans/mcp-gateway/WHATSAPP_PROVIDER_OWNERSHIP.md` | **DEPRECATED / REPLACED AS ACTIVE PLAN** | Retained as historical provider contract and accepted evidence; this plan owns future execution. |
| `docs/plans/mcp-gateway/phases/DV01_WHATSAPP_INTEGRATION.md` | **HISTORICAL / COMPLETED** | Retained for DV01 acceptance evidence; WHI phases own future changes. |
| `docs/plans/mcp-gateway/CONTRACT.md` | **WHATSAPP PORTION SUPERSEDED** | Retain unrelated MCP/finance contract; use verified Gateway source and this plan for new WhatsApp work. |
| `docs/plans/mcp-gateway/RUNBOOK.md` | **WHATSAPP PORTION HISTORICAL** | Retain unrelated MCP/finance operational evidence; use current plan for new assistant work. |
| `docs/plans/gateway-project-integration/README.md` | **HISTORICAL / CROSS-LINKED** | Earlier project provisioning record; new WhatsApp plan and delegated-auth plan own current scopes. |

These documents are not physically deleted. Their WhatsApp execution authority is replaced, while historical evidence and unrelated MCP/finance content are retained.

## F. Explicit exclusions

- No legacy WhatsApp Business removal or refactor.
- No deletion of `WhatsappNodeJs.php`, `WhatsappBussines.php`, `WhatsappController.php`, `BusinessController.php` or `MonthlyClosureController.php`.
- No blanket deletion of files merely because their name contains WhatsApp.
- No Gateway repository changes.
- No cleanup of unrelated Finance, Reports, Roles, closures or application modules.
- No historical migration deletion or schema drop without separate approval.

## Inventory completion

WHI00 verifies each path against the current branch, adds missing direct dependencies and records final disposition. Until WHI00 is accepted, this is a source-backed starting inventory, not blanket deletion authorization.

## WHI02 disposition
- Deleted the four listed renewal-only PHP artifacts and removed their route, port/client method, service stub, browser control and exclusive test.
- Ordinary QR retains the existing browser POST route and uses the Gateway GET route. Reconnect reuses its bounded image handling. No Gateway configuration or shared dependency was retired.
- Creation retains the persisted reservation in `GatewayIntegrationRepository`; the lifecycle lock continues to store only connection operations. The delegated authentication C01 WhatsApp row now links to the current contract.

## Baseline consumer verification
- RequestWhatsAppQr.php: KEEP/MODIFY; ShowWhatsAppQrAction calls execute(renew:false). Remove boolean and renewQr branch; retain lock and adapt pending logic.
- ChangeWhatsAppConnection.php: KEEP/MODIFY; DisconnectWhatsAppAction and ReconnectWhatsAppAction both call it. Replace old generation-based reconciliation with verified status/acknowledgement and conservative pending handling. Do not delete shared service blindly.
- GatewayAssistantClient.php and GatewayRestAssistantClient.php: remove renewQr; replace old /api/v1/channels/accounts paths, POST QR, provider/phone body, idempotency header and old response assumptions. Shared login/settings methods are not WhatsApp deletion targets; their endpoints are unsupported in new Gateway and require separate scope.
- routes/web.php: remove RenewWhatsAppQrController import and POST qr/renew route. Blade index: remove data-renew and Renovar QR button. public/js/gateway-whatsapp.js: remove renew branch and generation-dependent UI gating; preserve confirmation and ordinary QR.
- WhatsAppLifecycleBackendTest.php, WhatsAppLifecycleHttpTest.php, GatewayRestAssistantClientTest.php: remove renewal-only cases and update mixed cases; replace old generation fixtures with actual account/connection response and uncertainty regressions. Do not delete whole suites.
- Start DTO/request/action and GatewayAssistantContext, GatewayAssistantResponse, lifecycle lock contract/adapter, disconnect/reconnect DTOs/requests/resources: MODIFY old phone/idempotency/generation assumptions only as necessary; no schema deletion.
WHI02 verified runtime reverse references after removal. The references in this baseline section document the former implementation.
