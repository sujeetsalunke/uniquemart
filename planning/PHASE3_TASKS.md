# Phase 3: Order Management & Lean Production Workflow — Micro-Level Task Board

> **Milestone:** Milestone 4 (Revenue & Fulfillment Spine)  
> **Status:** Plan Ready for Execution  
> **Standard:** Atomic, Test-Driven Tasks with Verification Criteria  

---

## Task Dependency Graph

```mermaid
flowchart TD
    T01["Task 3.1: Database Schema & Migrations<br/>(orders, order_items, artworks, dispatches, payments)"] --> T02["Task 3.2: Eloquent Models & Tenancy<br/>(Order, OrderItem, ArtworkProof, Dispatch, Payment)"]
    T02 --> T03["Task 3.3: SequenceService & OrderService Core<br/>(ORD/DC/RCPT Atomic Sequences, Quotation Conversion)"]
    T03 --> T04["Task 3.4: Mandatory Artwork Approval Gate<br/>(Hard Gate Rule, Upload, Customer Evidence)"]
    T03 --> T05["Task 3.5: Payments Schedule & Ledger Service<br/>(Advance/Balance, UTR, Real-time Outstanding Math)"]
    T03 --> T06["Task 3.6: Dispatch Queue & Challan Engine<br/>(DC Numbering, Courier Tracking, Packing Check)"]
    T04 & T05 & T06 --> T07["Task 3.7: Controllers & RESTful Routes<br/>(OrderController, DispatchController, PaymentController)"]
    T07 --> T08["Task 3.8: UI Orders Pipeline & Create Studio<br/>(Orders/Index.vue, Orders/Create.vue, Quote-to-Order CTA)"]
    T07 --> T09["Task 3.9: UI Order 360° Dashboard & Stepper<br/>(Orders/Show.vue, Visual Stepper, Artwork/Dispatch/Payment Tabs)"]
    T07 --> T10["Task 3.10: UI Dedicated Dispatch Packaging Desk<br/>(Orders/Dispatch.vue, AppSidebar Navigation Link)"]
    T08 & T09 & T10 --> T11["Task 3.11: Comprehensive Test Suite & Visual Verification<br/>(PHPUnit 12, Chrome Headless Screenshots, E2E Verification)"]
```

---

## Micro-Level Tasks

### [TASK-3.1] Database Schema & Consolidated Migration
- **Priority:** High (Foundation)
- **Files to Create:**
  - `database/migrations/2026_09_04_000001_create_order_and_production_tables.php`
- **Scope:**
  - Create `orders` table (multi-tenant `company_id`, `quotation_id`, `customer_id`, `order_number`, `po_number`, `po_date`, `po_document_path`, `order_type`, `status`, `target_dispatch_date`, `is_igst`, subtotal, customization, discount, tax breakdown, total, paid, balance, payment status, delivery address, timestamps).
  - Create `order_items` table (order line items snapshot, quantities, pricing, customization setup & unit cost, GST rates, totals).
  - Create `order_artwork_proofs` table (designer upload, version number, placement notes, proof file path, status, client approval evidence screenshot, approved timestamp).
  - Create `order_dispatches` table (challan number `DC/26-27/0001`, dispatch date, courier selection from `masters_dispatch_methods`, tracking number, box count, weight).
  - Create `order_payments` table (receipt number `RCPT/26-27/0001`, payment type `advance`/`balance`, amount, payment date, payment mode from `masters_payment_modes`, UTR transaction ID, receipt document).
- **Verification:**
  - `php artisan migrate:status` shows new migration executed.
  - Foreign keys and indexes verified against MySQL 8.0.

---

### [TASK-3.2] Eloquent Models, Relationships & Tenancy Scopes
- **Priority:** High
- **Files to Create:**
  - `app/Models/Order.php`
  - `app/Models/OrderItem.php`
  - `app/Models/OrderArtworkProof.php`
  - `app/Models/OrderDispatch.php`
  - `app/Models/OrderPayment.php`
- **Files to Modify:**
  - `app/Models/Company.php` (hasMany orders)
  - `app/Models/Customer.php` (hasMany orders)
  - `app/Models/Quotation.php` (hasOne order)
- **Scope:**
  - Apply `TenancyScope`, `HasAuditAttribution`, and `SoftDeletes` on `Order`.
  - Define all relationships (`items`, `artworkProofs`, `dispatches`, `payments`, `customer`, `quotation`, `createdBy`).
  - Cast dates, decimals, booleans, and enum statuses.
- **Verification:**
  - Model relationship tests passing in tinker / PHPUnit.

---

### [TASK-3.3] SequenceService Extension & OrderService Core
- **Priority:** High
- **Files to Modify:**
  - `app/Services/SequenceService.php` (Support `ORD`, `DC`, and `RCPT` prefixes)
- **Files to Create:**
  - `app/Services/OrderService.php`
- **Scope:**
  - Atomic sequence generation for `ORD/26-27/0001`, `DC/26-27/0001`, and `RCPT/26-27/0001`.
  - Quotation-to-Order conversion method: clones quotation line items into `order_items`, captures PO details, sets initial status (`confirmed` for stock items, `artwork_pending` for custom merchandise).
- **Verification:**
  - Unit test verifying atomic numbering under concurrent transactions.

---

