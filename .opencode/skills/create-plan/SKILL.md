---
name: create-plan
description: Create and maintain executable checklist plans with acceptance criteria and evidence.
---
# Create plan
Store plans in docs/plans/<kebab-case-name>/. Use English. README.md is the phase index; one Markdown file per phase.
## Required phase format
```markdown
# D01 — Phase title
## Objective
Expected outcome.
## Prerequisites
Dependencies or none.
## Tasks
- [ ] D01-01 — Actionable task
  - Depends on: none
  - Required reading: repository-relative paths to relevant rules only
  - Acceptance: observable result
  - Evidence: pending
## Acceptance
Phase completion criteria.
## Blockers
None.
```
## Execution
- Read the index and active phase; select the next authorized unchecked task with satisfied dependencies.
- Read only the task's Required reading and relevant artifact rules. Inspect relevant code, implement the task and run its acceptance checks.
- Immediately replace [ ] with [x] only after acceptance is verified. Record files, commands, results and commit if available.
- If blocked or partially complete, leave unchecked and record reason and next action.
- Never mark an entire phase complete until every required task and phase acceptance check passes.
- Update the README phase checkbox when complete. Reopen affected tasks when regression invalidates evidence.
- Keep task IDs stable. Split oversized tasks; do not silently expand scope or duplicate plans.

- On resume, recover from the phase index, task checkboxes, evidence and blockers, not chat history. If sources conflict, stop and record the conflict; do not invent a resolution.
- For blocked or interrupted work, record the next concrete action and relevant files in Evidence/Blockers; never store secrets. Audit and approval tasks do not modify runtime code.
