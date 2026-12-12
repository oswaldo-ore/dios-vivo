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
Exactly five Tools: list_categories, get_balance, list_movements, register_income, register_expense. Their contracts and dependency order are defined in D06. No custom catalog, ToolSearch, Resources, Prompts, Apps, Skills, streaming, local STDIO or Gateway integration. Add only for demonstrated requirements and approved scope.

## Testing
SDK server/tool tests, HTTP authentication tests, synthetic DB fixtures and MCP Inspector. Test discovery, schemas, identity, isolation, happy paths, failures, write idempotency/concurrency/rollback and full HTTP/Blade regressions. External services are mocked; tests must not access external networks.
