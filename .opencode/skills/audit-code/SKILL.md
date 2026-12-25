---
name: audit-code
description: Exhaustively audit first-party source against repository architecture and artifact standards, and report only confirmed violations.
---

# Source code audit

## Scope and authority

- Read [AGENTS.md](../../../AGENTS.md) and any instructions that govern the requested scope. Honor an explicit scope. By default, audit only the files modified in the working tree (staged, unstaged and untracked first-party source as reported by `git status`/`git diff` against the base branch). Do not inspect, report or propose corrections for untouched files, even when the request implies a broad review; a whole-repository audit requires the user to ask for it explicitly. The mandatory architecture audit still follows calls, dependencies and flows from the modified files across artifacts and modules; it records a finding only when a modified file participates in the violation. Exclude dependencies, generated output and runtime data.
- Before inspecting source, read all applicable normative documents in [docs/architecture](../../../docs/architecture/), starting with the [architecture overview](../../../docs/architecture/ARCHITECTURE.md). Use the [artifact index](../../../docs/architecture/artifacts/README.md) to read complete artifact specifications, not just their Quick Contracts. A repository-wide audit requires every artifact specification; a scoped audit requires every specification applicable to that scope, including cross-cutting rules.
- Apply documented rules, authorized exceptions and legacy migration boundaries. If normative sources conflict, stop the affected review and report the exact conflict for approval. Do not invent rules, line-count thresholds or violations based on personal preference.

## Mandatory architecture audit

Run the architecture audit before evaluating individual artifact conventions.

- Review the global architecture, every affected module, layer dependencies, module boundaries and complete execution flows.
- Do not limit inspection to isolated files. Follow calls and dependencies between artifacts to detect architectural violations.
- Check over-engineering, unnecessary abstractions, duplicated responsibilities and improper coupling.
- Use all current architecture documentation as the normative source.
- Add architectural violations to the same correction matrix, using only `CRITICAL`, `MEDIUM` and `LOW`. Do not create a separate architecture report.

## Inspection

1. Track coverage internally. Read every assigned implementation in full, including methods and branches. Names, directories, metrics and automated checks can guide inspection but cannot establish compliance on their own.
2. Check architecture, layers, directories, naming, namespaces, artifact responsibilities, dependencies and dependency injection. Trace repository, model and database access through actual callers. Review controllers, requests, resources, DTOs, enums, jobs, commands, processors, actions and every other artifact defined by the standards. Verify that REST and MCP delegate to business logic in the documented layer.
3. Identify Actions and methods with mixed responsibilities or excessive complexity by tracing their control flow, decisions, persistence and side effects. Tie each finding to a documented rule. For duplicate, obsolete or seemingly unused code, reverse-check consumers, including routes, bindings, framework discovery, scheduled jobs, configuration, scripts and tests. Lack of a direct import is not proof that a file is unused.
4. Record only confirmed violations in the modified files. Do not record findings for untouched files; leave them out of the matrix and do not rename, relocate or refactor them as part of the audit. For each finding, cite a repository-relative `File:Line`, describe the observed problem, and link the exact documentation section stating the rule. Specify the correction: the full repository-relative destination for misplaced files, the correct name for naming violations, and which logic to extract and where it belongs for mixed responsibilities. Recommend removal only after verifying consumers.

## Orchestration

When subagents are available, use one orchestrator and two persistent read-only subagents. Assign disjoint sets of files, require complete inspection of each set, and reuse the same sessions for follow-ups. Share the applicable standards and scope; assign cross-cutting checks to one owner. Workers return only confirmed findings with source and rule references, and report inspection blockers separately. The orchestrator validates each finding against the source and the cited rule, resolves duplicates, and writes the single report. If delegation is unavailable, audit serially. Escalate unresolved blockers after three reasonable attempts and record any coverage limitations.

## Severity

- **CRITICAL** — Mandatory and highest-priority correction: fundamental architecture violations, explicitly prohibited dependencies, or serious security, data integrity or isolation failures.
- **MEDIUM** — Required correction without immediate critical risk: incorrect placement or naming, mixed responsibilities, excessive complexity or significant maintainability problems.
- **LOW** — Minor documented violation that can be tolerated temporarily; record it for later correction. It does not block implementation acceptance.

Use only these levels. Classify by demonstrated impact rather than by the artifact type alone.

## Required report

Write exactly one Markdown file under [docs/audits](../../../docs/audits/), using `docs/audits/<audit-name>/AUDIT.md`. If an audit for the same scope already exists, append the new observations to it and keep a single report; do not create another audit. Include only the matrix below. Use stable IDs, sort rows by `CRITICAL`, `MEDIUM`, then `LOW`, and set every initial status to `PENDING`. If nothing is confirmed, leave the matrix empty. If any scope could not be inspected, add only a brief limitation below the matrix. Do not include compliant files, statistics, inventories, summaries or additional tables.

| ID | Severity | File:Line | Violation | Documentation rule | Required correction | Status |
|---|---|---|---|---|---|---|

The report is the only deliverable. Do not modify source code or standards, apply corrections, move, rename or remove artifacts, create additional documentation or generate implementation plans. Refer to normative specifications rather than reproducing them here.
