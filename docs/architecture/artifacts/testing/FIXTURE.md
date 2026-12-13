# FIXTURE

## Quick Contract

- **Purpose:** Supply synthetic, minimal and reproducible test data.
- **Allowed:** Factories or dedicated fixtures isolated per parallel worker.
- **Forbidden:** Production data, credentials or shared mutable fixture state.
- **Reference:** Follow `docs/architecture/TESTING_STRATEGY.md`.
Use synthetic, minimal, reproducible data via factories or dedicated fixtures. Isolate mutable resources per parallel worker. Never copy production data or credentials. See ../../TESTING_STRATEGY.md.
