# FIXTURE

## Quick Contract

- **Purpose:** Supply synthetic, minimal and reproducible test data.
- **Allowed:** Factories or dedicated fixtures isolated per parallel worker.
- **Forbidden:** Production data, credentials or shared mutable fixture state.
- **Reference:** Follow `docs/architecture/TESTING_STRATEGY.md`.
- **Naming:** See the Naming Convention section below; this pattern has no prescribed production class name.

## Naming Convention

- **No artifact-specific class/file name is prescribed:** this specification defines test data, not a production PHP class.
- Name any concrete fixture or factory according to the existing test-suite and Laravel conventions; make the represented data/domain concept clear.
- Do not introduce a mandatory `Fixture` suffix or namespace where the project does not already define one.

Use synthetic, minimal, reproducible data via factories or dedicated fixtures. Isolate mutable resources per parallel worker. Never copy production data or credentials. See ../../TESTING_STRATEGY.md.
