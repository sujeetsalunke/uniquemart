# Phase 3: Orders, Optional Artwork, Production & Dispatch — Micro-Level Task Board

> **Implementation Plan:** [planning/PHASE3_IMPLEMENTATION_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/PHASE3_IMPLEMENTATION_PLAN.md)  
> **Milestone:** Milestone 4 (Revenue & Fulfillment Spine)  
> **Status:** COMPLETE (All Waves 1–3, Tasks 3.1–3.11 Done)

---

## Wave 1: Foundation, Sequence Engine & Order Intake

### Task 3.1: Consolidated Order & Production Database Migration
**Files:**
- Create: `database/migrations/2026_12_04_000001_create_order_and_production_tables.php`
- Modify: `app/Console/Commands/VerifySystemIntegrityCommand.php` (add Phase 3 tables to `$requiredTables`)

- [x] **Step 1:** Create migration defining `orders`, `order_items`, `order_artwork_proofs`, `order_production_stages`, `order_dispatches`, and `order_payments` with foreign keys to `companies`, `quotations`, `customers`, `products`, `masters_production_stages`, `masters_vendors`, `masters_warehouses`, `masters_packaging_types`, `masters_dispatch_methods`, `masters_payment_modes`, `masters_bank_accounts`, and `masters_print_positions`.
- [x] **Step 2:** Run `php artisan migrate --force` on real MySQL (`unique_crm`) and verify `php artisan migrate:status` shows zero pending migrations.

---

### Task 3.2: Eloquent Models & Multi-Tenant Scopes
**Files:**
- Create: `app/Models/Order.php`, `app/Models/OrderItem.php`, `app/Models/OrderArtworkProof.php`, `app/Models/OrderProductionStage.php`, `app/Models/OrderDispatch.php`, `app/Models/OrderPayment.php`
- Modify: `app/Models/Company.php`, `app/Models/Customer.php`, `app/Models/Quotation.php`

**Interfaces:**
- Produces: `Order::items()`, `Order::artworkProofs()`, `Order::productionStages()`, `Order::dispatches()`, `Order::payments()`, `Order::customer()`, `Order::quotation()`, `Quotation::order()`

- [x] **Step 1:** Create all 6 models using `App\Traits\TenancyScope` (and `HasAuditAttribution`, `SoftDeletes` on `Order`) with strict `$fillable` and `$casts`.
- [x] **Step 2:** Add inverse relationships on `Company`, `Customer`, and `Quotation`.

---

### Task 3.3: SequenceService Extension & OrderService Core (TDD)
**Files:**
- Modify: `app/Services/SequenceService.php`
- Create: `app/Services/OrderService.php`
- Test: `tests/Feature/Phase3OrderManagementTest.php`

**Interfaces:**
- Produces:
  - `SequenceService::generate($companyId, 'ORD' | 'DC' | 'RCPT')`
  - `OrderService::convertQuotationToOrder(Quotation $quotation, array $data): Order`
  - `OrderService::createDirectOrder(array $data, array $items): Order`
  - `OrderService::updateStatus(Order $order, string $newStatus): Order`

- [x] **Step 1:** Write failing tests in `tests/Feature/Phase3OrderManagementTest.php`:
  - `test_accepted_quotation_converts_to_order_with_atomic_ord_number_and_cloned_items`
  - `test_lead_only_accepted_quotation_auto_converts_lead_to_customer_on_order_creation`
  - `test_duplicate_active_order_conversion_from_same_quotation_is_blocked`
  - `test_unaccepted_quotation_cannot_be_converted_to_order`
  - `test_custom_order_transitions_to_in_production_without_mandatory_artwork`
- [x] **Step 2:** Run `php artisan test --filter=Phase3OrderManagementTest` to confirm expected failure.
- [x] **Step 3:** Extend `SequenceService::resolveMaxExistingSequence()` for `'ORD'`, `'DC'`, `'RCPT'` and implement `OrderService` core methods inside `DB::transaction()` (including `LeadService::convertToCustomer()` fallback when `quotation.customer_id` is null, and duplicate active order guard).
- [x] **Step 4:** Re-run `php artisan test --filter=Phase3OrderManagementTest` and verify PASS.

---

### Task 3.4: OrderController, FormRequest & Wave 1 UI (`Orders/Index`, `Orders/Create`, `Quotations/Show` CTA)
**Files:**
- Create: `app/Http/Requests/StoreOrderRequest.php`
- Create: `app/Http/Controllers/OrderController.php`
- Modify: `routes/web.php`
- Create: `resources/js/Pages/Orders/Index.vue`, `resources/js/Pages/Orders/Create.vue`
- Modify: `resources/js/Pages/Quotations/Show.vue`, `resources/js/Components/AppSidebar.vue`

- [x] **Step 1:** Write feature tests for `GET /orders`, `GET /orders/create`, `POST /orders`, and cross-company tenant isolation on `StoreOrderRequest`.
- [x] **Step 2:** Implement `StoreOrderRequest` (with `company_id`-scoped `Rule::exists()`), `OrderController` (`index`, `create`, `store`, `show`, `updateStatus`), and routes.
- [x] **Step 3:** Build `Orders/Index.vue` (KPI cards + stage tabs), `Orders/Create.vue` (Quotation Converter + Direct PO entry), add **"Convert to Confirmed Order"** button on `Quotations/Show.vue`, and add **Orders & Fulfillment** section to `AppSidebar.vue`.
- [x] **Step 4:** Run Wave 1 5-Step Verification (`migrate:status`, `php artisan test`, `system:verify`, `npm run build`, language audit).

---

