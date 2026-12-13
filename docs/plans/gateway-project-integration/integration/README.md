# Cross-repository compatibility checklist

Parent: [Project integration master plan](../README.md)  
Shared decisions: [CONTRACTS-01–09](../CONTRACTS.md)

**Purpose:** Keep Gateway and Dios Vivo documentation and implementation contracts aligned. This is not an independent acceptance phase, new test subsystem or implementation wave. It does not own E2E tests. The repository owner performs cross-repository E2E after local implementation work is complete.

## INT-01 — REST contract parity

- [ ] Gateway's current endpoint inventory is reviewed by the owner.
- [ ] Every project-scoped operation is assigned to the single `GATEWAY_PROJECT_TOKEN` contract.
- [ ] Global project/provider-server administration remains on the global service-token path.
- [ ] Dios Vivo's centralized HTTP client sends the same Bearer token for all project REST calls.
- [ ] Exact target methods, paths, request DTOs and response resources are identical in both repositories.
- [ ] Project identity is derived only from the validated token; client-supplied project identifiers cannot override it.
- [ ] HTTP outcomes agree: invalid/revoked 401; inactive project 403; cross-project resource 404; project token on global route 403.

**Evidence:** Gateway audit route matrix, Gateway integration contract, Dios Vivo REST client contract. Exact target paths remain pending owner review where not yet frozen.

## INT-02 — MCP and HMAC contract parity

- [ ] Sanctum PAT owner is the existing non-human GatewayIntegration principal with exactly `mcp:discover` and `mcp:call`.
- [ ] Gateway stores PAT and MCP endpoint in existing McpConnection encrypted fields.
- [ ] Gateway issuer and Dios Vivo verifier agree on the existing v1 envelope and all claims, including `externalSubject` and unique UUID `jti`.
- [ ] Audience equals Gateway's canonical MCP endpoint; connection ID equals Gateway's McpConnection ID.
- [ ] Both sides use the same protected HMAC key through existing secret-reference/environment configuration.
- [ ] Dios Vivo verifies the assertion and atomically claims jti; Sanctum remains technical identity only.
- [ ] No new HMAC table, identity system, key-version subsystem or overlap/retirement protocol is introduced.

## INT-03 — Lifecycle and documentation parity

- [ ] Project registration/lifecycle is PostgreSQL/admin-owned; YAML cannot create or change Project status.
- [ ] CLI is initial provisioning only, stores only the token hash, displays once, and has no recovery/reprint/resume command.
- [ ] Secure MCP credential storage and HMAC deployment-secret protection remain intact; only project REST token recoverable storage is prohibited.
- [ ] Cross-repository documentation links, contract identifiers, error matrix and subplan dependencies agree.
- [ ] No repository claims that cross-repository E2E has been run unless the owner supplies that evidence.

## Ownership and verification

Each repository validates its own implementation with its authorized local unit/feature/integration checks. This checklist is a consistency review only. Do not create a new cross-repository test runner, duplicate acceptance framework or automated E2E phase. Real cross-repository E2E, live WhatsApp and live MCP traffic are performed later by the owner under separate authorization.

All three INT items remain unchecked until the corresponding implementation and documentation evidence exists.
