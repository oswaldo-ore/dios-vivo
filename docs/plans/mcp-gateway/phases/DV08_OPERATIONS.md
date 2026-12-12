# DV08 — Operational readiness and controlled release
Parent: [README](../README.md). Status: pending. Depends DV07 accepted; explicit deploy approval gate. Complexity medium/high.

## Tasks
- [ ] **DV08-01 — Operator runbook.** Depends DV07-05. Document configuration: Dios Vivo service URL/MCP endpoint, Gateway URL, two-direction integration credentials, TLS/network, QR reconnect, auth challenges, fixed 24h grants, session revocation, project identity, retries, queues, Redis and redaction. Keep placeholders only. Acceptance: operator can reproduce setup from a clean environment without inspecting sensitive DB rows. Verification: walkthrough with fake credentials.
- [ ] **DV08-02 — Monitoring, cleanup and incident controls.** Depends DV08-01. Safe status/metrics on MCP auth errors, expired sessions, queued requests, failed deliveries, rate limits, duplicate writes and provider disconnected state. Expired challenge/grant cleanup and minimum retention policy approved. Acceptance: no sensitive payloads exposed; revoke/rotate and emergency disable work under tests.
- [ ] **DV08-03 — Compatibility and rollback rehearsal.** Depends DV08-01/02. Establish API/contract versions, minimum compatible Gateway, staged rollout and failure rollback: disable Tools, revoke tokens/grants, disconnect/reconnect provider without losing integrity; database backup/restore policies. Acceptance: reversible plan with owner, commands and verified sandbox rehearsal.
- [ ] **DV08-04 — Release authorization.** Depends DV07 full acceptance + DV08-03. Present exact release diff, residual risks, migration and secrets changes, test evidence and explicit user approval. No automatic commit/push/merge/deploy implied by previous tasks. Acceptance: signed approval and recorded rollout outcome; otherwise pending.

## Exclusions
No unapproved production deployment, direct Evolution from Laravel, always-on user auth, new roles or user-ledger isolation.
