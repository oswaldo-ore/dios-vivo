# Dios Vivo — Laravel Upgrade and MCP MVP Plan

Implementation branch: feature/update-laravel-version. One master plan with two execution workstreams: D00–D03 upgrade Laravel/PHP; D04–D07 implement and independently verify the MCP MVP. D08 Gateway integration is a separate, gated future phase. D00–D03 prohibit refactoring and DDD migration; D04–D07 permit only approved tool-specific extraction. Execution authorization remains required; D08 separately gated.
Target: latest stable Laravel release at D01 execution, with a supported compatible PHP version. Verify official release and upgrade guides; Laravel 13 is the current planning milestone, not a verified ceiling. Do not silently lower the target. Execute phases in order using the execute-plan skill. D08 requires separate approval. No production deployment or broad legacy migration.

- [x] [D00 — Approve architecture and standards](D00_ARCHITECTURE.md)
- [x] [D01 — Audit current application](D01_AUDIT.md)
- [x] [D02 — Establish regression baseline](D02_REGRESSION_TESTS.md)
- [x] [D03 — Upgrade PHP and Laravel](D03_FRAMEWORK_UPGRADE.md)
- [x] [D04 — Install independent MCP infrastructure](D04_MCP_INFRASTRUCTURE.md)
- [ ] [D05 — Secure MCP](D05_MCP_SECURITY.md)
- [ ] [D06 — Implement approved financial tools](D06_MCP_TOOLS.md)
- [ ] [D07 — Verify independent MCP](D07_MCP_ACCEPTANCE.md)
- [ ] [D08 — Integrate Gateway after separate approval](D08_GATEWAY_INTEGRATION.md)

Authorized execution scope and mode: D00–D07, continuous execution. D08 and remote operations require separate approval.

Current phase: D05. D00–D04 are accepted; the verified Laravel stages and their independent local commits are recorded in D03. D05–D07 are sequential and must be executed in order. The MCP MVP catalogue is fixed at exactly five Tools: `list_categories`, `get_balance`, `list_movements`, `register_income` and `register_expense`.

## Handoff
For D04-D07, [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md) is the MCP MVP technical specification; the authoritative executable checklists remain D04-D07. D04 is accepted; D05-D07 must follow the dependency tables in their files. D05-03 requires approval for one new idempotency table before implementation. This is one master plan with two sequential workstreams, not two independent plan roots.
Use [RUNTIME_SETUP.md](RUNTIME_SETUP.md) for the reusable PHP environment. Read [EXECUTION_HANDOFF.md](EXECUTION_HANDOFF.md) for scope and [TESTING_SETUP.md](TESTING_SETUP.md) for D02 setup. Reuse [static audit](audits/laravel-upgrade.md) and [regression matrix](REGRESSION_MATRIX.md).

## Resume
Use /resume after interruption. Read AGENTS.md if not loaded, then this index and only the active phase or subplan. Select the first authorized unchecked task with satisfied dependencies. Read its Required reading paths (repository-relative), then inspect relevant code. Use task evidence and blockers as the durable handoff; do not infer completion from conversation history. Update Current phase only when phase acceptance is verified.

## Execution history
See [HISTORY.md](HISTORY.md). Orchestrator persists each verified task or blocker before continuing. Existing tasks without delegation metadata require bounded assignments derived from their acceptance; do not expand scope. /next runs one task; /execute-plan runs explicitly authorized scope only.

Large phases may be split into linked subplans when needed, preserving task IDs, dependencies and evidence. No checkpoint file; use checklist, relevant history and targeted local changes.
