---
name: audit
description: Trace existing behavior, dependencies, impact and risks before proposing changes.
---
# Audit
## Inputs and scope
Read AGENTS.md if not loaded, request, active plan if applicable and relevant architecture. Identify expected behavior, boundaries, exclusions and evidence needed. Ask only for material missing requirements. Never modify runtime code.
## Procedure
1. Locate entry points, routes, commands, tools, jobs, listeners, schedules, configuration and tests relevant to the request.
2. Trace actual calls from entry through validation, authorization, action/service, repository, persistence and side effects. Include success, alternate, failure and retry paths. Trace reverse consumers of changed contracts, tables and shared services.
3. Map direct and transitive dependencies, external integrations, data ownership, transaction boundaries and affected flows. Reuse existing verified flow maps; trace only new or uncertain edges. Load references/IMPACT_ANALYSIS.md and references/AUDIT_CHECKLIST.md only when needed. Mark unverified edges and justify non-applicable checks.
4. Compare observed behavior with requirements and architecture. Distinguish confirmed defects, risks and unknowns; identify root causes only when supported.
5. Reuse valid checks; run safe targeted checks with isolated synthetic data when authorized. For test audits, inspect external transport isolation against docs/architecture/TESTING_STRATEGY.md. Record exact commands, outcomes and limitations. Static inspection is not runtime proof.
6. Consolidate findings with stable IDs, severity, file/line, observed/expected behavior, impact, evidence, proposed correction and regression tests. Delegate independent read-only investigations if useful; reconcile results centrally.
## Deliverable
Use templates/AUDIT.md. Save standalone audits to docs/audits/<audit-name>/AUDIT.md or plan audits to docs/plans/<plan-name>/audits/<audit-name>.md. Link from the active task; reuse existing reports rather than duplicate. No secrets. No fixes without approval.
## Completion
Every relevant flow and consumer is traced or explicitly unknown; findings are evidence-backed, risks and tests identified, report saved and linked. Hand actionable findings to create-plan; only the orchestrator updates task acceptance.
