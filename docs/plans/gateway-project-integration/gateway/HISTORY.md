# Gateway implementation history

- 2026-12-13 — GW-01 verified. Forward migration enforces digest format, global hash uniqueness and one active credential per Project; revocation and persistence checks passed on disposable PostgreSQL. REST guard and provisioner use this work in GW-02 and GW-04.
- 2026-12-13 — GW-05.1/.2/.4 verified. YAML only joins declarative settings to an existing Project; name and state remain database-owned. The active environment-token binding keeps GW-05.3 open until GW-02.
- 2026-12-13 — GW-03.1–.6 verified locally. Gateway signs a verified external subject and distinct replay ID for Dios Vivo, preserving the existing credential boundaries. Finance-write dispatch key binding and the deployment handoff remain open.
- 2026-12-13 — GW-02 and GW-05.3 verified. The approved keyless contract uses the database-resolved project principal, project-scoped message reads/cache and separate global administration. The old environment token map/verifier were removed after consumer checks.
- 2026-12-13 — GW-04 verified. The compiled CLI provisioned against disposable PostgreSQL without an MCP server. The token was delivered once before activation, and the encrypted MCP connection remained an untested draft. Provisioning uses the existing destination policy without exporting `McpEndpoint`.
- 2026-12-13 — GW-03 verified. Real Redis preserved the marker, unmarked fingerprints stayed stable, and the workflow dispatched the exact confirmed arguments with the matching signed execution key. Rebuilt worker recovery integration passed.
- Implementation commits: `65289c9c6a9f3190aaf59b2f7d03f58a5f0c4caa` (GW-01/GW-02/GW-04/GW-05 project REST and provisioning) and `9f27691bee4c12a5b9e3428b08602db972f92fd8` (GW-03 MCP actor and write binding).
