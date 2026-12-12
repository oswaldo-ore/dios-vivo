# MCP architecture

Use the official laravel/mcp SDK after verifying compatibility with upgraded Laravel/PHP. MVP exposes one remote Streamable HTTP Server.

## Structure
app/Mcp/Presentation/Servers/McpServer.php contains one central application Server class extending the SDK's Laravel\Mcp\Server; Tools/{Context}/ contains one class per capability; Middleware/ contains MCP-specific middleware only when route middleware is insufficient. Register through official routes/ai.php. The application class is named McpServer; the SDK base class remains Laravel\Mcp\Server. Laravel's generator defaults to app/Mcp/Servers; D04 verified the custom PSR-4 location, SDK discovery and generator workflow, so app/Mcp/Servers must not become a second server location.

## Responsibilities
Server: metadata and explicit Tool registration. Tool: input/output schema, boundary validation, authenticated context, one DTO and one Application Action, structured SDK response. Middleware: authentication/context only where needed. No custom catalog, ToolDefinition or duplicate discovery registry; SDK registration and tools/list are authoritative.

## Flow
MCP Client → authenticated route → Server → Tool → DTO → Application Action → Domain contract → Infrastructure Repository → structured MCP response.

MCP is an inbound Presentation adapter, not a business module. Actions remain transport-independent and are shared with HTTP where contracts match. No direct Model/DB access or business rules in Tools. Derive user/business identity from authenticated context; never trust caller-supplied identity. Enforce existing authorization, bounded reads, safe errors and persistent idempotency for writes.

## MVP
Exactly five Tools: list_categories, get_balance, list_movements, register_income, register_expense. Their current contracts and dependency order are defined in the active [DV05](../plans/mcp-gateway/phases/DV05_READ_TOOLS.md) and [DV06](../plans/mcp-gateway/phases/DV06_WRITE_TOOLS.md) phases; archived D06 material is reference only. No custom catalog, ToolSearch, Resources, Prompts, Apps, Skills, streaming, local STDIO or Gateway integration. Add only for demonstrated requirements and approved scope.

## Testing
SDK server/tool tests, HTTP authentication tests, synthetic DB fixtures and MCP Inspector. Test discovery, schemas, identity, isolation, happy paths, failures, write idempotency/concurrency/rollback and full HTTP/Blade regressions. External services are mocked; tests must not access external networks.


## Gateway consumer integration (separately gated)

See the [Dios Vivo/Gateway integration plan](../plans/mcp-gateway/README.md), its [versioned contract](../plans/mcp-gateway/CONTRACT.md) and the [authentication reference](../plans/mcp-gateway/references/GATEWAY_AUTHENTICATION.md). The standalone five-Tool MVP above remains independently usable and does not depend on Gateway. When the separately approved Dios Vivo/Gateway integration is enabled, the MCP technical credential authenticates the Gateway service; it does not identify the end user. Each user tools/call must carry Gateway's short-lived signed actor assertion in tools/call.params._meta["gateway/actor-assertion"]. Authentication middleware verifies the HMAC, issuer, audience, expiry, project/connection/session/tool/execution/argument bindings and the additional signed externalSubject claim, then resolves that subject to an existing enabled Laravel User and establishes request-scoped authentication context.

The Tool continues to consume the authenticated Laravel user from the SDK request context and call its one Application Action. It must not parse Gateway metadata, trust a caller-supplied actor/user ID, or perform external-identity lookup itself. The assertion HMAC secret is separate from the technical Bearer and Dios Vivo-to-Gateway callback HMAC secret. Implementation is blocked until DV04 proves that laravel/mcp 1.4.0 preserves the required MCP metadata through the actual Streamable HTTP middleware path. This note defines a future integration boundary; it does not claim the assertion verifier is implemented.
