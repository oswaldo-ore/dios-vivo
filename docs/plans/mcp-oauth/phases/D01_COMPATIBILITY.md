# D01 — Compatibility and contract

## Objective

Freeze the exact standard OAuth/MCP boundary collaboratively with AI Gateway F07-01. Static source evidence is recorded in [DECISIONS](../DECISIONS.md); it is not a passing test.

## Tasks

- [ ] **DV-OAUTH-01 — Verify Laravel MCP + Passport compatibility**
  - Depends on: owner authorization, independent of F07-01 completion; joint contract signoff gates both implementations.
  - Complexity: medium; worker-medium; serial (shared dependency/guard decisions).
  - Required reading: AGENTS.md, [MCP architecture](../../../architecture/MCP.md), [decisions](../DECISIONS.md), [Gateway F07](https://github.com/oswaldo-ore/ai-gateway/blob/main/docs/plans/mvp/stage-02-extensions/F07_DELEGATED_AUTH.md).
  - Affected flows: current login and intended redirect, OAuth consent, MCP discovery/initialize/call, existing user guards, refresh and token revocation.
  - Allowed scope: read source/locked dependencies and existing auth routes/tests; separately authorized disposable Composer/Passport + MCP protocol spike, no production dependencies, migrations or live calls. Trace all Sanctum references and exclusive old project settings/token artifacts.
  - Ordered work: verify actual composer lock/platform support; choose native API guard and coexistence/migration strategy for Sanctum; verify registration (pre-registered PKCE client) and exact callback; protected-resource metadata, issuer metadata, code+PKCE, scope, resource binding and expiry/refresh; validate wrong resource/user/unauthorized token at MCP and unrelated APIs; ensure OAuth consent returns through existing login. Check resource-binding limitation from DV-O2 explicitly.
  - Acceptance: source-version matrix, reproducible isolated protocol evidence, exact server/client endpoints and registration, validated resource+issuer+scope binding, token lifecycle and guard contract, planned migrations/keys, old artifact inventory and precise write reservations. Cross-reference Gateway F07-01 conclusions; request owner approval on blockers/extensions, channel binding is Gateway-owned.
  - Required tests: isolated native code grant and exchange, wrong verifier/redirect/resource/scope, issuer metadata and 401 challenge, expiry/refresh/revoke, disabled/deleted user, login intended redirect and no unauthorized dispatch.
  - Evidence: pending; report actual versions/commands/results in HISTORY.
