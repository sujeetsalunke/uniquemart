# Bug and Issue Register

| ID | Summary | Severity | Reproduction / Location | Expected | Actual | Status |
|---|---|---|---|---|---|---|
| **BUG-001** | Route model binding mismatch in `LeadController::show` | High | `routes/web.php:68` uses `{id}`, `LeadController.php:32` has `Lead $lead` | Route should bind `{lead}` or controller should look up `$id` | An unpopulated, empty `Lead` instance is injected, causing blank page or errors | Open |
| **BUG-002** | Race condition & FY calendar error in sequence numbering | High | `QuotationService.php:26`, `LeadService.php:25` | Atomic increment via sequence table with April-March Indian FY | `count() + 1` produces duplicate numbers under concurrency; `date('y')` uses calendar year | Open |
| **BUG-003** | Conflation of internal discount approval with customer acceptance | High | `app/Models/Quotation.php:28` | Independent `internal_approval_status` and `customer_acceptance` | Single enum wrongly blocks order conversion and cannot record customer WhatsApp sign-off | Open |
| **BUG-004** | PHPUnit 12 skips tests with `@test` docblock annotations | Medium | `tests/Feature/Phase0Test.php:45,52,64` | Test methods run and assert | PHPUnit 12 skips methods without `test_` prefix or `#[Test]` attribute | Open |
| **BUG-005** | Lead merge does not reassign linked quotations | High | `app/Services/LeadService.php:103-122` | Quotations reassigned to primary lead before secondary deletion | Linked quotations are left orphaned or fail foreign key constraints | Open |
| **BUG-006** | Patch migration debt in `fix_phase0_1_schema_gaps.php` | Medium | `database/migrations/2026_09_03_000001_fix_phase0_1_schema_gaps.php` | Core columns integrated into primary migrations | Patch migration runs `ALTER TABLE` on tables created in earlier migrations | Open |
