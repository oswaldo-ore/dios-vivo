# FAKE
Use deterministic fake transports or framework fakes for external integrations. For Laravel HTTP, use Http::fake and Http::preventStrayRequests when supported by the installed version; otherwise use an equivalent fail-closed transport. Other SDKs need their own isolation. Assert outgoing requests and simulate applicable failures. See ../../TESTING_STRATEGY.md.
