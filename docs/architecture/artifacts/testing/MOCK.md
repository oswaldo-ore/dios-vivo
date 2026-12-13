# MOCK

## Quick Contract

- **Purpose:** Replace external dependencies in unit tests through constructor-injected contracts.
- **Allowed:** Assert meaningful inputs, outputs and required interactions.
- **Forbidden:** Mocking the subject under test or asserting incidental implementation details.
- **Reference:** Follow `docs/architecture/TESTING_STRATEGY.md`.
- **Naming:** See the Naming Convention section below; this pattern has no prescribed production class name.

## Naming Convention

- **No artifact-specific class/file name is prescribed:** this specification defines a unit-testing technique, not a production PHP class.
- Use the existing test-suite/framework naming for mock variables and test doubles; follow the general naming standard for variables.
- Do not create mock classes or impose a `Mock` suffix unless a concrete test design requires one.

Use constructor-injected contracts to substitute external dependencies in unit tests. Assert meaningful inputs, outputs and required interactions, not incidental implementation details. Do not mock the subject under test. See ../../TESTING_STRATEGY.md.