## Wave 2: Optional Artwork & Production/Vendor Stage Tracking

### Task 3.5: Optional Artwork & Designs Module (Zero-Friction)
**Files:**
- Modify: `app/Services/OrderService.php` (`addArtworkProof`, `approveArtworkProof`)
- Create: `app/Http/Requests/StoreOrderArtworkRequest.php`
- Create: `app/Http/Controllers/OrderArtworkController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Phase3OrderManagementTest.php`

- [x] **Step 1:** Write failing tests verifying optional file upload (`v1`, `v2` auto-increment) and 1-click client approval (with or without screenshot evidence).
- [x] **Step 2:** Implement `OrderArtworkController` (`store`, `approve`) and `OrderService` artwork helpers.
- [x] **Step 3:** Run `php artisan test --filter=Phase3OrderManagementTest` and verify PASS.

---

### Task 3.6: Production Stages & Job-Work Vendor Tracking
**Files:**
- Modify: `app/Services/OrderService.php` (`initializeProductionStages`, `updateProductionStage`)
- Create: `app/Http/Controllers/OrderProductionController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Phase3OrderManagementTest.php`

- [x] **Step 1:** Write failing test verifying production stage creation from `masters_production_stages`, assignment to a `masters_vendors` record, and completion timestamping.
- [x] **Step 2:** Implement `OrderProductionController` (`store`, `update`) with tenant-scoped validation.
- [x] **Step 3:** Run `php artisan test --filter=Phase3OrderManagementTest` and verify PASS.

---

### Task 3.7: Order 360° Studio UI (`Orders/Show.vue` — Stepper & Tabs 1–3)
**Files:**
- Create: `resources/js/Pages/Orders/Show.vue`

- [x] **Step 1:** Build `Orders/Show.vue` hero banner, visual status stepper (`Confirmed` → `In Production` → `Ready for Dispatch` → `Dispatched` → `Delivered`), and 1-click status transition buttons.
- [x] **Step 2:** Implement **Tab 1: Items & Commercials** (showing `uom` and `print_position_name`), **Tab 2: Artwork & Designs (Optional)**, and **Tab 3: Production & Job-Work Vendors**.
- [x] **Step 3:** Run Wave 2 5-Step Verification (`php artisan test`, `system:verify`, `npm run build`).

---

## Wave 3: Payments Ledger, Delivery Challan PDF & Dispatch Desk

### Task 3.8: Payments Schedule & Receipts Ledger
**Files:**
- Modify: `app/Services/OrderService.php` (`recordPayment`)
- Create: `app/Http/Requests/StoreOrderPaymentRequest.php`
- Create: `app/Http/Controllers/OrderPaymentController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Phase3OrderManagementTest.php`

- [x] **Step 1:** Write failing tests verifying `RCPT/26-27/0001` generation, `paid_amount` / `balance_amount` math, `payment_status` transitions (`pending` → `partial_advance` → `advance_paid` → `fully_paid`), receipt deletion/voiding recalculation, and rejection of `amount <= 0`.
- [x] **Step 2:** Implement `StoreOrderPaymentRequest`, `OrderPaymentController` (`store`, `destroy`), and `OrderService::recordPayment()` + `recalculatePaymentLedger()`.
- [x] **Step 3:** Run tests and verify PASS.

---

### Task 3.9: Dispatch Queue, Delivery Challan Engine & DomPDF
**Files:**
- Modify: `app/Services/OrderService.php` (`createDispatch`, `generateChallanPdf`)
- Create: `app/Http/Requests/StoreOrderDispatchRequest.php`
- Create: `app/Http/Controllers/OrderDispatchController.php`
- Create: `resources/views/orders/challan_pdf.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Phase3OrderManagementTest.php`

- [x] **Step 1:** Write failing tests verifying `DC/26-27/0001` generation, `partial` vs `final` dispatch transitions (`partially_dispatched` vs `dispatched`), courier/tracking persistence, and `%PDF-` DomPDF output.
- [x] **Step 2:** Implement `StoreOrderDispatchRequest`, `OrderDispatchController` (`queue`, `store`, `downloadChallanPdf`, `markDelivered`), and `challan_pdf.blade.php`.
- [x] **Step 3:** Run tests and verify PASS.

---

### Task 3.10: Dispatch Desk UI & Order 360° Tabs 4–5
**Files:**
- Create: `resources/js/Pages/Orders/Dispatch.vue`
- Modify: `resources/js/Pages/Orders/Show.vue` (add **Tab 4: Dispatch & Challans** with pre-dispatch balance warning banner, and **Tab 5: Payments Ledger**)

- [x] **Step 1:** Build `Orders/Dispatch.vue` for warehouse/packing staff (`/orders/dispatch-queue`).
- [x] **Step 2:** Complete Tabs 4 & 5 in `Orders/Show.vue` with Challan PDF download links and Payment Receipt modal.

---

### Task 3.11: Final Phase 3 Verification & Documentation Sync
**Files:**
- Modify: `app/Console/Commands/VerifySystemIntegrityCommand.php` (add `/orders`, `/orders/create`, `/orders/dispatch-queue`, `/orders/{id}` probes)
- Modify: `planning/TASKS.md`, `planning/PROGRESS.md`

- [x] **Step 1:** Run full **5-Step Verification Protocol**:
  1. `php artisan migrate:status` (0 pending on `unique_crm`)
  2. `php artisan test` (100% pass rate)
  3. `php artisan system:verify` (all tables, queries, live HTTP routes, 0 Devanagari)
  4. `npm run build` (0 Vite/Vue errors)
  5. Update `planning/TASKS.md` & `planning/PROGRESS.md`
