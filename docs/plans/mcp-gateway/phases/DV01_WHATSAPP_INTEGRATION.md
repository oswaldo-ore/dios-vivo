# DV01 — WhatsApp administration and technical integration

Parent: [Roadmap](../README.md). Status: pending DV00-04 approval. Complexity: high; execute sequentially.
Scope: Dios Vivo Laravel only. Gateway is a separate NestJS project and is not modified here.

## Objective
Deliver a usable administrator panel to connect one WhatsApp assistant through Gateway/Evolution, then configure the technical MCP connection. This section handles administrative/service credentials only. It does not authenticate WhatsApp end users.

## Approval gates
- DV00-04 and explicit approval of CONTRACT v1.0, the exact WhatsApp integration schema and the roadmap.
- Read Gateway locally only after the mandatory read-only authorization in [EXECUTION.md](../EXECUTION.md). No Gateway writes.
- Approve exact migration and rollback before DDL.
- Prove server-side manager authorization; Blade visibility alone is not authorization. If no trusted manager rule exists, block the panel.
- Use fake Gateway HTTP and isolated databases. No live WhatsApp/Evolution traffic in agent tests.

## Tasks
- [ ] **DV01-01 — Integration record and manager authorization.** Depends DV00-04 and exact migration approval. Create only the approved singleton integration record, protect stored secrets, and enforce a server-side manager gate. Test migration up/down in isolated MySQL, encryption, guest/ordinary-user denial and CSRF.
- [ ] **DV01-03 — Dios Vivo → Gateway admin client.** Depends DV01-01. Implement the injected outbound REST client, canonical configured URL and encrypted admin credential. Enforce HTTPS, host/DNS/IP policy, no redirects, TLS, timeouts, response limits, correlation and safe errors. Test with HTTP fakes, SSRF/redirect rejection, credential redaction and rotation.
- [ ] **DV01-04 — Admin audit and limits.** Depends DV01-03. Record safe actor/action/time/connection/correlation/outcome metadata and apply admin rate limits. Never log secrets, QR, proofs, assertions or financial payloads. Test limits and redaction.
- [ ] **DV02-01 — WhatsApp configuration panel.** Depends DV01-01/03/04. Build a dedicated module slice with thin controller, one FormRequest per input, one Resource per output, one Action per use case, application/client contracts and infrastructure adapters. Controller endpoint invokes one Action; Actions use injected repository/client contracts, never Models/DB; repositories own Eloquent; client owns HTTP. Do not create a monolithic GatewayService or place the integration in one giant file. Test server-side manager authorization, validation and CSRF.
- [ ] **DV02-02 — WhatsApp connection lifecycle.** Depends DV02-01. First functional delivery: start one configured assistant connection through Gateway REST, display a transient non-cacheable QR, and poll connection status. Then complete QR renewal, disconnect and reconnect as later slices of this same task. Unit-test state/error mapping; Feature-test HTTP fakes, timeout, duplicate submission, QR no-cache and uncertain outcomes. No MCP, end-user authentication or finance work in the first slice.
- [ ] **DV01-02 — Gateway → Dios Vivo technical MCP identity.** Depends DV01-01/03 and selected Gateway project/assistant. Add the approved non-human scoped Sanctum principal/token and abilities; keep it distinct from a WhatsApp user. Permit technical discovery but fail closed on finance calls until the final actor-auth section. Test missing, revoked, expired, human, wrong-project, wrong-connection and wrong-ability credentials.
- [ ] **DV02-03 — MCP connection configuration and health.** Depends DV01-02/03. Configure the canonical MCP endpoint, provision/test/discover/activate/deactivate the Gateway connection, and expose only safe status/expiry/revision metadata. Never expose raw credentials to browser/logs. Reconcile uncertain provisioning before retry. Test status, rotation, revocation and negative security.

## Architecture boundary
Proposed Dios Vivo module root: `app/Modules/Gateway`, created incrementally only as needed:
- `Application/{Actions,DTOs,Contracts}`: one Action/DTO per use case.
- `Domain/{Contracts,ValueObjects,Exceptions}`: only stable domain concepts actually needed.
- `Infrastructure/{Clients,Models,Repositories,Mappers,Providers,Security}`: Gateway HTTP and local integration persistence.
- `Presentation/Http/{Controllers,Requests,Resources,Middleware}`: thin web adapter.
The native MCP server remains under `app/Mcp`; finance use cases remain in Finance. Do not store Evolution sessions or WhatsApp user links in Dios Vivo.

## Exit criteria
Administrator can start/reconcile the assistant, see a real Gateway-returned QR and poll status through the Laravel panel; MCP technical connection can be configured and health-checked without exposing credentials. Unit and isolated Pest Feature tests pass. No end-user identity is authenticated and no financial tool is enabled for real users.

## Rollback
Disable the integration, revoke both service credentials, remove panel access and stop Gateway calls. Schema rollback only in an approved isolated environment.
