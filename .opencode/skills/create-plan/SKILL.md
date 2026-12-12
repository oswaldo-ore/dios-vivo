---
name: create-plan
description: Design precise, dependency-aware executable plans with bounded tasks and verification.
---
# Create plan
Read AGENTS.md, requirements, relevant architecture and existing audits/code. Reuse findings; audit uncertain flows before committing to a solution. Identify scope, exclusions, constraints, affected consumers, compatibility, risks and rollback strategy.
Choose a minimal solution and record significant decisions. Divide into ordered phases with stable task IDs, explicit dependencies, concrete allowed scope, expected files, affected flows, complexity, recommended worker profile, parallel eligibility, observable acceptance and required tests. Avoid speculative refactors and duplicated features. A task is parallelizable only if dependencies, write sets and mutable test resources are independent. Unknown scope means serial discovery first.
Use references/PLANNING_CHECKLIST.md and templates/README.md, PHASE.md and HISTORY.md. Save under docs/plans/<kebab-case-name>/; one phase file per phase. Link audits, preserve existing IDs and evidence when revising. Existing plans may be enriched without changing approved scope; do not invent completion.
Present decisions, dependencies, risks and verification for approval. Planning never executes tasks. Completion requires a coherent acyclic dependency graph, bounded tasks, acceptance and explicit approval gates. Execution requires user authorization.
