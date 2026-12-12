# Dependency injection

- Inject service dependencies in constructors using typed properties, readonly where compatible. Use Laravel container and provider bindings for interfaces.
- Controllers inject Actions; Actions inject repository and application port contracts. Services, adapters, clients, middleware and listeners follow the same rule.
- Never instantiate collaborators inside use-case methods or use app(), resolve(), service locators or facades to bypass injection. Framework adapters may use explicitly documented framework APIs; prefer injected dependencies.
- Exceptions: queued Jobs serialize payload only and resolve services in handle(); framework-owned lifecycle signatures (including MCP SDK) may require method injection. Verify and document exceptions. Request/route/schema inputs are method data, not service dependencies. Preserve required parent constructors.
- DTOs and domain values receive data, not services. No empty constructors.
