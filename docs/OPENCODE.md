# OpenCode workflow (V2)

Target local version: 2.5.1 (reported by user). Project commands and skills are discovered from .opencode/. Model/provider IDs are not pinned; agent profiles are provisional until local discovery.

| Command | Purpose |
| --- | --- |
| /status | Read-only progress |
| /resume [plan or scope] | Recover interrupted execution with minimal context |
| /next | One authorized task |
| /execute-plan [scope] | Continuous authorized execution |
| /audit [scope] | Audit and document findings |
| /review [scope] | Read-only review |
| /create-plan [scope] | Prepare a plan, no execution |

No project-level permission overrides are configured for now. OpenCode uses its effective default/global settings. AGENTS.md still requires explicit approval for commits, pushes, merges and deployment; these instructions are not technical enforcement. Never use production data or destructive commands without authorization.

Local smoke check: open the repository root with OpenCode, verify commands appear, run /status, verify skill discovery via /skills. Do not test destructive commands against real data. Record results in D00-06. Local command and skill discovery validation pending.

References: https://opencode.ai/docs/commands/ ; https://opencode.ai/docs/skills/ ; https://opencode.ai/docs/permissions/ .

## Project skill catalog

OpenCode discovers project skills automatically from `.opencode/skills/`. Load them by exact ID.

| Skill | Purpose |
| --- | --- |
| [`atomic-commits`](../.opencode/skills/atomic-commits/SKILL.md) | Organize and validate approved commits |
| [`audit`](../.opencode/skills/audit/SKILL.md) | Trace behavior, dependencies and impact |
| [`audit-code`](../.opencode/skills/audit-code/SKILL.md) | Audit source against repository standards; defaults to all first-party code |
| [`create-plan`](../.opencode/skills/create-plan/SKILL.md) | Design executable plans |
| [`execute-plan`](../.opencode/skills/execute-plan/SKILL.md) | Execute authorized plan tasks |
| [`resume-plan`](../.opencode/skills/resume-plan/SKILL.md) | Recover interrupted execution |
| [`review`](../.opencode/skills/review/SKILL.md) | Review changes and affected flows |

## Agent profiles and validation
Primary orchestrator: GPT-6.2 Medium preferred; worker-low: Luna Low; worker-medium: Luna Medium; recorder: cheapest suitable model. These are preferences, not verified IDs or enforced variants. Run opencode models and inspect supported variants before pinning. Validate agent discovery, child delegation, escalation and parallel execution with harmless independent tasks; use serial fallback if unsupported. Record checks in D00-06. No project permission overrides.

## Recovery and context economy
Use /resume after quota exhaustion, model changes or interruption. Follow active index links, reconcile unchecked tasks with targeted local changes, reuse valid evidence and continue authorized scope. No checkpoint file. Small plans use sections; larger plans use phases and nested subplans. Only owning checklists and brief local histories record task progress. Test recovery locally with a harmless interrupted task and verify no duplicate implementation or history.
