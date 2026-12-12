---
name: execute-plan
description: Resume and execute one authorized pending task, verify acceptance and persist progress.
---
# Execute plan
- Read AGENTS.md, active index and phase; select the first authorized unchecked task with satisfied dependencies. Stop if approval or prerequisites are missing.
- Read task Required reading and relevant artifact rules only. Load audit for audit tasks. Inspect existing code before changes.
- Execute one task within scope. Audit and approval tasks do not modify runtime code. Never use production data.
- Verify acceptance; immediately check the task and record files, commands, results and commit if available. Never invent evidence.
- If blocked or interrupted, leave unchecked and record reason, relevant files and next action. Resume from durable evidence, not chat history.
- Update phase index only when phase acceptance passes. Reopen invalidated tasks with evidence. Stop after one task.
- Report changes and checks; no commit, push, merge or deployment without separate authorization.
