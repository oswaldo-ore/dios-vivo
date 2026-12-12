# Agent instructions
- Read docs/architecture/ARCHITECTURE.md and active plan index before changes.
- Read only relevant artifact rules via docs/architecture/artifacts/README.md.
- Load .opencode/skills/audit/SKILL.md for audits and .opencode/skills/create-plan/SKILL.md for plans and execution.
- Execute one authorized unchecked task at a time; verify acceptance, tick immediately and record evidence. Leave blocked tasks unchecked.
- Update phase index only after required checks pass. Never claim unexecuted tests passed.
- Read and prepare changes freely within scope; show diff and obtain explicit approval before remote commit/push. Merge and deployment require separate approval.
- Preserve legacy behavior; no broad refactoring. Inspect existing implementations first.
- One Action, Request and DTO per feature; Controllers may have multiple methods, each invoking one Action. Actions use repositories, never direct Model/DB queries.
- Use isolated databases and synthetic fixtures. Never expose secrets.
- Keep documentation concise, in English, and scoped to the task.

- Constructor injection is mandatory for services; documented framework lifecycle exceptions only (queued Job handle injection).
- DTO properties and Request/Resource keys use snake_case; other PHP properties, variables and methods use camelCase. DTOs extend shared BaseDTO and map validated data with ::from().
- Global helpers must be pure; audit existing helpers before adding any.
