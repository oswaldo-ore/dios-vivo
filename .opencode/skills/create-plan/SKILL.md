---
name: create-plan
description: Create executable checklist plans with acceptance criteria and evidence.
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
## Planning rules
- Inspect relevant evidence and architecture before planning. Keep task IDs stable, dependencies explicit and acceptance observable.
- Split oversized tasks. Do not silently expand scope or duplicate plans. Do not mark tasks complete or implement them during planning.
- Obtain approval before execution; use execute-plan for implementation and progress updates.
