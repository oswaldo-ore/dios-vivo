# New AI Gateway REST contract

Source baseline: [ai-gateway 71e0e862c411e7c333953cc9ac6dee50ae37fef0](https://github.com/oswaldo-ore/ai-gateway/tree/71e0e862c411e7c333953cc9ac6dee50ae37fef0); Dios Vivo baseline 80a3ee3469a0c6d1125bc6ad8ae82c37d5f86e60. Static source comparison, not live acceptance.

Sources: apps/backend/start/routes.ts, app/controllers/whatsapp_accounts.controller.ts, app/transformers/whatsapp_accounts.resource.ts and whatsapp_connection.resource.ts (under apps/backend).

| Operation | Method/path | Input | Success |
|---|---|---|---|
| Project identity | GET /api/v1/integration/project | Project credential | Verify exact identity resource before binding |
| Create | POST /api/v1/whatsapp/accounts | No body required by controller; projectId from authenticated context | 201 account resource |
| Account | GET /api/v1/whatsapp/account | None | 200 account resource |
| QR | GET /api/v1/whatsapp/account/qr | None | 200 unwrapped connection resource; no-store |
| Status | GET /api/v1/whatsapp/account/status | None | 200 account resource |
| Disconnect | POST /api/v1/whatsapp/account/disconnect | None | 200 {"status":"disconnecting"} |
| Reconnect | POST /api/v1/whatsapp/account/reconnect | None | 200 unwrapped connection resource; no-store |

Use project-scoped singular account routes; UUID variants exist but are unnecessary for the single-account panel. All use projectAuth. Project token Bearer is the intended credential; verify exact middleware and serializer configuration against pinned source/tests before implementation. Account resource fields: id, status, phoneE164. Connection resource: outcome, optional qr object with optional code, base64, pairingCode and count. Do not assume old response fields, client-supplied phone, instance name, idempotency header or QR generation ID. Account responses use ctx.serialize; verify actual wrapper in repository serializer/tests. QR/reconnect use withoutWrapping. Errors: 401 invalid project credentials; 404 missing account; 409 already exists/provisioning; 503 unavailable; 502 provider failure. On create conflict reconcile by GET account; never blindly retry uncertain mutations. Status values must be mapped from actual enum, not guessed.

No independent renew QR endpoint. Remove old renew-only action/controller/request/resource, route, client method and UI control; normal QR retrieval remains. No direct Evolution calls. Messaging endpoints exist but are outside panel scope.

MCP and login: F03/F05 public endpoint excludes protected tools until F07. Dios Vivo finance dual PAT endpoint is not compatible with that public surface. Do not remove auth or publish protected tools. No delegated login route in inspected Gateway routes; keep separate plan blocked pending compatible Gateway support. WhatsApp panel does not depend on MCP/login completion.

Remaining narrow verification: exact auth middleware, serializer wrapper, status/outcome enums, identity resource, direct consumers and fixture assertions. Do not repeat broad audit. No live calls.
