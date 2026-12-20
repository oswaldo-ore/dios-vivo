# WhatsApp provider ownership

> **DEPRECATED FOR FUTURE EXECUTION.** Retained as historical evidence for WPO-01–WPO-03 and the former provider contract. The authoritative plan for future Dios Vivo WhatsApp assistant work is [docs/plans/whatsapp-integration/README.md](../whatsapp-integration/README.md). Do not treat this document as an active checklist or modify legacy WhatsApp Business under the new plan.

The owner authorized local implementation in both repositories on December 13, 2026. This joint change assigns separate Gateway and Dios Vivo tasks; it does not authorize either repository's agent to write the other's files. The owner approved the exact Dios Vivo migration hash below for disposable MySQL only. No working database changes, live traffic, commit, push, merge, or deployment are authorized.

## Tasks

- [x] **WPO-01 — Gateway project channel-account contract.** Build, 137 unit/contract tests and 8 mocked-provider HTTP E2E tests passed. After correcting the compiled request import, a forced rebuild, direct Node loads of the controller and API module, and all 6 affected account HTTP E2E tests passed.
- [x] **WPO-02 — Dios Vivo provider consumer.** The panel displays the selected provider, follows the Gateway-reported connection method, and consumes the account API. The original development migration defines the provider field and omits the Evolution server column.
- [x] **WPO-03 — Local contract parity and acceptance.** All six compiled Gateway operations matched the Dios Vivo client. The approved migration and targeted regressions passed in disposable MySQL. Live and release checks remain separate.

## Current WhatsApp account flow

