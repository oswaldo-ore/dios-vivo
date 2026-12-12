---
name: atomic-commits
description: Organizes, validates, and creates small, independent, reversible Git commits across any project, language, framework, or architecture. Use after implementation tasks have been reviewed and accepted.
---

# Atomic Commits

## 1. Purpose

Create small, coherent, verifiable, and reversible commits that represent logical units of change.

This skill must work across any Git repository, regardless of programming language, framework, architecture, or development platform.

Its purpose is to maintain a clean and understandable Git history while making it easier to:

- Review changes.
- Identify when a defect was introduced.
- Revert specific changes safely.
- Associate commits with implementation tasks and plans.
- Facilitate code reviews.
- Maintain traceability across work performed by multiple agents.

## 2. Core Principles

### 2.1 Atomicity

Each commit must represent one logical unit of change.

A commit may contain multiple files when they all contribute to the same feature, fix, or technical change.

Do not create one commit per file or combine unrelated features merely to reduce the number of commits.

### 2.2 Independence

Each commit should have a clearly identifiable purpose and maintain consistency with the repository state.

Whenever technically possible, it should be independently reversible without affecting unrelated functionality.

When changes depend on each other, preserve the necessary commit order.

### 2.3 Traceability

When an implementation plan exists, associate each commit with:

- Task identifier.
- Phase identifier.
- Change description.
- Validation results.
- Commit SHA.

### 2.4 Integrity

Never modify, discard, or include changes belonging to other agents or developers without authorization.

The existence of changes in the working tree does not mean they are ready to be committed.

## 3. When to Use This Skill

Use this skill when:

- An implementation task has been completed and accepted.
- Multiple independent changes have accumulated.
- A plan phase has been completed.
- Changes need to be organized before review.
- Local commits need to be prepared.
- Changes need to be organized into new commits without rewriting existing history.

Do not invoke automatically while implementation is incomplete.

## 4. Mandatory Workflow

### Step 1. Inspect the Repository

Inspect:

- Current branch.
- Git working tree status.
- Recent commits.
- Modified files.
- Untracked and deleted files.
- Staged and unstaged changes.
- Differences between HEAD and the working tree.

Reference commands:

```bash
git status --short
git branch --show-current
git log -5 --oneline
git diff --stat
git diff --cached --stat
git diff --check
```

Never assume all existing changes belong to the current task.

### Step 2. Classify Changes

Inspect diffs and group changes by responsibility.

Suggested categories:

- Features.
- Bug fixes.
- Tests.
- Documentation.
- Configuration.
- Dependencies.
- Infrastructure.
- Database migrations.
- Authorized refactoring.

These categories are guidelines, not rigid classifications.

Grouping must reflect the actual technical purpose of each change.

### Step 3. Identify Atomic Units

Prepare a proposed commit grouping.

Each group must specify:

- Purpose.
- Included files.
- Reason for grouping.
- Dependencies on other groups.
- Required validations.
- Proposed commit message.

Rules:

1. Do not mix unrelated features.
2. Do not separate files that must change together to preserve consistency.
3. Do not mix unrelated documentation with implementation.
4. Do not combine accepted and incomplete changes.
5. Do not create artificially small commits that make the implementation difficult to understand.
6. Never include changes outside the authorized scope.

### Step 4. Check Dependencies

Before creating commits, determine their correct order.

Example:

```text
Commit A: Add contract
Commit B: Implement service
Commit C: Integrate controller
Commit D: Add tests
```

If changes depend on each other, determine whether they should be grouped together or whether they can remain separate without creating inconsistent intermediate states.

Prefer commits that represent technically coherent repository states.

### Step 5. Validate Each Group

Before creating each commit:

- Inspect all included files.
- Review the complete diff.
- Confirm that unrelated changes are excluded.
- Run relevant tests when applicable.
- Check formatting and whitespace.
- Verify that no secrets are included.

Do not repeat full test suites unnecessarily when valid evidence already exists and the changes have not invalidated it.

If validation fails, do not report the commit as fully verified.

### Step 6. Prepare Staging

Always use selective staging.

Prefer:

```bash
git add path/to/file
```

To stage individual changes within a file:

```bash
git add -p path/to/file
```

Never automatically use:

```bash
git add .
git add -A
```

when unrelated, temporary, or unclassified changes exist.

Always inspect:

```bash
git diff --cached
git diff --cached --check
git status --short
```

### Step 7. Create the Commit

Use Conventional Commits.

Format:

```text
<type>(<scope>): <description>
```

Allowed types:

- feat: new functionality.
- fix: bug fixes.
- test: tests.
- docs: documentation.
- refactor: internal restructuring without functional changes.
- perf: performance improvements.
- build: dependencies and build tools.
- ci: continuous integration.
- chore: maintenance.
- style: formatting without functional changes.

Examples:

