# FAKE

## Quick Contract

- **Purpose:** Isolate external integrations with deterministic fake transports/framework fakes.
- **Allowed:** Fake HTTP/SDK behavior and assert outgoing requests and simulated failures.
- **Required:** Block unexpected external requests using supported fail-closed mechanisms.
- **Reference:** Follow `docs/architecture/TESTING_STRATEGY.md`; verify APIs against the installed framework version.
Use deterministic fake transports or framework fakes for external integrations. For Laravel HTTP, use Http::fake and Http::preventStrayRequests when supported by the installed version; otherwise use an equivalent fail-closed transport. Other SDKs need their own isolation. Assert outgoing requests and simulate applicable failures. See ../../TESTING_STRATEGY.md.
