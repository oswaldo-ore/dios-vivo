# MCP architecture

Use the official laravel/mcp SDK after verifying compatibility with upgraded Laravel/PHP. MVP exposes one remote Streamable HTTP Server.

## Structure
app/Mcp/Presentation/Servers/McpServer.php contains one central application Server class extending the SDK's Laravel\Mcp\Server; Tools/{Context}/ contains one class per capability; Middleware/ contains MCP-specific middleware only when route middleware is insufficient. Register through official routes/ai.php. The application class is named McpServer; the SDK base class remains Laravel\Mcp\Server. Laravel's generator defaults to app/Mcp/Servers; D04 verified the custom PSR-4 location, SDK discovery and generator workflow, so app/Mcp/Servers must not become a second server location.

## Responsibilities
Server: metadata and explicit Tool registration. Tool: input/output schema, boundary validation, authenticated context, one DTO and one Application Action, structured SDK response. Middleware: authentication/context only where needed. No custom catalog, ToolDefinition or duplicate discovery registry; SDK registration and tools/list are authoritative.

## Flow
MCP Client → authenticated route → Server → Tool → DTO → Application Action → Domain contract → Infrastructure Repository → structured MCP response.

MCP is an inbound Presentation adapter, not a business module. Finance Actions remain transport-independent. The existing MCP Tool invokes the shared Action/DTO contract; HTTP and Job adapters are possible consumers, not assertions that such callers currently exist. No direct Model/DB access or business rules in Tools. Derive a trusted `FinancialActor` from authenticated context; never trust caller-supplied identity. Actor identity is not authorization: preserve existing business policy, bounded reads, safe errors and persistent idempotency for writes.

## MVP
Exactly five Tools: `list_categories`, `get_balance`, `list_movements`, `register_income`, and `register_expense`. [DV03](../plans/mcp-gateway/phases/DV03_FINANCIAL_WRITES.md) defines their delivery after the DV02 identity boundary. No custom catalog, ToolSearch, Resources, Prompts, Apps, Skills, streaming, or local STDIO.

## Testing
SDK server/tool tests, HTTP authentication tests, synthetic DB fixtures and MCP Inspector. Test discovery, schemas, identity, isolation, happy paths, failures, write idempotency/concurrency/rollback and full HTTP/Blade regressions. External services are mocked; tests must not access external networks.


## Gateway authentication and project administration

The [shared contract](../plans/gateway-delegated-authentication/CONTRACTS.md) defines two independent checks for all MCP RPCs: an integration credential in `X-Gateway-MCP-Token` and the complete user's Sanctum PAT in `Authorization: Bearer`. Require an enabled persisted user, `gateway-mcp` name, only `mcp:execute` and absolute expiry. Resolve directly through Sanctum token lookup; a web/SPA cookie is not an MCP credential. Ordinary admin and general API routes explicitly reject the delegated PAT. Preserve existing finance rules.

The Tool consumes the verified user from the current HTTP request and passes it explicitly to its DTO and Action. The project panel's MCP configuration and read-only catalog use scoped Gateway REST, not this MCP endpoint. Only Gateway discovers tools under a valid delegated session; viewing the cached catalog in the panel executes no financial operation.
