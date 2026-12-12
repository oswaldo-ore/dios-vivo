---
name: audit
description: Inspect existing code and verify implementation against requirements without changing it.
---
# Audit
1. Read AGENTS.md, the active plan and relevant architecture rules.
2. Define scope and acceptance criteria. Inspect only relevant files, dependencies and tests.
3. Record each finding with ID, severity, file/line, observed behavior, expected behavior and evidence.
4. Separate confirmed defects, risks and unknowns. Do not infer runtime success from static inspection.
5. Run safe checks when available; record commands and results. Never use production data.
6. Save findings in docs/plans/<plan-name>/AUDIT.md or the active audit phase. Reuse existing evidence.
7. Do not fix code during audit unless separately authorized. Convert actionable findings into plan tasks using create-plan.
