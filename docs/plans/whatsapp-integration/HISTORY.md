# WhatsApp integration plan history

## 2026-12-20 — Plan created
- Created the new authoritative Dios Vivo plan using `.opencode/skills/create-plan/SKILL.md` and its planning checklist.
- Reused existing source audits, Gateway contract evidence, panel-scope audit and accepted DV01/WPO verification; no broad audit was repeated.
- Marked prior WhatsApp planning material under `docs/plans/mcp-gateway/` deprecated for future WhatsApp execution while preserving MCP/finance scope and historical evidence.
- Added a file-by-file disposition inventory. Legacy WhatsApp Business consumers are protected; no runtime file was deleted or modified by this plan update.
- Documentation-only plan update. No application tests, migrations, live services or runtime code were executed or changed.

- Reconciled new AI Gateway routes/controller/resources at 71e0e862c411e7c333953cc9ac6dee50ae37fef0; removed independent QR renewal from target scope, identified four deletion targets and documented remaining narrow contract checks. No runtime changes or tests. WHI00 remains pending until consumer and remaining contract checks are evidenced.

- Static handoff completed: verified Bearer auth, 403 inactive, identity, data wrapper, status/outcome enums, direct renewal references and shared service consumers. WHI01 may start after owner authorization. Full reverse-reference check before deletion and runtime acceptance remain execution tasks; no tests run.