```text
feat(auth): add token expiration support
fix(reports): preserve PDF date formatting
test(finance): cover monthly closure rollback
docs(architecture): document repository boundaries
build(deps): upgrade framework dependencies
```

Messages must be concise, specific, and describe the actual purpose of the change.

Never use generic messages such as:

```text
updates
changes
fixes
final commit
misc
```

### Step 8. Verify the Commit

After each commit:

```bash
git show --stat --oneline HEAD
git status --short
```

Record the full SHA and verify that the committed content matches the approved group.

Continue with the next group while respecting dependencies.

### Step 9. Record Results

When an implementation plan exists:

- Record the commit SHA.
- Associate it with the relevant tasks.
- Record executed validations.
- Update the execution history.
- Do not mark a task complete merely because a commit was created.

A commit does not equal functional acceptance.

## 5. Security and Work Protection

### 5.1 Sensitive Files

Never include:

- Real `.env` files.
- Passwords.
- Tokens.
- Private keys.
- Credentials.
- Private certificates.
- Database dumps containing sensitive information.
- Temporary files containing secrets.

Inspect new files, ignored files, and local configuration changes for accidental secret exposure.

### 5.2 Unrelated Changes

If changes outside the current scope exist:

- Leave them untouched.
- Do not stage them.
- Do not delete them.
- Do not overwrite them.
- Do not automatically clean them up.

### 5.3 Destructive Operations

Never execute the following without explicit authorization:

```bash
git reset --hard
git clean -fd
git checkout -- .
git restore .
git push --force
```

Do not rewrite existing commits using amend or rebase without authorization.

### 5.4 Hooks and Validations

Respect repository-configured Git hooks.

Never use `--no-verify` to hide errors or bypass required checks.

If a hook fails, identify the cause and fix it when within the authorized scope.

## 6. Agent Integration

### Workers

Subagents implement changes and report their results.

They must not create commits independently when the orchestrator manages repository history.

They must report:

- Modified files.
- New files.
- Deleted files.
- Executed tests.
- Relevant decisions.
- Task status.

### Orchestrator

The orchestrator is responsible for:

- Reviewing implementations.
- Accepting tasks.
- Confirming file ownership.
- Requesting commit creation.
- Reviewing staging.
- Verifying commits.
- Recording commit SHAs.

### Atomic Commits

This skill organizes accepted changes and creates commits according to the rules above.

It must not independently accept implementations or decide that a task is complete.

## 7. Authorization Rules

Local commit creation is permitted when explicitly authorized by the user or by an execution instruction that includes this operation.

Authorization to create local commits does not imply authorization to:

- Push changes.
- Create remote branches.
- Open Pull Requests.
- Merge branches.
- Publish releases.
- Deploy applications.

These operations require separate authorization.

If the user has authorized commits for a phase or plan, respect that scope without requesting confirmation for every atomic commit.

## 8. Multiple Commits Within One Task

A task may produce multiple commits when it contains independent logical changes.

Example:

```text
D03-04: Compatibility adaptations

feat(cors): use framework native middleware
fix(dates): preserve Spanish date formatting
test(auth): cover token expiration
```

Do not force one commit per task.

Likewise, do not create multiple commits when the changes are technically inseparable.

## 9. Commits Across Migration Phases

When a plan contains multiple migration stages, preserve their separation.

Example:

```text
Laravel 8 → Laravel 12
    build(deps): upgrade dependencies for Laravel 12
    fix(cors): migrate to native middleware
    feat(auth): add token expiration support
    test(upgrade): preserve legacy regression coverage

Laravel 12 → Laravel 13
    build(deps): upgrade dependencies for Laravel 13
    fix(framework): adapt Laravel 13 compatibility
    test(upgrade): validate Laravel 13 regression suite
```

These messages are examples. Actual commits must reflect changes that were implemented and verified.

## 10. Recovery and Continuity

When a session is interrupted:

1. Inspect Git status.
2. Identify existing commits.
3. Check the execution plan history.
4. Identify pending changes.
5. Never duplicate existing commits.
6. Do not assume staged changes have been accepted.
7. Continue from the first pending group.

Never create duplicate commits because the existing history was not inspected.

## 11. Completion Criteria

The operation is complete when:

- All authorized groups have been processed.
- Every commit has a clear purpose.
- Included changes match their intended scope.
- No secrets or unrelated files were included.
- Commit SHAs have been recorded.
- The final Git status has been documented.
- Excluded changes remain untouched.

## 12. Delivery Report

Use a concise report:

```text
Atomic Commits — Result

Created commits:
- <SHA> feat(auth): add token expiration support
- <SHA> fix(cors): use framework native middleware
- <SHA> test(auth): cover token expiration

Validations:
- Tests: PASS
- Diff check: PASS
- Hooks: PASS

Pending files:
- <file and reason>

Git status:
- Clean working tree / pending changes.

Push:
- Not performed.
```

Do not generate lengthy reports or repeat information already recorded in the execution plan history.
