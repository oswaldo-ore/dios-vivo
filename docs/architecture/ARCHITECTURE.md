# Architecture

Modular Laravel monolith, incremental DDD and pragmatic hexagonal architecture. Domain owns invariants; Application owns use cases; Infrastructure implements technical ports; Presentation adapts incoming requests. Finance, Currency and Identity are candidate modules pending audit. Apply only to new or explicitly extracted features.

Read [directory structure](DIRECTORY_STRUCTURE.md), [dependencies](DEPENDENCY_RULES.md), [patterns](DESIGN_PATTERNS.md), [legacy migration](LEGACY_MIGRATION.md), [MCP](MCP.md) and [artifact index](artifacts/README.md).

Examples target modern PHP after upgrade; illustrative only, not audited schema or executable production code. Use strict types, explicit imports, PSR-12/Laravel conventions, typed properties and readonly where appropriate. Avoid speculative abstractions and empty directories.

Read [constructor injection](DEPENDENCY_INJECTION.md) and [naming conventions](NAMING_CONVENTIONS.md) as mandatory standards.
