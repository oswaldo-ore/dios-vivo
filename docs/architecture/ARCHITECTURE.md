# Architecture

Modular Laravel monolith, incremental DDD and pragmatic hexagonal architecture. Domain owns invariants; Application owns use cases; Infrastructure implements technical ports; Presentation adapts incoming requests. The Finance ledger write design is channel-independent: the existing MCP adapter invokes public Application Actions with neutral DTOs and a trusted `FinancialActor`; HTTP and queued adapters are possible consumers of those same contracts, not claims about current production callers. The type identifies the actor; it does not itself authorize a business operation. Preserve the existing shared ledger and business policy.

Read [directory structure](DIRECTORY_STRUCTURE.md), [dependencies](DEPENDENCY_RULES.md), [patterns](DESIGN_PATTERNS.md), [legacy migration](LEGACY_MIGRATION.md), [MCP](MCP.md), [artifact index](artifacts/README.md) and the [artifact preservation matrix](ARTIFACT_DOCUMENTATION_PRESERVATION.md).

Examples target modern PHP after upgrade; illustrative only, not audited schema or executable production code. Use strict types, explicit imports, PSR-12/Laravel conventions, typed properties and readonly where appropriate. Avoid speculative abstractions and empty directories.

Read [constructor injection](DEPENDENCY_INJECTION.md) and the relevant artifact's [Naming Convention](artifacts/README.md#reading-policy).
