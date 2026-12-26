# D02 — Standard OAuth-protected MCP server

## Tasks

- [ ] **DV-OAUTH-02 — Integrate Passport with the existing MCP endpoint**
  - Depends on: DV-OAUTH-01 and F07-01 shared contract accepted, dependency/migration scope approved.
  - Complexity: medium; worker-medium; serial.
  - Required reading: AGENTS.md, [decisions](../DECISIONS.md), [data model](../DATA_MODEL.md), MCP and testing architecture.
  - Affected flows: /admin/login, authorization consent/code/token exchange, resource metadata, /mcp/dios-vivo, five Tools and ordinary API guard.
  - Allowed scope / expected files: composer.json and lock, config/auth.php and only necessary MCP/Passport configuration, app/Models/User.php (or compatible provider model if D01 proves necessary), AppServiceProvider, routes/ai.php, minimal native consent view, narrow MCP middleware and test fixtures; official package migrations only plus any explicitly approved D01 storage. Generate keys securely outside repository. Reserve exact files before edits.
  - Ordered work: add verified Passport package, configure native guard/consent and issue pre-registered PKCE client; register OAuth metadata with Laravel MCP, replace dual-auth route gate on isolated branch, enforce verified resource/scope/active user and populate GatewayFinancialActor with request-local verified context; preserve strict JSON size/method validation and error correlation; keep all five tools and finance Actions unchanged. Do not accept old auth as a silent fallback. Retain old code until joined proof; no production cutover.
  - Acceptance: 401 includes usable metadata; existing login resumes consent; code exchanged with PKCE produces resource-bound token; read/write resolves the correct enabled user; expiry, refresh (when issued), revocation, wrong audience/scope and disabled/deleted user fail safely. Ordinary web/API use and project REST/WhatsApp management unchanged.
  - Tests: focused Pest HTTP protocol, auth/permission and finance catalog/tool regressions using reusable isolated MySQL and fake external services; no data access before authorization. D02 proof must enable Gateway F07-04 joined test without depending on D03.
  - Evidence: pending.