The [approved REST cutover](../gateway-project-integration/integration/README.md#approved-exact-rest-cutover) defines the account routes under `/api/v1/channels/accounts`. Dios Vivo sends `GATEWAY_PROJECT_TOKEN` through its centralized REST client for every operation. Gateway derives the project from the token and returns `404` for an account outside that project.

| Operation | Request | Success body |
| --- | --- | --- |
| `POST` | Required UUID `Idempotency-Key`; `{provider: "evolution", phoneE164: string}` | `{projectId, channelAccountId, provider, status, connectionMethod, connectionGeneration}` |
| `POST /{accountId}/qr` | Empty | `{projectId, channelAccountId, status, qr, expiresAt}` |
| `POST /{accountId}/qr/renew` | Empty | Same as QR |
| `GET /{accountId}/status` | Empty | `{projectId, channelAccountId, provider, status, connectionMethod, connectionGeneration}` |
| `POST /{accountId}/disconnect` | Empty | `{projectId, channelAccountId, status, connectionGeneration}` |
| `POST /{accountId}/reconnect` | Empty | Same as disconnect |

`projectId`, `channelAccountId`, and `provider` are strings. `connectionGeneration` is a nonnegative integer. `status` uses `CONNECTED`, `CONNECTING`, `DISCONNECTED`, or `UNKNOWN`. Creation returns `UNKNOWN` because provisioning confirms the account binding; status reads the provider's current state. QR is a transient string and `expiresAt` is a timestamp or null; QR responses are `no-store`. The first connection method is `qr`, whose next step is the account QR endpoint. Status also returns the method so the UI can restore the correct controls on reload. Additional methods can add method-specific next-step data without exposing provider infrastructure; Meta is out of scope. Responses omit server and instance identifiers.

Gateway resolves a sole enabled Evolution server for a new account and rejects missing or ambiguous choices instead of selecting an arbitrary server. An in-flight start retains its server association on retries. Gateway returns the same account for the same creation key and rejects mismatched replay input.

## Historical development schema and verification

The initial provider-ownership change was verified against a fresh, isolated development database. The current schema includes the [forward cleanup migration](../gateway-project-integration/dios-vivo/README.md#dv-04--remove-obsolete-rest-integration-fields). The project ID remains necessary for Laravel's MCP actor binding and response scope validation.

## Affected consumers

- Gateway's provider-server administration is global and remains separate from project account operations. The account's internal server binding is also used by webhook routing, inbound conversation processing, delivery, and lifecycle actions. Keep those internal associations intact.
- Dios Vivo's server ID dependency is in the Gateway REST request/response, WhatsApp registration context and repository, singleton schema and seeder. The account ID is used by QR, status, lifecycle and retry reconciliation. The project ID is also read by `BindGatewayFinancialActor` for MCP; it is outside this change.
- MCP and storage tests that create synthetic integrations use the final provider field. Historical audits record the previous API as evidence, not as an active contract.

| Previous reference | Disposition |
| --- | --- |
| `evolution_server_id`, `GATEWAY_EVOLUTION_SERVER_ID` | Removed from Dios Vivo's development schema, runtime, seeder, local environment, examples and active docs. Storage tests assert the old column is absent. |
| `serverId` as project API input; `serverId`, `instanceName`, `providerInstanceId` in project connection responses | Removed from the account API. Provider-server administration and internal instance routing still use their own identifiers. |
| `/channels/evolution/instances` | Removed from the project API. The Gateway HTTP test checks the old endpoints return `404`; the Dios Vivo discovery audit records the historical routes. |
| `channelAccountId` | Retained as the shared account identifier for QR, status, disconnect and reconnect. Dios Vivo also retains the project identifier for project binding and MCP actor verification. |

## Historical provider-ownership verification evidence

- **Gateway:** `npm run build`, `npm run build -- --force`, `npm test -- --runInBand` (137 tests, 30 suites), `npm run test:e2e` (8 tests, 2 suites), and lint passed. The optional PostgreSQL/Redis/Evolution integration fixture was updated and compiled under Jest; its tests were deliberately skipped. Two concurrent requests can reach the same deterministic upstream instance name; the mock verifies reconciliation into one instance and one account, not exactly one upstream POST.
- **Cross-project wire probe:** Node v22 read the compiled Nest route/verb/header metadata and serialized the actual Gateway response resources. A guarded Laravel bootstrap sent all six requests through the real Dios Vivo REST client with `Http::fake()` and `preventStrayRequests()`. Create, QR, renewal, status, disconnect and reconnect matched the compiled contract, including project Bearer, creation request and idempotency key, no bodies on account operations, and QR cache headers. No server was started.
- **Dios Vivo:** `php vendor/bin/pest tests/Feature/Gateway/GatewayRestAssistantClientTest.php tests/Feature/Gateway/WhatsAppProviderRequestTest.php tests/Unit/Gateway --do-not-cache-result --colors=never --compact` passed (180 tests, 967 assertions). `node --check public/js/gateway-whatsapp.js`, the mocked browser Start/reload/QR probe, and `git diff --check` passed.
- **Local transport follow-up:** HTTP is allowed only to the literal `127.0.0.1` origin under `APP_ENV=local`. The focused REST client suite passed (91 tests, 687 assertions), including rejection of HTTP outside local and non-loopback HTTP in local. The actual local Laravel configuration resolved the loopback target without sending a request.
- **QR transport follow-up:** the native cURL header filter now retains `Cache-Control` so the QR response can enforce `no-store`. A synthetic loopback fixture reproduced the prior rejection. After the fix, `GatewayRestAssistantClientTest.php` and `GatewayQrImageEncoderTest.php` passed (117 tests, 816 assertions). No live QR was requested.
- **Panel tabs:** Integration, Connection, and QR are separate tabs. Guarded Laravel rendering verified the default tab and control placement in three integration states. A mocked browser-script probe verified that only the selected account can request and display the QR; no live QR was requested.
- **Disposable MySQL 8.0.46:** the approved `database/migrations/2026_12_12_000002_create_gateway_integrations_table.php` (SHA-256 `c2d5fc80ce87595c06bc654a3f768f493b4273902087f5314d1df2fbf8e17223`) passed apply/rollback/reapply in `GatewayIntegrationStorageTest.php` (1 test, 35 assertions). With `php vendor/bin/pest --bootstrap /lane/use-prepared.php … --do-not-cache-result --colors=never`, the panel and HTTP/backend lifecycle suites passed (65 tests, 491 assertions), and affected MCP regressions passed (63 tests, 1,013 assertions). The separate MCP replay-table DDL test was skipped because its schema change was outside this approval. The working database was untouched.

## Changed files

### Gateway

- Wiring: `apps/api/src/app.module.ts`, `src/index.ts`, `src/shared/infrastructure/providers/registry.ts`.
- Under `src/modules/messaging/application/`: `actions/{connect-instance,disconnect-instance,reconnect-instance,renew-connection-qr,request-connection-qr,synchronize-instance-status}.action.ts`, `dtos/{channel-account-lifecycle,connect-instance,connected-instance,connection-qr,synchronize-instance-status}.dto.ts`, `enums/{channel-account-provider,channel-connection-method}.enum.ts`, and `ports/instance-provider.port.ts`. Removed `dtos/instance-lifecycle.dto.ts`.
- Under `src/modules/messaging/infrastructure/http/`: `index.ts`, `controllers/channel-account.controller.ts`, `requests/{connect-channel-account.request,empty-channel-account-body.pipe}.ts`, and `resources/{channel-account-lifecycle,channel-account-qr,channel-account-status,connected-channel-account}.resource.ts`. Removed the `connect-instance` controller/request and the `connected-instance`, `connection-qr`, `instance-lifecycle`, and `instance-status` resources.
- Verification and docs: `test/e2e/channel-account.e2e-spec.ts`, `test/integration/mcp-administration.int-spec.ts`, `docs/IMPLEMENTATION_PLAN.md`, `docs/architecture/CONFIGURATION.md`, `docs/flows/PROJECT_SETUP_AND_WHATSAPP.md`, and `docs/integrations/MCP_INTEGRATION.md`.

### Dios Vivo

- Provisioning and schema: `.env.example`, `config/gateway.php`, `database/seeders/GatewayIntegrationSeeder.php`, and `database/migrations/2026_12_12_000002_create_gateway_integrations_table.php`. Removed the empty retired setting from the local `.env`; it is not tracked.
- Runtime under `app/Modules/Gateway/`: `Application/Contracts/GatewayAssistantClient.php`, `Application/WhatsApp/Actions/StartWhatsAppConnectionAction.php`, `Application/WhatsApp/DTOs/{GatewayAssistantConfiguration,StartWhatsAppConnectionDTO}.php`, `Application/WhatsApp/Services/GatewayAssistantContext.php`, `Domain/Contracts/GatewayIntegrationRepositoryInterface.php`, `Domain/Entities/GatewayAssistantRegistration.php`, `Domain/Enums/WhatsAppProvider.php`, `Infrastructure/Clients/{GatewayAssistantResponse,GatewayRestAssistantClient}.php`, `Infrastructure/Models/GatewayIntegration.php`, `Infrastructure/Repositories/GatewayIntegrationRepository.php`, `Presentation/Http/Requests/{GatewayWhatsApp,StartWhatsAppConnection,DisconnectWhatsApp,ReconnectWhatsApp}Request.php`, and `Presentation/Http/Resources/{GetWhatsAppStatus,StartWhatsAppConnection}Resource.php`.
- UI: `resources/views/admin/gateway/whatsapp/index.blade.php` and `public/js/gateway-whatsapp.js`.
- Verification: `tests/Feature/Gateway/{GatewayIntegrationStorage,GatewayRestAssistantClient,WhatsAppLifecycleBackend,WhatsAppLifecycleHttp,WhatsAppPanel,WhatsAppProviderRequest}Test.php` and `tests/Unit/Gateway/WhatsAppStateMappingTest.php`. Under `tests/Feature/Mcp/`, synthetic fixtures changed in `{FinanceMcpCatalog,FinanceWriteConcurrency,GatewayActorHttp,GatewayActorReplayConcurrency,GatewayActorReplayStorage,GatewayMcpPrincipal,GatewayProtocolFixture,McpServer}Test.php`.
- Documentation: `docs/plans/mcp-gateway/{README,EXECUTION,CONTRACT,RUNBOOK,WHATSAPP_PROVIDER_OWNERSHIP}.md`, `phases/DV01_WHATSAPP_INTEGRATION.md`, and `references/CONTRACT_SCHEMA_AND_VERIFICATION.md`.
