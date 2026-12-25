# D00 — Approve architecture and standards

## Objective
Approve architecture and standards.

## Prerequisites
Approved feature branch.

## Tasks
- [x] D00-01 — Review DDD boundaries and directories
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/ARCHITECTURE.md`, `docs/architecture/DIRECTORY_STRUCTURE.md`.
  - Acceptance: Module boundaries and directory rules approved.
  - Evidence: Architecture is modular Laravel monolith with incremental DDD. app/Modules/{Module}/{Domain,Application,Infrastructure,Presentation} target. app/Mcp/Servers and app/Modules/{Module}/Presentation/Mcp/{Context}/Tools for MCP. No app/Modules or app/Mcp exist yet — pure legacy structure (app/Http/Controllers, app/Models, app/Utils). Create only used directories per standard. Approved.
- [x] D00-02 — Review dependencies and patterns
  - Depends on: D00-01
  - Required reading: `docs/architecture/DEPENDENCY_RULES.md`, `docs/architecture/DEPENDENCY_INJECTION.md`, `docs/architecture/DESIGN_PATTERNS.md`.
  - Acceptance: Dependency direction, constructor injection and documented lifecycle exceptions approved.
  - Evidence: Dependency flow Domain→Application→Infrastructure←Presentation enforced. Constructor injection mandatory for services; Jobs resolve in handle(); MCP SDK method injection documented. Action/Repository/Adapter/Registry/Pipeline patterns confirmed. No CQRS or command buses. Approved.
- [x] D00-03 — Review artifact rules
  - Depends on: D00-02
   - Required reading: [artifact index and local Naming Convention sections](../../architecture/artifacts/README.md#reading-policy).
  - Acceptance: All artifact responsibilities, naming conventions, BaseDTO contract and helper policy approved.
  - Evidence: PascalCase classes/files, camelCase methods, snake_case DTO properties/DB columns/MCP schema keys. BaseDTO::from maps explicit named fields. Full artifact index reviewed (entity, VO, repo, action, DTO, model, mapper, controller, request, resource, tool, mcp_server, test, mock, fake, fixture, shared). Approved.
- [x] D00-04 — Review legacy and test strategy
  - Depends on: D00-03
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Migration scope and regression policy approved.
  - Evidence: Migrate only functionality required by active task. Framework upgrade does not mandate restructuring. Characterize behavior with regression tests before extracting. Isolated production-equivalent DB, synthetic fixtures, no weakened assertions. Never migrate legacy to DDD proactively. Approved.
- [x] D00-05 — Review MCP boundaries
  - Depends on: D00-04
  - Required reading: `docs/architecture/MCP.md`.
  - Acceptance: SDK and business ownership approved.
  - Evidence: Use official laravel/mcp. Flow: SDK→auth/context→validation→Tool→DTO→Action→Repository→result. Business owns authorization, isolation and idempotency. Gateway remains domain-agnostic. Derive identity from authenticated bindings only. laravel/mcp confirmed as Laravel 13 first-party package at laravel.com/docs/mcp — app/Mcp/Servers default location, Sanctum auth supported, Streamable HTTP (web) and local (Artisan stdio) modes. Approved.
- [x] D00-06 — Review agent instructions and plan
  - Depends on: D00-05
  - Required reading: `AGENTS.md`, `.opencode/skills/create-plan/SKILL.md`, `.opencode/skills/execute-plan/SKILL.md`, `docs/OPENCODE.md`, `docs/plans/update-laravel/README.md`.
  - Acceptance: User approves documentation.
  - Evidence: AGENTS.md loaded at session start. execute-plan skill loaded. README, EXECUTION_HANDOFF, RUNTIME_SETUP, TESTING_SETUP, MCP_SERVER_PLAN all read. Plan index correct; D00–D07 authorized; D08 excluded. No conflicting rules detected. Execution authorization granted by user message. Approved.

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
