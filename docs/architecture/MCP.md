# MCP architecture

Use the official laravel/mcp SDK after verifying compatibility with upgraded Laravel/PHP. MVP exposes one remote Streamable HTTP Server.

## Structure
app/Mcp/Presentation/Servers/McpServer.php contains one central application Server class extending the SDK's Laravel\Mcp\Server; Tools/{Context}/ contains one class per capability; Middleware/ contains MCP-specific middleware only when route middleware is insufficient. Register through official routes/ai.php. The application class is named McpServer; the SDK base class remains Laravel\Mcp\Server. Laravel's generator defaults to app/Mcp/Servers; D04 verified the custom PSR-4 location, SDK discovery and generator workflow, so app/Mcp/Servers must not become a second server location.

## Responsibilities
Server: metadata and explicit Tool registration. Tool: input/output schema, boundary validation, authenticated context, one DTO and one Application Action, structured SDK response. Middleware: authentication/context only where needed. No custom catalog, ToolDefinition or duplicate discovery registry; SDK registration and tools/list are authoritative.

## Flow
MCP Client → authenticated route → Server → Tool → DTO → Application Action → Domain contract → Infrastructure Repository → structured MCP response.

MCP is an inbound Presentation adapter, not a business module. Finance Actions remain transport-independent; web and MCP share the batch Action and DTO. No direct Model/DB access or business rules in Tools. Derive the user ID from the verified delegated user and pass it as a string. Never accept caller-supplied identity. Preserve business authorization, bounded reads, safe errors and persistent idempotency for writes.

## Current Tool catalog
The MCP server registers five Tools: `list_categories`, `create_category`, `get_balance`, `list_movements`, and `register_movements`. Category creation does not register a ledger movement. [DV09](../plans/mcp-gateway/phases/DV09_BULK_MOVEMENTS.md#contract) defines the single batch write and its result. SDK registration remains the only discovery catalog.

## Testing
SDK server/tool tests, HTTP authentication tests, synthetic DB fixtures and MCP Inspector. Test discovery, schemas, identity, isolation, happy paths, failures, write idempotency/concurrency/rollback and full HTTP/Blade regressions. External services are mocked; tests must not access external networks.


## Gateway authentication and project administration

**Current implementation until verified cutover:** the dual-credential contract below remains in force. New authentication work is governed by the [standard MCP OAuth migration](../plans/mcp-oauth/README.md), subject to its compatibility and approval gates; do not reintroduce the retired handoff. Update this current contract when the replacement is accepted. Gateway project REST and MCP user authorization remain separate.

The [delegated authentication contract (C05)](../plans/gateway-delegated-authentication/CONTRACTS.md#c05--mcp-technical-and-delegated-credentials) requires two independent Sanctum credentials for every MCP RPC:

- `X-Gateway-MCP-Token: <technicalCredential>` carries the integration-owned PAT in its established secret-only form, not the project REST token. It authenticates the bound Gateway project with `mcp:discover` for initialization and discovery or `mcp:call` for execution. It never identifies a financial actor.
- `Authorization: Bearer <delegatedToken>` carries the user's complete persisted PAT. Direct Sanctum lookup must resolve a non-revoked `gateway-mcp` token with exactly `mcp:execute`, explicit unelapsed expiry within 24 hours of issuance, and an enabled, non-deleted user. Web/SPA cookies do not qualify; ordinary admin and general API routes reject this delegated PAT.

[C06](../plans/gateway-delegated-authentication/CONTRACTS.md#c06--mcp-methods-errors-and-recovery) defines the protocol, error and recovery behavior. The former MCP HMAC actor assertion and its replay verifier are not part of the current contract.

The Tool consumes the verified user from the current HTTP request and passes it explicitly to its DTO and Action. The Dios Vivo panel uses scoped Gateway REST for MCP configuration only; it does not display a catalog or execute Tools. Gateway discovers tools using both MCP credentials under a valid delegated session.
