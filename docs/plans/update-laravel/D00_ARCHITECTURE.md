# D00 — Approve architecture and standards

## Objective
Approve architecture and standards.

## Prerequisites
Approved feature branch.

## Tasks
- [ ] D00-01 — Review DDD boundaries and directories
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/ARCHITECTURE.md`, `docs/architecture/DIRECTORY_STRUCTURE.md`.
  - Acceptance: Module boundaries and directory rules approved.
  - Evidence: pending
- [ ] D00-02 — Review dependencies and patterns
  - Depends on: D00-01
  - Required reading: `docs/architecture/DEPENDENCY_RULES.md`, `docs/architecture/DEPENDENCY_INJECTION.md`, `docs/architecture/DESIGN_PATTERNS.md`.
  - Acceptance: Dependency direction, constructor injection and documented lifecycle exceptions approved.
  - Evidence: pending
- [ ] D00-03 — Review artifact rules
  - Depends on: D00-02
  - Required reading: `docs/architecture/NAMING_CONVENTIONS.md`, `docs/architecture/artifacts/README.md`.
  - Acceptance: All artifact responsibilities, naming conventions, BaseDTO contract and helper policy approved.
  - Evidence: pending
- [ ] D00-04 — Review legacy and test strategy
  - Depends on: D00-03
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Migration scope and regression policy approved.
  - Evidence: pending
- [ ] D00-05 — Review MCP boundaries
  - Depends on: D00-04
  - Required reading: `docs/architecture/MCP.md`.
  - Acceptance: SDK and business ownership approved.
  - Evidence: pending
- [ ] D00-06 — Review agent instructions and plan
  - Depends on: D00-05
  - Required reading: `AGENTS.md`, `.opencode/skills/create-plan/SKILL.md`, `.opencode/skills/execute-plan/SKILL.md`, `docs/OPENCODE.md`, `docs/plans/update-laravel/README.md`.
  - Acceptance: User approves documentation.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
