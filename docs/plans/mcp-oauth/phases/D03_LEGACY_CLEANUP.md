# D03 — Remove obsolete dual credentials and stale MCP settings

## Tasks

- [ ] **DV-OAUTH-03 — Retire superseded MCP-specific artifacts**
  - Depends on: DV-OAUTH-02 accepted with isolated generic MCP client replacement proof; owner approves cleanup, disposable credential retirement rehearsal and any schema change. No consumer task or live cutover is required.
  - Complexity: medium; worker-medium; serial.
  - Required reading: [DV-O4](../DECISIONS.md#dv-o4--separation-and-cleanup), [data model](../DATA_MODEL.md), historical [delegated authentication](../../gateway-delegated-authentication/README.md), actual reference audit from D01.
  - Affected flows: old MCP dual headers and tokens, DI/HTTP middleware, command that issues technical tokens, MCP info tab and panel settings; ordinary Sanctum/API auth and WhatsApp are NOT retirement targets.
  - Candidate removal inventory (verify references before deletion):
    - GatewayTechnicalPrincipalResolverInterface, SanctumGatewayTechnicalPrincipalResolver, GatewayTechnicalTokenRepositoryInterface, SanctumGatewayTechnicalTokenRepository, IssueGatewayMcpTokenAction/DTO/Command, GatewayTechnicalPrincipalDTO.
    - GatewayDelegatedTokenStoreInterface, SanctumGatewayDelegatedTokenStore, GatewayDelegatedPrincipalDTO and RejectGatewayDelegatedToken after old PAT revocation is rehearsed on disposable fixtures. Real token revocation is separately authorized at production cutover. Remove bindings/Kernel references, obsolete tests and unused MCP-only GatewayIntegration constants/traits only when safe. Replace RequireGatewayMcpPrincipal only if all remaining validation/user-context responsibilities have a verified home; preserve StrictMcpJson and CorrelateMcpErrors.
    - GatewayProjectSettingsClientInterface; UpdateGatewayProjectSettingsAction/DTO/Controller/Request and routes/web.php PUT MCP settings route; GatewayRestAssistantClient.readMcp()/updateSettings() and settings-only request/parser methods. Remove MCP settings fetch/injection from ShowWhatsAppPanelAction and stale WhatsAppPanelMcpSettingsDTO/result/resource fields. Preserve account lifecycle client and its existing REST endpoints. Review exact UI/JS/route consumers.
    - Update mcp-tab.blade.php to document generic OAuth/Streamable HTTP and actual tools, with no technical-token instructions, client-specific configuration or network requests. Update docs/architecture/MCP.md to reflect the verified release-candidate contract, explicitly distinguishing it from the deployed contract until separately authorized production cutover; retain old plans as historical references. Remove/tests replace only proven obsolete behavior, retain regression coverage.
  - Out of scope: remove all Sanctum, drop shared token storage, finance refactor, new Gateway REST settings routes or new UI screens.
  - Acceptance: old dual-credential path rejected; no live references, stale route or MCP configuration network calls; only obsolete synthetic credential records revoked in disposable fixtures; existing authorized OAuth/ordinary web/API/WhatsApp flows and five tools unchanged. Preserve historical migrations. Production deployment and real credential revocation remain outside D03 acceptance and require separate owner approval after affected consumers are ready.
  - Tests: focused legacy-token rejection, settings/panel and route regression, existing WhatsApp lifecycle and OAuth/finance tests; assert no unintended external calls. Record deletion inventory and full reference scan.
  - Evidence: pending.
