# OpenCode workflow (V2)

Target local version: 2.5.1 (reported by user). Project commands and skills are discovered from .opencode/. No model or provider override; commands use the current session.

| Command | Purpose |
| --- | --- |
| /status | Read-only progress |
| /next | One authorized task |
| /audit [scope] | Audit and document findings |
| /review [scope] | Read-only review |
| /create-plan [scope] | Prepare a plan, no execution |

Permissions in opencode.jsonc use V2 ordered rules. Routine Git inspection and local skills are allowed; edits, other shell commands and external directories ask. Direct pushes and selected destructive commands are denied. Perform approved pushes manually. These rules are not a sandbox: aliases, other tools, user/agent overrides and alternate command forms require caution. Never approve production operations. Commands contain no shell interpolation blocks.

Local smoke check: open the repository root with OpenCode, verify commands appear, run /status, verify skill discovery via /skills, confirm an ordinary edit/shell operation prompts when appropriate. Do not test destructive commands against real data. Record results in D00-06. Configuration is based on official V2 docs; local validation pending.

References: https://opencode.ai/docs/commands/ ; https://opencode.ai/docs/skills/ ; https://opencode.ai/docs/permissions/ .
