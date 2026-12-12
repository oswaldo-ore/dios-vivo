# OpenCode workflow (V2)

Target local version: 2.5.1 (reported by user). Project commands and skills are discovered from .opencode/. No model or provider override; commands use the current session.

| Command | Purpose |
| --- | --- |
| /status | Read-only progress |
| /next | One authorized task |
| /audit [scope] | Audit and document findings |
| /review [scope] | Read-only review |
| /create-plan [scope] | Prepare a plan, no execution |

No project-level permission overrides are configured for now. OpenCode uses its effective default/global settings. AGENTS.md still requires explicit approval for commits, pushes, merges and deployment; these instructions are not technical enforcement. Never use production data or destructive commands without authorization.

Local smoke check: open the repository root with OpenCode, verify commands appear, run /status, verify skill discovery via /skills. Do not test destructive commands against real data. Record results in D00-06. Local command and skill discovery validation pending.

References: https://opencode.ai/docs/commands/ ; https://opencode.ai/docs/skills/ ; https://opencode.ai/docs/permissions/ .
