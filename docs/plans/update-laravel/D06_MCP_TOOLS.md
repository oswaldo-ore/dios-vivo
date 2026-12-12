# D06 — Implement approved financial tools

## Objective
Implement approved financial tools.

## Prerequisites
Complete D05. Approve the catalog and actual supported capabilities in [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md) before implementation. Unsupported accounts, currencies or movement updates must not be invented; record approved exclusions and adjust dependencies explicitly.

Each task is serial, worker-medium, bounded to one approved capability: app/Mcp/Presentation/Tools/{Context}, central registration, affected module public Action/DTO/contracts and necessary repository implementation, existing HTTP caller if extraction is required, and targeted tests. No unrelated modules or schema changes without approval. Verify actual write set and regression mapping before assignment.

## Tasks
- [ ] D06-01 — Consult accounts
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Approved scope; existing logic characterized and reused via Action; Tool contract, authorization and regression tests pass.
  - Evidence: pending
- [ ] D06-02 — Consult currencies
  - Depends on: D06-01
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Approved scope; existing logic characterized and reused via Action; Tool contract, authorization and regression tests pass.
  - Evidence: pending
- [ ] D06-03 — Consult categories
  - Depends on: D06-02
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Approved scope; existing logic characterized and reused via Action; Tool contract, authorization and regression tests pass.
  - Evidence: pending
- [ ] D06-04 — Consult balances
  - Depends on: D06-03
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Approved scope; existing logic characterized and reused via Action; Tool contract, authorization and regression tests pass.
  - Evidence: pending
- [ ] D06-05 — Consult movements
  - Depends on: D06-04
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Approved scope; existing logic characterized and reused via Action; Tool contract, authorization and regression tests pass.
  - Evidence: pending
- [ ] D06-06 — Register income
  - Depends on: D06-05
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Approved scope; existing logic characterized and reused via Action; Tool contract, authorization and regression tests pass.
  - Evidence: pending
- [ ] D06-07 — Register expenses
  - Depends on: D06-06
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Approved scope; existing logic characterized and reused via Action; Tool contract, authorization and regression tests pass.
  - Evidence: pending
- [ ] D06-08 — Modify movements if approved
  - Depends on: D06-07
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Approved scope; existing logic characterized and reused via Action; Tool contract, authorization and regression tests pass.
  - Evidence: pending
- [ ] D06-09 — Delete movements if approved
  - Depends on: D06-08
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/application/DTO.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Approved scope; existing logic characterized and reused via Action; Tool contract, authorization and regression tests pass.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented. Follow legacy migration rules for each tool; writes require idempotency. Reuse the same business Action for existing HTTP and MCP entry points where extraction is needed, preserving baseline behavior. No broad refactoring.

## Blockers
None recorded.
