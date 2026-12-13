# FAKE

## Quick Contract

- **Purpose:** Isolate external integrations with deterministic fake transports/framework fakes.
- **Allowed:** Fake HTTP/SDK behavior and assert outgoing requests and simulated failures.
- **Required:** Block unexpected external requests using supported fail-closed mechanisms.
- **Reference:** Follow `docs/architecture/TESTING_STRATEGY.md`; verify APIs against the installed framework version.
- **Naming:** See the Naming Convention section below; this pattern has no prescribed production class name.

## Naming Convention

- **No artifact-specific class/file name is prescribed:** this specification defines a test-isolation technique, not a production PHP class.
- Name any concrete fake according to the existing test-suite and framework conventions; describe the dependency being faked clearly.
- Do not introduce a mandatory `Fake` suffix or namespace where the project does not already define one.

Use deterministic fake transports or framework fakes for external integrations. For Laravel HTTP, use Http::fake and Http::preventStrayRequests when supported by the installed version; otherwise use an equivalent fail-closed transport. Other SDKs need their own isolation. Assert outgoing requests and simulate applicable failures. See ../../TESTING_STRATEGY.md.
