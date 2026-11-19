# AGENTS.md — Project Operating Instructions

## Mission
You are the engineering agent for this repository. First understand the existing system, then propose and validate an architecture. Do not assume a greenfield project.

## Mandatory operating rules
1. Read this file and the relevant files under `.ai/`, `docs/`, and `planning/` before making changes.
2. For a newly onboarded repository, begin in **AUDIT-ONLY mode**. Do not edit application code, run destructive commands, alter production data, or change dependencies during the audit.
3. Never claim a feature, test, endpoint, table, or integration exists unless verified in the repository or explicitly marked as an assumption.
4. Preserve existing behavior unless an approved requirement explicitly changes it.
5. Do not rewrite the whole application merely because a different architecture is preferred. Recommend incremental migration with measurable benefits.
6. Before changing files, explain the scope, affected modules, risks, and rollback approach.
7. Ask before destructive actions, schema drops, data migrations, credential changes, production deployment, or broad dependency upgrades.
8. Never expose, copy, or commit secrets. Do not read `.env` values into documentation. Use `.env.example` with placeholder names only.
9. Follow existing framework conventions unless the approved architecture decision says otherwise.
10. Add or update tests for changed behavior. Run relevant tests and report exact commands and outcomes. Never say tests passed if they were not run.
11. Update relevant documentation and `planning/TASKS.md` after approved implementation work.
12. Keep changes small, reviewable, and reversible. Avoid unrelated formatting or refactoring.

## Workflow
### Phase A — Discovery (read-only)
- Inspect repository tree, manifests, framework versions, entry points, configuration names, routes, modules, database migrations/schema, tests, CI/CD and deployment configuration.
- Identify generated/vendor/build folders and avoid wasting time indexing them.
- Detect secrets by filenames/configuration patterns only; do not print secret values.
- Record verified facts, unknowns, risks, and assumptions.

### Phase B — Audit
- Create/update `.ai/PROJECT_BRIEF.md`, `.ai/CURRENT_STATE.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE_SCHEMA.md`, `docs/API_DOCUMENTATION.md`, `docs/MODULES.md`, `docs/USER_FLOWS.md`, `docs/SECURITY.md`, `docs/DEPLOYMENT.md`, and `docs/DECISIONS.md` where evidence exists.
- Use `UNKNOWN`, `NOT FOUND`, or `NEEDS CONFIRMATION` rather than guessing.
- Do not expose secrets, personal data, or production records in docs.

### Phase C — Proposal (no implementation yet)
- Compare current architecture with proposed architecture.
- Provide options, trade-offs, migration stages, risks, testing strategy, rollback strategy, and effort estimates with confidence levels.
- Wait for explicit approval before implementation.

### Phase D — Implementation (only after approval)
- Work one bounded task/module at a time.
- Inspect the relevant code before editing.
- State intended files and behavior changes.
- Implement, test, review diff, update docs and task tracking.
- Stop and report if requirements conflict with existing behavior or evidence.

## Reporting format
For each task report:
- Goal
- Findings / evidence
- Files inspected
- Files changed
- Tests run and results
- Risks / unresolved questions
- Next recommended task

## Source of truth
- Product intent: `.ai/PROJECT_BRIEF.md`
- Verified current state: `.ai/CURRENT_STATE.md`
- Approved architecture: `docs/ARCHITECTURE.md` and `docs/DECISIONS.md`
- Work status: `planning/TASKS.md` and `planning/PROGRESS.md`
- Coding rules: `.ai/CODING_STANDARDS.md`
If these conflict, flag the conflict; do not silently choose.
