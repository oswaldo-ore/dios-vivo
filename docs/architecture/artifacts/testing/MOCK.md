# MOCK

## Quick Contract

- **Purpose:** Replace external dependencies in unit tests through constructor-injected contracts.
- **Allowed:** Assert meaningful inputs, outputs and required interactions.
- **Forbidden:** Mocking the subject under test or asserting incidental implementation details.
- **Reference:** Follow `docs/architecture/TESTING_STRATEGY.md`.
Use constructor-injected contracts to substitute external dependencies in unit tests. Assert meaningful inputs, outputs and required interactions, not incidental implementation details. Do not mock the subject under test. See ../../TESTING_STRATEGY.md.
