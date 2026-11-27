# Task Board

# Prioritized Task Backlog

## Rules

- Every task has an ID, owner/agent, priority, acceptance criteria and status.
- Keep tasks small enough to implement and verify independently.
- Do not mark complete without evidence.
- **Status:** Backlog ready for Phase 0 stabilization & implementation kickoff
- **Standard:** Atomic, test-driven tasks with explicit acceptance criteria

## Backlog

### [TASK-001] Task title

- Status: `Backlog`
- Priority: `High / Medium / Low`
- Scope:
- Acceptance criteria:
    - [ ]
- Dependencies:
- Risks:
- Verification:

---

## In progress

- None

## Phase 0: Stabilization & Foundation Hardening

## Done

- None

### [TASK-001] Atomic Sequence Generator & FY Calculation Engine

- **Priority:** High
- **Files to create/modify:**
    - Create: `database/migrations/xxxx_create_sequence_counters_table.php`
    - Create: `app/Services/SequenceService.php`
    - Modify: `app/Services/LeadService.php`, `app/Services/QuotationService.php`
    - Test: `tests/Unit/SequenceServiceTest.php`
- **Acceptance Criteria:**
    - [ ] `sequence_counters` table tracks prefix, FY, and atomic sequence with row lock.
    - [ ] Indian Financial Year correctly calculated (April 1 to March 31).
    - [ ] Concurrent tests verify no duplicate numbering under stress.

### [TASK-002] Fix Route Model Binding & Lead Detail View

- **Priority:** High
- **Files to modify:**
    - Modify: `routes/web.php` (`/leads/{lead}`)
    - Modify: `app/Http/Controllers/LeadController.php`
    - Test: `tests/Feature/LeadDetailTest.php`
- **Acceptance Criteria:**
    - [ ] Visiting `/leads/{lead}` successfully loads the lead model with relationships (owner, source, status, followups, activities).
    - [ ] Non-existent lead returns 404.

### [TASK-003] PHPUnit 12 Test Suite Remediation & Formatter

- **Priority:** Medium
- **Files to modify:**
    - Modify: `tests/Feature/Phase0Test.php` (prefix methods with `test_`)
    - Run: `vendor/bin/pint --dirty --format agent`
- **Acceptance Criteria:**
    - [ ] All test methods in `Phase0Test.php` execute under PHPUnit 12.
    - [ ] `php artisan test` reports 100% pass rate.
    - [ ] Pint formatting clean.

### [TASK-004] Dual Quotation Approval Engine Split

- **Priority:** High
- **Files to modify:**
    - Modify: `database/migrations/xxxx_create_product_and_quotation_tables.php` (or consolidation)
    - Modify: `app/Models/Quotation.php`
    - Modify: `app/Services/QuotationService.php`
    - Test: `tests/Feature/QuotationApprovalTest.php`
- **Acceptance Criteria:**
    - [ ] `internal_approval_status` (`not_required`, `pending`, `approved`, `rejected`) tracks discount sign-off.
    - [ ] `customer_acceptance` (`draft`, `sent`, `viewed`, `accepted`, `rejected`, `expired`) tracks client sign-off.
    - [ ] Order conversion blocked unless both internal approval and customer acceptance are complete.

---

## Phase 1 & 2: Sales & Quotation Completion

### [TASK-005] Lead Merge Quotation Reassignment & Soft Delete

- **Priority:** High
- **Acceptance Criteria:**
    - [ ] Lead merge reassigns follow-ups, notes, activities, and quotations to primary lead.
    - [ ] Secondary lead is soft deleted with status `merged`.

### [TASK-006] Quotation DomPDF Generation & Shareable Link

- **Priority:** High
- **Acceptance Criteria:**
    - [ ] Customer-facing PDF matches corporate brand template with GST breakdown.
    - [ ] Unique public acceptance token renders client view with Accept / Reject buttons.

---

## Phase 3: Order Management & Production Workflow (Active Track)

> **Detailed Micro-Task Plan:** See [planning/PHASE3_TASKS.md](file:///Users/sujeetsalunke/Sites/unique/planning/PHASE3_TASKS.md)

### [TASK-007] Order Schema & State Machine
- **Priority:** High
- **Status:** Ready for Execution
- **Acceptance Criteria:**
    - [ ] `orders` and `order_items` tables created with full financial, PO, and delivery fields.
    - [ ] Orders created from approved quotations with PO reference and atomic `ORD/26-27/0001` sequence.
    - [ ] Stage templates (Stock Item vs Custom Order) supported.

### [TASK-008] Mandatory Customer Artwork Approval Gate (Hard Gate)
- **Priority:** High
- **Status:** Ready for Execution
- **Acceptance Criteria:**
    - [ ] Designer uploads artwork proof mockups with placement notes.
    - [ ] Customer confirmation evidence recorded before order can transition to "In Production".
    - [ ] Hard gate blocks production transition for custom merchandise until client sign-off is verified.

### [TASK-009] Dispatch Queue & Delivery Challan Engine
- **Priority:** High
- **Status:** Ready for Execution
- **Acceptance Criteria:**
    - [ ] Ready for Dispatch queue generates packing check and dispatch challans (`DC/26-27/0001`).
    - [ ] Courier tracking integration (`masters_dispatch_methods`) with consignment number.

### [TASK-010] Payment Schedule & Receipts Ledger
- **Priority:** High
- **Status:** Ready for Execution
- **Acceptance Criteria:**
    - [ ] Payment schedule (Advance % / Balance %) and payment receipts recorded with UTR number.
    - [ ] Live outstanding balance and payment status calculation.
    - [ ] Pre-dispatch payment safety check.
