# Development Rules & Operating Constraints

- **Scope:** Repository-wide development and collaboration standards
- **Authority:** Mandatory for all AI and human developers
- **Confidence:** `VERIFIED`

---

## 1. Cardinal Safety Rules

1. **Audit First, Change After Approval:** Never modify application code, dependencies, or database schemas without an explicit approved plan.
2. **Preserve Verified Existing Behavior:** Do not refactor functioning modules unless an approved architectural decision mandates it.
3. **Multi-Tenancy Invariant:** Every query on business data must scope through `company_id`. Never execute raw un-scoped Eloquent or DB queries on business entities.
4. **Secret Safety:** Never commit `.env` or paste live credentials into source files or documentation. Use `.env.example` with placeholder names only.
5. **No Blind Replaces:** When updating documentation or code, preserve existing context and reconcile conflicts explicitly.

---

## 2. Git & Version Control Rules

1. **Commit Discipline:** Make small, atomic, reviewable commits with clear descriptive commit messages.
2. **Branch Strategy:** Work on clean feature branches or direct to `main` as agreed in `.planning/config.json`.
3. **Ignored Directories:** Never un-ignore `_archive/`, `vendor/`, `node_modules/`, or build artifacts.

---

## 3. Database & Migration Rules

1. **Clean Consolidated Migrations:** For fresh development, integrate schema definitions directly into their appropriate chronological migration files; avoid premature patch/remediation migrations.
2. **Soft Deletes on Referenced Data:** Never hard-delete referenced business records (leads with quotations, customers with orders, products in catalogs). Use `SoftDeletes` or active status toggles.
3. **Sequence Concurrency:** Never use `count() + 1` for business document numbering (leads, quotations, orders, customers). Use a dedicated locked sequence counter table.
4. **Financial Year Conventions:** All financial year calculations must strictly follow Indian FY rules (1 April to 31 March).

---

## 4. Testing & Verification Gates

1. **PHPUnit 12 Standard:** All test methods must begin with `test_` or use the `#[PHPUnit\Framework\Attributes\Test]` attribute. Do not use deprecated `@test` docblocks.
2. **RefreshDatabase Isolation:** All feature tests must use `RefreshDatabase` trait and test in SQLite `:memory:` or dedicated test databases.
3. **Verify Before Declaring Done:** Never mark a task as completed without running the test suite and reporting the exact command and output.
4. **Pint Code Formatting:** Run `vendor/bin/pint --dirty --format agent` prior to committing PHP changes.

