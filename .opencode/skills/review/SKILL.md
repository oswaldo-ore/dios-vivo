---
name: review
description: Independently review changes and affected flows against requirements, architecture and regressions.
---
# Review
Read AGENTS.md, task acceptance, relevant rules and baseline/diff. Identify changed behavior and trace callers and downstream effects beyond modified files. Verify requirements, alternate/error paths, DI, contracts, authorization, isolation, transactions, concurrency, idempotency, performance, compatibility, test coverage and scope. Use references/REVIEW_CHECKLIST.md. Run safe authorized checks; distinguish static findings from runtime evidence and pre-existing defects from regressions. Independent worker review may be delegated; orchestrator reconciles findings.
Report severity, file/line, evidence, affected flow, impact and correction; distinguish confirmed, risk and unknown. Use templates/REVIEW.md. Verdict APPROVED only when required checks pass; CHANGES_REQUIRED for defects; BLOCKED for missing material evidence. No code fixes or checklist changes. Default /review is read-only; save only if authorized to docs/plans/<plan-name>/reviews/<review-name>.md or docs/reviews/<review-name>.md. Link report from task when applicable. No secrets.
