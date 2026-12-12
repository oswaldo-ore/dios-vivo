---
name: execute-plan
description: Orchestrate bounded authorized tasks, delegate safely, verify and persist progress.
---
# Execute plan
## Authority and mode
The primary orchestrator owns scheduling, decisions, acceptance, checklists and history. /next executes one task; /execute-plan continues within the explicitly authorized phase or task range. Never cross approval gates. Read AGENTS.md, plan index, phase, HISTORY.md and relevant evidence. Inspect branch and local changes; preserve unrelated work.
## Schedule and delegate
Select unchecked tasks with satisfied dependencies. Assess complexity and actual write sets. Prefer worker-low for routine work, worker-medium for complex implementation, and retain architectural/security decisions with orchestrator. Model IDs are installation-specific; do not claim a reasoning tier unless verified. If delegation unavailable, execute serially and report fallback.
Use templates/TASK_ASSIGNMENT.md for each delegation. Supply only relevant context, allowed files, exclusions, acceptance, tests and escalation rules. At most two implementation workers concurrently, only with disjoint writes, independent dependencies and isolated mutable resources. If actual parallel dispatch is unavailable, run serially. Reserve files centrally; workers cannot edit plan checklists/history, spawn workers or expand scope. For legacy tasks lacking explicit scope, derive a bounded assignment from acceptance and inspect dependencies; ask if material ambiguity remains.
## Supervise and recover
Workers report completed/blocked/needs-guidance with evidence, changed files, attempts and unexpected dependencies. Orchestrator reviews, gives focused guidance or escalates complexity. Prefer resuming existing session when supported. After at most two corrective attempts reassess; stop blocked work rather than loop. Never authorize scope expansion silently.
## Verify and persist
Inspect actual diff and affected callers, run targeted and regression checks using isolated fixtures, distinguish pre-existing failures from regressions. Use review for high-risk or materially complex changes. Verify every acceptance criterion; worker claims alone are insufficient. Immediately mark verified tasks checked, record concise evidence in phase or evidence/<task-id>.md using template, and append HISTORY.md event. Recorder may draft a 3–6 line summary from verified evidence; orchestrator validates and writes it. Only orchestrator writes shared progress files. If interrupted, record unchecked status, reason and next action; reconcile incomplete history on resume. Reopen invalidated tasks with evidence.
Continue only after progress is persisted; phase index changes only after phase acceptance. Stop at authorization boundary, unresolved blocker with no eligible independent tasks, or user stop. No commits, pushes, merge or deployment without explicit approval. Use references/EXECUTION_CHECKLIST.md.
