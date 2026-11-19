# Engineering Workflow & GSD Execution Guide

- **Workflow Model:** Specification-Driven Development (SDD) via GSD (Get Stuff Done)
- **Lifecycle Phases:** Discovery &rarr; Planning &rarr; Implementation &rarr; Verification &rarr; Documentation

---

## 1. Operating Rhythm

```
┌─────────────────┐      ┌─────────────────┐      ┌─────────────────┐      ┌─────────────────┐
│  Discuss Phase  │ ───> │   Plan Phase    │ ───> │  Execute Phase  │ ───> │   Verify Work   │
│(/gsd-discuss-ph)│      │(/gsd-plan-phase)│      │(/gsd-execute-ph)│      │(/gsd-verify-wrk)│
└─────────────────┘      └─────────────────┘      └─────────────────┘      └─────────────────┘
```

1. **Discuss Phase (`/gsd-discuss-phase <phase_num>`):**
   Clarify any edge cases, gray areas, and UI expectations for the target phase before drafting tasks.
2. **Plan Phase (`/gsd-plan-phase <phase_num>`):**
   Decompose the phase into small, testable tasks with concrete file paths, method signatures, test assertions, and verification steps.
3. **Execute Phase (`/gsd-execute-phase <phase_num>`):**
   Implement code incrementally task-by-task. Maintain TDD red-green-refactor cycle. Commit atomically after each verified task.
4. **Verify Work (`/gsd-verify-work <phase_num>`):**
   Goal-backward verification against the phase's business deliverables and success criteria.

---

## 2. Testing & Quality Checkpoints

Before closing any task or phase:
1. Run target feature test suite:
   ```bash
   php artisan test tests/Feature/TargetTest.php
   ```
2. Verify asset bundle compilation:
   ```bash
   npm run build
   ```
3. Run Pint code style fixer:
   ```bash
   vendor/bin/pint --dirty --format agent
   ```
4. Update `planning/PROGRESS.md` and `planning/TASKS.md`.

