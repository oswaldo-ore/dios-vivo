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


## Gateway authentication and actor identity

The [active contract](../plans/mcp-gateway/CONTRACT.md) and [DV02](../plans/mcp-gateway/phases/DV02_GATEWAY_IDENTITY.md) define two separate checks: the technical Sanctum credential authenticates Gateway, and the signed actor assertion identifies the financial user. The technical principal is never the financial actor. Before SDK dispatch of a finance `tools/call`, verify the original signed value in `params._meta["gateway/actor-assertion"]`, check its claims and argument binding, resolve the canonical `externalSubject` to an existing enabled Laravel User, and atomically reject replays.

The Tool consumes the verified actor from the current HTTP request and passes it explicitly to its DTO and Action. It must not parse Gateway metadata, trust a caller-supplied actor ID, or mutate global authentication. The assertion HMAC secret is separate from the technical Bearer. Metadata preservation was confirmed in DV02 using the installed SDK and a synthetic HTTP request; [DV04](../plans/mcp-gateway/phases/DV04_MCP_COMPATIBILITY.md) covers the full protocol and client compatibility after tool registration.
