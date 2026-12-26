# Agent instructions

## Start or resume
1. Select [WhatsApp integration](docs/plans/whatsapp-integration/README.md) for all new Gateway-backed WhatsApp assistant work. Select [MCP cleanup](docs/plans/mcp-cleanup/README.md) for obsolete MCP artifacts and audit corrections. Select [MCP/Gateway finance integration](docs/plans/mcp-gateway/README.md) for its remaining MCP/finance scope. Select [standard MCP OAuth migration](docs/plans/mcp-oauth/README.md) for new OAuth and obsolete dual-credential retirement work; [delegated authentication](docs/plans/gateway-delegated-authentication/README.md) is the historical/current-until-cutover PAT contract. Use the [completed Laravel upgrade plan](docs/plans/update-laravel/README.md) only for historical upgrade evidence.
2. Open only the current section, phase or subplan; select eligible authorized unchecked tasks with satisfied dependencies.
3. Load the relevant skill and task Required reading. Use the navigation table below for additional artifact rules only when needed. Do not read all artifacts by default.
4. Inspect existing code, execute within scope, verify acceptance and immediately record evidence/check the task. Leave blocked tasks unchecked with reason and next action.
5. Update the phase index only after phase acceptance. Resume from recorded evidence, not chat history.

## Navigation
| Work | Read (repository-relative) |
| --- | --- |
| WhatsApp assistant integration | docs/plans/whatsapp-integration/README.md; docs/plans/whatsapp-integration/INVENTORY.md; active phase under docs/plans/whatsapp-integration/phases/ |
| MCP cleanup | docs/plans/mcp-cleanup/README.md; docs/audits/2026-12-20-mcp-integration/CLEANUP_INVENTORY.md |
| MCP / finance integration | docs/plans/mcp-gateway/README.md; docs/plans/mcp-gateway/EXECUTION.md; docs/plans/mcp-gateway/CONTRACT.md |
| Standard MCP OAuth migration | docs/plans/mcp-oauth/README.md; active phase; docs/plans/mcp-oauth/DECISIONS.md |
| Architecture / directories | docs/architecture/DIRECTORY_STRUCTURE.md |
| Dependencies / DI | docs/architecture/DEPENDENCY_RULES.md; docs/architecture/DEPENDENCY_INJECTION.md |
| Naming | [Naming Convention in the relevant artifact specification](docs/architecture/artifacts/README.md#reading-policy) |
| Action / DTO | docs/architecture/artifacts/application/ACTION.md; docs/architecture/artifacts/application/DTO.md; docs/architecture/artifacts/shared/BASE_DTO.md |
| Repository | docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md; docs/architecture/artifacts/infrastructure/REPOSITORY.md |
| HTTP | docs/architecture/artifacts/presentation/CONTROLLER.md; REQUEST.md and RESOURCE.md in the same directory |
| MCP | docs/architecture/MCP.md; docs/architecture/artifacts/presentation/TOOL.md |
| Other artifacts | docs/architecture/artifacts/README.md |
| Testing policy | docs/architecture/TESTING_STRATEGY.md |
| Legacy / tests | docs/architecture/LEGACY_MIGRATION.md; docs/architecture/artifacts/testing/TEST.md |
| Audit | .opencode/skills/audit/SKILL.md |
| Exhaustive source compliance audit | [.opencode/skills/audit-code/SKILL.md](.opencode/skills/audit-code/SKILL.md) |
| Plan creation | .opencode/skills/create-plan/SKILL.md |
| Plan execution | .opencode/skills/execute-plan/SKILL.md |
| Resume | .opencode/skills/resume-plan/SKILL.md |
| Review | .opencode/skills/review/SKILL.md |

## Authority and safety
- Architecture documents define standards; artifact documents specialize them; plans define authorized scope and acceptance. If contradictory, stop and record the conflict for approval. Do not silently override rules.
- Preserve legacy behavior; no broad refactoring. Audit and approval tasks do not modify runtime code.
- Read and prepare freely within scope; show diff and obtain explicit approval before remote commit/push. Merge and deployment require separate approval.
- Use isolated databases and synthetic fixtures; automated tests must mock/fake external services and fail on unexpected external requests. Never expose secrets or claim unexecuted checks passed.
- Keep documentation concise, in English, and scoped to the task.

## OpenCode
Use /status, /resume, /next, /execute-plan, /audit, /review and /create-plan. Load skills by exact ID using the skill tool. See [workflow](docs/OPENCODE.md). Commands do not override task authorization.

## Orchestration
The orchestrator owns acceptance and shared progress. Delegate bounded tasks to worker-low or worker-medium, at most two independent implementation workers. Recorder is optional and drafts brief verified history when useful; only orchestrator writes checklist, evidence and HISTORY.md. /next stops after one task; /execute-plan continues only within authorized scope. Model preferences are not configured IDs. See execute-plan skill for assignment, escalation and fallback.

## Context economy
Read AGENTS.md once per session if not already loaded. Follow the active plan index to the relevant section only. Read history entries, evidence, architecture, source ranges and templates on demand; reuse valid checks and retained context. Never scan or reload the whole repository by default. Checklists are the progress source of truth; history records concise verified decisions. No checkpoint or per-attempt logs. Use resume-plan after interruption or model change.

### Artifact documentation lookup
- **Existing artifact:** Locate it in [the artifact index](docs/architecture/artifacts/README.md) and read its `## Quick Contract` and `## Naming Convention` sections. Read the complete specification when implementation details, technical decisions, exceptions, dependencies, integration behavior or testing nuances are relevant.
- **New artifact:** Do not look for a Quick Contract or Naming Convention section that does not exist. Consult the applicable architecture standards and the closest artifact specifications, including their Naming Convention sections. Add a specification for a distinct artifact only when the existing specifications do not cover it.
- Do not read every artifact document by default. Use the index and task scope to select only relevant documents.
- A Quick Contract is a compact presentation of its detailed specification, not an independent normative source. Architecture standards remain authoritative; artifact specifications specialize them.
- If a Quick Contract conflicts with its detailed specification or an architecture standard, stop and report the exact conflict for approval. Do not choose one silently.
- Plans define authorized scope and acceptance; they do not override architecture standards.

Scale investigation, delegation and verification to task risk. Reuse audit findings, worker evidence and successful checks unless invalidated. Do not require a separate review or recorder for trivial tasks. Keep output concise; never skip acceptance criteria.
