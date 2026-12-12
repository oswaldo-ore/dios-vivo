# MCP architecture

Use official laravel/mcp after verifying compatibility. Use standard Streamable HTTP for remote clients. Reuse SDK discovery, schemas, registration and execution.

Flow: SDK → authentication/context → validation → Tool → DTO → Action → Repository → structured result.

Register tools explicitly by module; no manual per-tool approval. Dios Vivo owns business authorization and financial rules. Gateway remains domain-agnostic and discovers tools automatically. Derive identity from authenticated authorized bindings, not arbitrary user IDs. Enforce isolation, persistent write idempotency and safe errors. Correlate logs without secrets. Verify independently with automated tests and MCP Inspector before Gateway integration.
