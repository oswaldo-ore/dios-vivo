# Laravel and PHP upgrade plan

Documentation branch: feature/docs-v1. Implementation branch to be selected before execution.
Provisional target: PHP 8.4 and Laravel 13, subject to D01 audit. Execute phases in order using the execute-plan skill. D08 requires separate approval. No production deployment or broad legacy migration.

- [ ] [D00 — Approve architecture and standards](D00_ARCHITECTURE.md)
- [ ] [D01 — Audit current application](D01_AUDIT.md)
- [ ] [D02 — Establish regression baseline](D02_REGRESSION_TESTS.md)
- [ ] [D03 — Upgrade PHP and Laravel](D03_FRAMEWORK_UPGRADE.md)
- [ ] [D04 — Install independent MCP infrastructure](D04_MCP_INFRASTRUCTURE.md)
- [ ] [D05 — Secure MCP](D05_MCP_SECURITY.md)
- [ ] [D06 — Implement approved financial tools](D06_MCP_TOOLS.md)
- [ ] [D07 — Verify independent MCP](D07_MCP_ACCEPTANCE.md)
- [ ] [D08 — Integrate Gateway after separate approval](D08_GATEWAY_INTEGRATION.md)

Current phase: D00. Documentation awaits review. No runtime checks performed.

## Resume
Read AGENTS.md, then this index and the current phase. Select the first authorized unchecked task with satisfied dependencies. Read its Required reading paths (repository-relative), then inspect relevant code. Use task evidence and blockers as the durable handoff; do not infer completion from conversation history. Update Current phase only when phase acceptance is verified.

## Execution history
See [HISTORY.md](HISTORY.md). Orchestrator persists each verified task or blocker before continuing. Existing tasks without delegation metadata require bounded assignments derived from their acceptance; do not expand scope. /next runs one task; /execute-plan runs explicitly authorized scope only.
