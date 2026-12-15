# First functional delivery

Gateway owns multitenant channel ingress, login handoff, link/session, encrypted delegated credentials, project configuration, Gemini orchestration, MCP dispatch and delivery. Dios Vivo owns ordinary web login/session, issuance and revocation of user PATs, technical credential validation, `User` lifecycle and the ledger. Each owns its database exclusively. Keep `GatewayContainer`, `AppModule`, `WorkerModule`, existing public context ports, one conversation engine and one native Laravel MCP server.

## Project administration panel

An authorized platform operator provisions the project and delivers its credential once before any panel activity. The existing authorized Dios Vivo administration entry point becomes one panel with exactly five tabs, backed by the [C01 REST contract](CONTRACTS.md#c01--project-rest-administration). Dios Vivo uses the existing backend Gateway client boundary and admin/session/CSRF checks; it does not provision projects, access Gateway's database, or become another configuration authority. Only the technical MCP credential can be entered in the panel, as a write-only password field; never repopulate or flash it after submission. The project credential is injected on the backend; user PATs are never administrative inputs or browser data.

| Tab | Behavior |
| --- | --- |
| Login | Read and save one complete login URL; the consumer's usual web login is unchanged. |
| WhatsApp | Register and manage the bound account using the existing six lifecycle operations. Evolution is fixed; retain `no-store` QR responses and existing password confirmation for sensitive lifecycle operations. This panel may manage one bound WhatsApp account without limiting Gateway's multichannel or multi-account model. |
| MCP | Read URL and credential-configured indicator; edit URL and/or write-only technical credential. Gateway validates and manages the singleton binding internally. |
| Catálogo MCP | Read-only name, description and argument schema from Gateway's cache. Empty/unavailable states display without fetching as a user or executing a tool. |
| Agente | Read and edit just name and system prompt, independently after initial setup. Gemini and model come from Gateway's internal runtime configuration. Prompts are not policy, tool registries or places to store secrets. |

## End-to-end sequence

```mermaid
sequenceDiagram
    actor H as WhatsApp user
    participant W as WhatsApp provider
    participant G as Gateway API and worker
    participant P as Gateway PostgreSQL
    participant D as Dios Vivo web and MCP
    participant U as Dios Vivo users and ledger
    participant A as Gemini
    Note over G,P: Provision project, login config, channel and MCP connection in PostgreSQL
    D->>G: Keyless admin REST + project Bearer
    G->>P: Hash lookup, active project, scope and account
    H->>W: Send message
    W->>G: Authenticated provider webhook
    G->>P: Resolve account and sender; persist ingress and deduplicate
    G->>P: No valid session; commit scoped 10-minute challenge hash
    G-->>H: WhatsApp link to project login URL with fragment
    H->>D: GET link; store envelope and redirect to clean login
    H->>D: CSRF POST with guest credentials or explicit submission for the signed-in account
    D->>U: Authenticate and reload enabled User
    D->>U: Issue gateway-mcp PAT with only mcp:execute and absolute expiry
    D->>G: Server-to-server project Bearer, challenge and complete delegated PAT
    G->>P: Validate tenant and sender; atomically consume, link, encrypt PAT, establish session and record notification
    G-->>D: 204 accepted (exact receipt retry returns 204)
    D-->>H: Login/link success
    G-->>H: WhatsApp link confirmation
    H->>W: Request actual operation
    W->>G: Verified scoped sender
    G->>P: Validate session, delegated PAT expiry and active bound connection
    G->>D: initialize and tools/list with full user Bearer and separate technical credential
    D-->>G: Bounded catalog and schemas
    G->>A: Authorized model context and catalog only
    A-->>G: Tool proposal
    G->>G: Validate and bind exact arguments and schema
    opt Write or unknown effect
        G-->>H: Exact operation for confirmation
        H->>W: Confirm
        W->>G: Verified same sender and draft
    end
    G->>P: Recheck session, claim fenced execution, record dispatch
    G->>D: tools/call with full user Bearer and separate technical credential
    D->>U: Validate both credentials, resolve current Sanctum User and apply existing finance rules
    D->>U: Execute existing Action; writes use transaction and durable idempotency
    D-->>G: Authorized result or safe rejection
    G->>P: Persist result (or UNKNOWN) independently of delivery
    G-->>H: WhatsApp result or safe recovery status
    Note over H,D: On expiry or revocation, stop using the PAT and require ordinary login again
```

## Configuration ownership

| Source | Owned configuration and lifecycle |
| --- | --- |
| Gateway PostgreSQL | `Project` identity/lifecycle, `ProjectConfig` typed Login/MCP/Agente fields, independent token hash/scopes, channel accounts, global provider servers, scoped session and encrypted user PAT, legacy REST action configuration and durable execution/coordination evidence. API and worker read the same typed project configuration. |
| Environment / infrastructure | PostgreSQL/Redis, listeners, process mode, telemetry, platform service tokens, master/keyring values, provider secrets and strictly local development profile. Dios Vivo uses `GATEWAY_ORIGIN`, `GATEWAY_PROJECT_TOKEN` and `GATEWAY_LOGIN_INTEGRATION_ID` for handoff. No global per-consumer Gateway config or separate identity signing secrets. |
| Redis | BullMQ, leases and fencing coordination, dedup/cache and bounded discovered catalog. Catalog keyed by `(projectId, connectionId, mcpRevision)` with the existing bounded TTL (at most 300 seconds); publish only a complete schema-valid result if the binding is still current. Redis is neither configuration nor authorization; no session/PAT renewal or uncertain-write replay after a cache loss. |
| YAML | Infrastructure-only static defaults, test fixtures and explicit offline import input. No startup/reload writes of project admin state. Import runs once in explicitly authorized migration tooling, reports conflicts and never overwrites live admin changes silently. |

Global `ChannelProviderServer` credentials stay platform-owned. Scoped `ChannelAccount` selects an enabled global server; provider resolution authenticates the actual sender/account. Project APIs never expose or let a tenant mutate global provider credentials. Consumer-specific examples can remain in deployment fixtures, not core configuration.

## MVP entity boundaries

`ProjectConfig` merges fields with the same owner and lifespan; it is not an operational record or a JSON bag. `McpConnection` remains a stable operational ID for pending/durable execution, cache and recovery. `Agent` remains only the existing project-scoped anchor for independent REST actions and legacy prompt evidence; it is not a second settings table. `PromptVersion` is historical evidence only after cutover; new invocations record the effective agent revision/digest without creating a prompt management system.

Use UUID ownership keys, timezone-aware timestamps, typed enums for internal auth type and execution source, positive revisions, `bytea` ciphertext and bounded key IDs. Store complete URLs as bounded text (at most 2,048 characters), and prompt text under existing model context limits. Unset values are null, not secondary defaults or YAML lookups. Session/challenge/receipt `(projectId,integrationId)` references `ProjectConfig(projectId,loginIntegrationId)`.

```mermaid
erDiagram
    PROJECT ||--|| PROJECT_CONFIG : configures
    PROJECT ||--o{ PROJECT_INTEGRATION_CREDENTIAL : authenticates
    PROJECT ||--o{ CHANNEL_ACCOUNT : owns
    CHANNEL_PROVIDER_SERVER o|--o{ CHANNEL_ACCOUNT : serves
    CHANNEL_ACCOUNT ||--o{ CHANNEL_IDENTITY : identifies
    CHANNEL_IDENTITY ||--o{ IDENTITY_LINK : links
    EXTERNAL_IDENTITY ||--o{ IDENTITY_LINK : names
    CHANNEL_IDENTITY ||--o{ LOGIN_CHALLENGE : receives
    IDENTITY_LINK ||--o{ AUTHENTICATED_SESSION : authenticates
    LOGIN_CHALLENGE ||--o| DELEGATED_TOKEN_DELIVERY_RECEIPT : consumes
    AUTHENTICATED_SESSION ||--o| DELEGATED_TOKEN_DELIVERY_RECEIPT : establishes
    PROJECT ||--o{ MCP_CONNECTION : owns
    MCP_CONNECTION ||--o{ MCP_TOOL_EXECUTION : records
    PENDING_OPERATION ||--o{ MCP_TOOL_EXECUTION : tracks
    PROJECT ||--o| AGENT : anchors
    AGENT ||--o{ PROJECT_ACTION : anchors
    AGENT ||--o{ PROMPT_VERSION : preserves
    CONVERSATION ||--o{ PENDING_OPERATION : drafts
    CONVERSATION ||--o{ MESSAGE : contains
    CHANNEL_IDENTITY ||--o{ CONVERSATION : participates
```

The MCP relation allows retired IDs for history, not multiple usable connections. A scoped partial unique constraint enforces one current operational binding per project. Redis catalogs are derived and do not appear in the ER diagram.

## Gateway data design and disposition

Source: all current `model` declarations in Gateway `prisma/schema.prisma:132–701`; table name equals Prisma model unless a forward migration explicitly maps storage. The columns below are the target identifying, boundary and sensitive fields; unmentioned timestamps/status or nonsensitive existing fields stay unless a task explicitly changes them. All times are UTC, deadlines stored at database precision. Existing single-PK tables may keep UUID IDs and add composite unique parent keys for FKs. Every direct edge joining tenant-tagged rows must carry the tenant; rows without independent tenant fields can inherit tenancy through one owning FK, but a second tenant-sensitive edge must carry same-tenant evidence. Avoid cross-context repository imports; these are database constraints, not permission decisions.

| Model / table (source lines) | Owner; decision | Fields, constraints, consumers and migration |
| --- | --- | --- |
| `Project` 132–149 | Projects; MODIFY | Only `id,key,name,status,timezone,createdAt,updatedAt` and ownership relations; unique stable `key`. Move admin revisions to `ProjectConfig`; remove `defaultCurrency` from runtime and all administration surfaces. Keep historical column data until approved physical cleanup. Preserve global lifecycle and soft disable. |
| `ProjectConfig` (new) | Projects; CONSOLIDATE | `projectId` PK/FK (1:1); `loginUrl,issuer,loginIntegrationId,loginEnabled,loginRevision`; `mcpUrl,mcpAuthType,mcpCredentialCiphertext,mcpCredentialKeyId,mcpRevision`; `agentName,systemPrompt,agentRevision`; timestamps. Carry forward existing `executionSource` as internal runtime state for independent REST projects; C01 cannot select it. Positive independent revisions; unique `loginIntegrationId` and `(projectId,loginIntegrationId)` for scoped FKs. MCP auth type is fixed technical-header mode; paired ciphertext/key; name/prompt both set or both unset. No `origin`, generic JSON, raw credential, user PAT or provider/model fields. Provision a row with unset panel fields. |
| `ProjectIntegrationCredential` 151–161 | Projects; MODIFY | `id,projectId,tokenHash,scopes,createdAt,revokedAt`; project FK, unique SHA-256 hash, partial unique project where non-revoked. Preserve existing hashes; assign explicit least-privilege scopes; guard and CLI only. |
| `Agent` 163–177 | Projects; MODIFY | Keep existing UUID anchor, project FK/uniqueness and `(projectId,id)` for action/history relations. Move current name to `ProjectConfig`, drop duplicated panel/runtime fields once caller parity is verified; derive configured state from `ProjectConfig`. Gemini/model are internal. Existing REST adapter keeps the operational `agentId` and actions. |
| `McpConnection` 179–206 | MCP; MODIFY | Keep `id,projectId,retiredAt`, optional operational validation/discovery timestamps, digest/error and timestamps; scoped FK `(projectId)` to `ProjectConfig`, unique `(projectId,id)` and partial unique current `(projectId)` where `retiredAt IS NULL`. Runtime reads URL/auth/cipher/key and revision only from `ProjectConfig`, associates transport evidence with that revision, and preserves stable execution FKs. No second editable config, lifecycle API or user PAT. |
| `McpToolPolicy`, `McpProjectRevision` 208–239 | MCP; REMOVE | Inventory keys `(projectId,connectionId,remoteName)` and `(projectId,revision)`. Migrate effective connection to own enabled/generation fields; archive necessary evidence, never convert approvals into business permissions. Drain pending approvals or invalidate proposals; drop tables only after no readers/writers. |
| `User`, `ProjectMember` 243–252, 287–298 | Identity & Access; REMOVE | Gateway proxy profiles (`email,displayName`) and membership `(projectId,userId)`. Remove only after joins, resources, jobs and authorization have switched; no promotion of unproven subjects. |
| `ExternalIdentity` 256–269 | Identity & Access; REPLACE | `id,projectId,issuer,externalSubject,createdAt,updatedAt`; unique `(projectId,issuer,externalSubject)` and `(projectId,id)`. Opaque channel-link continuity only; never authenticates MCP or resolves the real user. |
| `ChannelAccount` 300–327 | Messaging; MODIFY | `id,projectId,type,provider,externalAccountId,providerInstanceId,phoneE164,connectionGeneration,providerServerId,idempotencyKey,enabled`; project FK, unique scoped ID and project idempotency; retain unambiguous provider routing. `providerServerId → ChannelProviderServer.id` is global. Remove legacy YAML credential ownership after safe migration; any account-specific secret stays project-scoped and encrypted. |
| `ChannelProviderServer` 329–347 | Messaging/platform; RETAIN | Global UUID, endpoint/provider, enabled, encrypted API key and webhook secret, key ID, global idempotency, endpoint uniqueness. Restrict delete while referenced; AES-GCM AAD binds purpose, endpoint and global server; no tenant column. |
| `ChannelIdentity` 349–367 | Identity & Access; MODIFY | `id,projectId,channelAccountId,externalUserId` verified provider identifier; optional observed phone is PII, never external subject. Unique `(projectId,channelAccountId,externalUserId)`, `(projectId,id)`, `(projectId,channelAccountId,id)`; composite FK `(projectId,channelAccountId)` → account. Conversation/ingress callers use trust derived from account. |
| `IdentityLink` 369–386 | Identity & Access; REPLACE | `id,projectId,channelIdentityId,externalIdentityId,verifiedAt,revokedAt,createdAt`; both parents scoped. Partial unique one non-revoked link per `(projectId,channelIdentityId)` and unique `(projectId,id,channelIdentityId,externalIdentityId)` as session parent. No `scopes` or proxy user; record revocation rather than rewriting historic link. |
| `AuthenticatedSession` 388–405 | Identity & Access; REPLACE | Existing target link/identity tuple plus `integrationId,encryptedDelegatedToken,delegatedTokenKeyId,delegatedTokenExpiresAt,createdAt,expiresAt,revokedAt`. Scoped FKs to link and auth integration; preserve exact session tuple for downstream FKs. One non-revoked row per `(projectId,channelIdentityId)`; expiry index. CHECK session is exactly 24 hours and PAT expiry does not exceed it; ciphertext/key are paired. Clear ciphertext after expiry/revocation; no sliding deadline. |
| `LoginChallenge` 407–424 | Identity & Access; REPLACE | `id,projectId,integrationId,configRevision,channelIdentityId,tokenHash,createdAt,expiresAt,consumedAt,status`; unique digest and `(projectId,id,integrationId,channelIdentityId)`, FK scoped config and channel, partial unique scoped pending and expiry index. CHECK `expiresAt = createdAt + interval '10 minutes'`, consumed timestamp matches terminal consume state. Delete legacy code/email metadata after cutover/retention. |
| `SignedCallbackReceipt` 273–285 → `DelegatedTokenDeliveryReceipt` | Identity & Access; REPLACE | `(projectId,integrationId,challengeId)` PK; exact request digest, session/identity references and timestamp. Scoped FKs to challenge and session. Keep at least 24 hours, indexed for cleanup; only the original unexpired challenge window allows exact ACK retry. No raw payload, signature or token. |
| `InboundEvent` 428–445 | Messaging; MODIFY | Project/account/verified event id/digest/state/timestamps. Composite account FK, scoped unique provider event; minimal redacted payload and bounded retention. Seen event never duplicates challenge/execution. |
| `Conversation` 449–474 | Conversations; MODIFY | `(projectId,id)` unique; composite `(projectId,channelAccountId,channelIdentityId)` FK to exact channel identity; account scoped, status/fence/last activity retained. Chat text considered PII. |
| `Message` 476–493 | Conversations; RETAIN | Existing conversation FK and per-conversation external-ID uniqueness, status/timestamps/content. Tenant inherited from single parent; read via scoped join; do not store login bearer/callback/PAT in transcript. |
| `ConversationSummary` 495–506 | Conversations; MODIFY | Keep conversation FK, summary/cursor/count and created index. Validate summary cursor with same-conversation composite FK `(conversationId,throughMessageId)` → message `(conversationId,id)` if present. Preflight/reconcile dangling cursor without rewriting business data. |
| `ConversationEvent` 508–519 | Conversations; MODIFY | Scoped conversation FK, event/payload/timestamps; persist sanitized audit data without any credential or raw link. |
| `PendingOperation` 521–553 | Conversations; MODIFY | Scoped conversation and optional connection FK; for MCP bind session, actor/channel and connection generation, revisioned schema/arguments and confirmation digest. Keep execution source for existing independent REST path and durable history. Cancel in-flight drafts that cannot be verified at cutover. Keep claim token/fence and expiry. |
| `PromptVersion` 557–572 | Projects / AI; HISTORICAL | Migrate the active content to `ProjectConfig.systemPrompt`; freeze existing rows/references for historical evidence. No independent active prompt, new version creation or editor. Do not delete retained provenance. |
| `AiInvocation` 574–594 | AI; MODIFY | Scoped conversation FK and effective `agentRevision`/prompt digest for new invocations; preserve legacy `promptVersionId` and verify ownership via scoped agent and `(agentId,promptVersionId)` for historical linkage. Keep provider/model as observed telemetry, not settings. |
| `ProjectAction`, `ActionVersion` 598–629 | Action Execution; MODIFY | Existing independent REST definitions; project/agent-scoped action, `(actionId,version)` unique, schema and configs stored in DB. No credential literals, finance defaults or YAML startup side effects. Preserve generic actions with verified callers; remove only retired consumer-specific fixtures from runtime. |
| `ActionExecution` 631–651 | Action Execution; MODIFY | Preserve request/result/attempt state/idempotency. Carry `projectId`; `(projectId,operationId)` → pending operation, `(projectId,actionVersionId)` → version. Add `projectId` to `ProjectAction` with `(projectId,agentId)` FK, to `ActionVersion` with `(projectId,actionId)` FK, and unique `(projectId,id)` on both. Backfill from owning agent; quarantine contradictions. Existing transaction and recovery retained. |
| `McpToolExecution` 657–685 | MCP; MODIFY | Keep table and existing scoped operation/connection FKs, durable statuses, timing and safe request/result; replace proxy `actorUserId` with scoped external identity plus exact actor session FK for newly dispatched records. `executionKey` is operation UUID for new calls, unique scoped; keep legacy key for historical records and keep original fingerprint meaning. Required dispatch generation, fence, schema/digest; remove approval revisions only after recovery observes historical rows. Snapshots have restricted access and no credentials. |
| `OutboxEvent` 687–701 | Owning event context / Messaging; MODIFY | Keep aggregate, payload, state, retries and available index; add scoped project identity for tenant events, project FK, and typed delivery links wherever persisted payload references tenant data. Redact or use expiring encrypted challenge-specific delivery payload. Never redispatch business call on delivery retry. |

For MCP drafts use `(projectId,conversationId,channelIdentityId)` → `Conversation(projectId,id,channelIdentityId)` and `(projectId,actorSessionId,externalIdentityId,channelIdentityId)` → exact session tuple. For execution use `(projectId,operationId,connectionId,actorSessionId,externalIdentityId,channelIdentityId)` → the draft's matching tuple in addition to the scoped connection and operation FKs. Require the identity fields for newly bound MCP drafts/dispatch rows; a draft admitted before login cannot become executable. At cutover cancel legacy drafts and keep historical terminal/uncertain executions in a distinct read-only legacy shape. Add constraints for new rows by forward migration, without inventing actors for old rows. Use database transactions for multi-row invariants, no DB transaction across HTTP, and monotonic generation checks for cached config/clients in both processes.

## Dios Vivo data design

| Record / table | Owner and lifecycle | Fields, constraints and consumers |
| --- | --- | --- |
| `User` / `users` | Account; RETAIN | Existing integer PK, credentials, status (`is_enabled`), business role, profile and remember token. Hashes and personal attributes remain private. Stable subject encodes immutable existing PK; no extra identity table or login password copy. Disabled/deleted users denied by login completion and each MCP call. |
| `GatewayIntegration` / `gateway_integrations` | Gateway integration; RETAIN | Existing non-human singleton (`id=1`) bound to `gateway_project_id` through normal account setup. Owns the independent technical credential; does not own the delegated user PAT. |
| Sanctum `PersonalAccessToken` / `personal_access_tokens` | Account and technical auth; REUSE | Existing polymorphic `tokenable`, name, unique hash, abilities, expiry and timestamps. Technical token belongs to `GatewayIntegration`; delegated `gateway-mcp` token belongs to existing `User`, exact `mcp:execute` and explicit expiry. Revocation deletes the relevant token. No new token table, role or permission model. |
| `mcp_actor_replays` | Historical integration state; REMOVE | No runtime consumer after cutover. Retain historical migration; any table retirement is future authorized cleanup after reference checks. |
| Web session / configured Laravel session store | Account; MODIFY | Reuse server-owned session for one short-lived pending browser handoff, preserved across regeneration and cleared on exit. Confidential cache/session payload, no separate Laravel challenge authority. |
| Native `McpServer`, middleware and Tools | MCP Presentation; MODIFY | One route; both credentials on every RPC. Attach the enabled `User` resolved by Sanctum to the request, not SDK session or global web guard. Tools retain existing DTOs and Actions. |
| `Rol` / `rols`; ledger `books`, `categories`, `businesses`; `mcp_idempotency_records` | Account and Finance; RETAIN | No new role check or finance permissions. Existing ledger rows and required `books.user_id` retain real user attribution. Maintain `(business_id,user_id,tool,idempotency_key)` receipt PK and payload fingerprint inside write transaction; preserve existing eligibility and finance rules. |
| Gateway REST endpoint config and assistant/account model | Integration; RETAIN | Centralized `GATEWAY_ORIGIN`, `GATEWAY_PROJECT_TOKEN` injected into REST client; persist account ID/provider status only as already required. No raw recoverable legacy `admin_bearer`, project authority, or new Gateway endpoint client. |

Remaining Eloquent inventory, all **retain**, no migration planned: `Book` (`books`, required user and category references, dated amounts/description), `MoreDescriptionBook` (`more_description_books`, book FK and description), `Category` (`categories`, parent/category relations and income/expense/state), `Business` (`businesses`, currency/balance and legacy notification config), `Transaction` (`transactions`, user and associated book workflow), `CloseBox` (`close_boxes`, annual totals), `MonthlyClosure` (`monthly_closure`, ranges and totals). They are Finance-owned or legacy finance/notification records, stored in MySQL with their current keys/indexes/retention. Preserve their existing relations and soft-delete behavior. The milestone uses the book/category/business/receipt paths; closures and transfers remain outside delegated V1.

## Cutover and rollback

1. Pin both source SHAs and approved normative changes. Compare target migrations against clean database and upgrade fixtures on actual engine; identify drift and mismatched tenant edges before applying constraints. Backup/restore rehearsal and sanitized row counts before production authorization.
2. Expand Gateway schema first (auth config, nullable new edges, config import, execution metadata), with independently releasable preparatory code and no second active human strategy. Import only explicitly approved project data and verify API/worker equivalence. Keep existing token/PAT hashes and connection identifiers. Old credential values never leave their storage boundary.
3. In a coordinated maintenance window, stop login/draft admission, drain or classify executions, expire legacy challenges/sessions, and invalidate pending confirmations. Require fresh web login to mint a PAT. Enable only project-token handoff and dual-credential MCP. Keep terminal/uncertain records; no dual-acceptance window or background renewal.
4. Before dropping data, validate constraints, check all imports/routes/queries/jobs and restore rehearsal. After cutover an application rollback uses a compatible canonical release or disables affected delegated execution; never silently re-enable legacy logins or replay uncertain writes. Destructive cleanup is a separately approved forward migration after verified evidence. Do not rewrite committed historical migrations; do not restore old state over operations already accepted by Dios Vivo.

### Consolidation order and no-regression gates

1. In G02/G03 expand `ProjectConfig` and backfill real projects. Select only the verified existing effective login, runtime MCP binding and active prompt. Report ambiguous bindings/active prompts or conflicting inputs; do not pick the latest row by timestamp alone. Preserve IDs, independent action versions, and historic references. Disable startup synchronization after DB read parity. Never copy old signing secrets.
2. Move the existing technical ciphertext with its original project/connection/URL AAD; validate decryption under the same trusted binding in process. Re-encrypt only under an authorized endpoint/credential change. Retire other connection rows without touching execution history. Carry old revision values where useful or retain them on historical executions; start a new runtime generation and invalidate stale catalog entries and drafts. Session PATs are never part of this import.
3. Switch API/worker/AI and legacy REST adapters together to authoritative settings via existing public ports. Preserve scope, queue registration, delivery, action resolution and summary generation with parity evidence. Prove unknown executions remain durable and non-replayed, and stale sessions/cache/pending actions cannot use changed connection data. Only G07 can contract old fields/approval tables after proving no live readers, writers or historical FK loss.