### [TASK-3.4] Mandatory Customer Artwork Approval Gate (Hard Gate)
- **Priority:** High
- **Files to Modify:**
  - `app/Services/OrderService.php`
- **Scope:**
  - Designer proof upload handler with placement instructions.
  - Hard Gate rule in `OrderService::transitionToInProduction()`:
    - If `order_type === 'custom'`, throws validation exception / returns error if no approved artwork proof exists with client evidence.
    - If approved, records audit log and advances status to `in_production`.
- **Verification:**
  - Automated feature test verifying unapproved custom order cannot transition to `in_production`.

---

### [TASK-3.5] Payments Schedule & Ledger Service
- **Priority:** High
- **Files to Modify:**
  - `app/Services/OrderService.php`
- **Scope:**
  - Record payment receipt (Advance vs Balance) with payment mode and UTR number.
  - Recalculate `paid_amount`, `balance_amount`, and update `payment_status` (`pending` -> `partial_advance` -> `advance_paid` -> `fully_paid`).
  - Dispatch safety check: returns warning if order is ready for dispatch but balance remains unpaid.
- **Verification:**
  - Automated math test for payment receipts and outstanding balance updates.

---

### [TASK-3.6] Dispatch Queue & Delivery Challan Engine
- **Priority:** High
- **Files to Modify:**
  - `app/Services/OrderService.php`
- **Scope:**
  - Generate official Delivery Challan with atomic number (`DC/26-27/0001`).
  - Record courier method, tracking consignment number, box count, and recipient details.
  - Transition order status to `dispatched` with timestamp.
- **Verification:**
  - Feature test verifying challan creation and order dispatch transition.

---

### [TASK-3.7] Backend Controllers & RESTful Routes
- **Priority:** High
- **Files to Create:**
  - `app/Http/Controllers/OrderController.php`
  - `app/Http/Controllers/OrderDispatchController.php`
  - `app/Http/Controllers/OrderPaymentController.php`
  - `app/Http/Controllers/OrderArtworkController.php`
- **Files to Modify:**
  - `routes/web.php`
- **Scope:**
  - Register all RESTful endpoints:
    - `GET /orders`, `POST /orders`, `GET /orders/create`, `GET /orders/{id}`, `POST /orders/{id}/status`
    - `POST /orders/{id}/artworks`, `POST /orders/{id}/artworks/{artworkId}/approve`
    - `POST /orders/{id}/dispatches`, `GET /orders/dispatch-queue`
    - `POST /orders/{id}/payments`
- **Verification:**
  - `php artisan route:list --path=orders` verifies 100% route registration.

---

### [TASK-3.8] UI Orders Pipeline & Create Studio
- **Priority:** High
- **Files to Create:**
  - `resources/js/Pages/Orders/Index.vue`
  - `resources/js/Pages/Orders/Create.vue`
- **Files to Modify:**
  - `resources/js/Pages/Quotations/Show.vue` (Prominent "Convert to Confirmed Order ➔" CTA)
- **Scope:**
  - `Orders/Index.vue`: Orders data table with metrics cards, stage tabs, and search.
  - `Orders/Create.vue`: Quote-to-Order converter and direct order creator with PO upload, stage template selector (Stock vs Custom), and delivery address.
  - Adherence to Option 1 Clean Light theme.
- **Verification:**
  - Vite compilation passes, responsive layouts verified in Chrome.

---

### [TASK-3.9] UI Order 360° Studio & Visual Production Stepper
- **Priority:** High
- **Files to Create:**
  - `resources/js/Pages/Orders/Show.vue`
- **Scope:**
  - Visual 5-stage production stepper with timestamps.
  - 4 Interactive tabs:
    - Tab 1: Line Items & Commercial Breakdown.
    - Tab 2: Mandatory Artwork Proof Gate with mockup upload and client approval modal.
    - Tab 3: Dispatch Challans & Courier Tracking.
    - Tab 4: Payments Schedule, UTR Receipts, and Live Balance Math.
- **Verification:**
  - Visual check in Chrome with Option 1 light theme.

---

### [TASK-3.10] UI Dedicated Dispatch Packaging Desk & Navigation
- **Priority:** Medium
- **Files to Create:**
  - `resources/js/Pages/Orders/Dispatch.vue`
- **Files to Modify:**
  - `resources/js/Components/AppSidebar.vue` (Add Orders & Production section)
- **Scope:**
  - Focused packaging desk for dispatch team with 1-click challan creation.
  - Sidebar updated with `Orders Pipeline` and `Dispatch Queue` links.
- **Verification:**
  - Sidebar links and dispatch desk load with HTTP 200 OK.

---

### [TASK-3.11] Comprehensive Automated Test Suite & Visual Verification
- **Priority:** High (Final Verification Gate)
- **Files to Create:**
  - `tests/Feature/Phase3OrderManagementTest.php`
- **Scope:**
  - Automated tests covering quotation conversion, artwork gate block/pass, payment receipts, and dispatch challans.
  - Run `php artisan test` (verify all new tests pass alongside existing 22 tests).
  - Capture Chrome headless screenshots of `/orders`, `/orders/create`, `/orders/{id}`, and `/orders/dispatch-queue`.
- **Verification:**
  - 100% green test suite, zero compile errors, visual screenshots archived.
