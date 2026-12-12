---
name: resume-plan
description: Resume interrupted plans after quota exhaustion, model changes or failures using minimal persisted context.
---
# Resume plan
1. Read AGENTS.md only if not already loaded. Identify the requested or active plan from its README. Follow only the active section, phase or nested subplan index to the eligible unchecked tasks. Do not load the entire plan tree.
2. Recover authorization from the plan's recorded execution scope or explicit current request. If missing or ambiguous, ask only for the missing scope; never cross approval gates.
3. Read only relevant recent history entries, task evidence and blockers. Check branch, git status --short and targeted diffs, including relevant untracked files. Preserve unrelated changes. Identify partial work for eligible tasks, including both workers if interrupted during parallel execution. Do not assume an old worker session is still running.
4. Reconcile checklist, history and actual changes. A checked task is not repeated unless evidence is missing or invalidated. For unchecked tasks, reuse existing implementation and valid verification; inspect only affected files and necessary dependencies. If acceptance already holds, finalize evidence/checklist/history without reimplementing. If a history entry is missing, reconstruct only from verified evidence; never invent results.
5. Pass recovered scope, eligible tasks and verified state to execute-plan without repeating recovery reads. Load execute-plan and continue the remaining authorized scope (single task if originally single-task mode). Stop for unresolved blockers or uncertain authorization. Report briefly what was recovered and next action.
## Context economy
Search symbols and read relevant ranges before whole files. Do not repeat audits, full repository scans, tests with still-valid evidence, or architecture reading without a task-specific reason. Read templates only when generating a document. Pass workers bounded context. No checkpoint file, per-attempt log or separate recovery report. Use references/RECOVERY_CHECKLIST.md only when recovery is ambiguous.
