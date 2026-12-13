# Dios Vivo — Laravel/PHP upgrade (completed)

This plan now owns **framework upgrade only**. The MCP Server/Gateway scope was migrated into the independent [MCP/Gateway integration plan](../mcp-gateway/README.md). Superseded D04–D08 and MCP_SERVER_PLAN documents were reviewed and removed after their applicable requirements were consolidated into the active MCP/Gateway delivery phases and contract; accepted D04 evidence remains summarized in the MCP/Gateway history.

Implementation history: feature/update-laravel-version and PR #3 for the original Laravel upgrade. The feature/mcp PR #4 provided the accepted MCP infrastructure and is tracked by the new integration plan.

## Laravel upgrade phases
- [x] [D00 — Approve architecture and standards](D00_ARCHITECTURE.md)
- [x] [D01 — Audit current application](D01_AUDIT.md)
- [x] [D02 — Establish regression baseline](D02_REGRESSION_TESTS.md)
- [x] [D03 — Upgrade PHP and Laravel](D03_FRAMEWORK_UPGRADE.md)

Current phase: **D03 accepted; no remaining upgrade tasks authorized by this plan**.

## Evidence and reference
- [HISTORY.md](HISTORY.md) preserves D00–D03 upgrade evidence and accepted Laravel 13/PHP 8.3 baseline.
- [RUNTIME_SETUP.md](RUNTIME_SETUP.md), [TESTING_SETUP.md](TESTING_SETUP.md), [REGRESSION_MATRIX.md](REGRESSION_MATRIX.md) and [EXECUTION_HANDOFF.md](EXECUTION_HANDOFF.md) remain the upgrade/test references.
- D04 accepted MCP execution evidence is summarized in [MCP/Gateway HISTORY](../mcp-gateway/HISTORY.md) and the [PR #4 audit](../mcp-gateway/audits/PR4_AUDIT.md). The superseded checklist was removed after consolidation; no test results were discarded.
- Execute all new MCP, user authentication, Gateway admin and finance tool work **only** through [docs/plans/mcp-gateway](../mcp-gateway/README.md) after its approval gates.
