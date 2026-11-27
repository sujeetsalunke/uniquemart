# Phase 3 Plan: Order Management & Lean Production Workflow

> **Phase:** Phase 3  
> **Milestone:** Milestone 4  
> **Type:** Core Revenue & Operations Pipeline  
> **Status:** Plan Ready for Execution  

---

## Executive Summary
Implement the complete Order Management, Lean Production Tracking, Artwork Gate, Dispatch Challan, and Payments Ledger system. This bridges the sales proposal engine with factory floor production and final commercial fulfillment.

---

## Work Breakdown: 11 Atomic Micro-Tasks

### Wave 1: Data Architecture & Core Domain (Tasks 1 - 3)
- **Task 1: Consolidated Migration**
  - Create `database/migrations/2026_09_04_000001_create_order_and_production_tables.php`.
  - Build `orders`, `order_items`, `order_artwork_proofs`, `order_dispatches`, and `order_payments` tables with foreign keys and multi-tenant indexes.
- **Task 2: Eloquent Models & Tenancy**
  - Create `app/Models/Order.php`, `OrderItem.php`, `OrderArtworkProof.php`, `OrderDispatch.php`, `OrderPayment.php`.
  - Wire relationships to `Company`, `Customer`, `Quotation`, `User`, `Product`, `CustomizationOption`.
- **Task 3: SequenceService Atomic Numbering**
  - Add `'ORD'`, `'DC'`, and `'RCPT'` sequence generators in `app/Services/SequenceService.php`.

### Wave 2: Business Logic & Hard Gate Services (Tasks 4 - 6)
- **Task 4: OrderService & Quotation Conversion**
  - Create `app/Services/OrderService.php`.
  - Build `convertQuotationToOrder()` with item snapshotting, PO capture, and stage template selection.
- **Task 5: Mandatory Customer Artwork Approval Gate (Hard Gate)**
  - Implement proof upload, version tracking, and client approval validation.
  - Implement hard gate logic blocking custom orders from moving to `in_production` without approval evidence.
- **Task 6: Payments Ledger & Dispatch Challan Services**
  - Implement `recordPayment()` with automatic outstanding balance recalculation and payment status updates.
  - Implement `createDispatch()` with atomic `DC/26-27/0001` challan generation and pre-dispatch payment safety check.

### Wave 3: API Controllers & Routes (Task 7)
- **Task 7: Backend Controllers & RESTful Endpoints**
  - Create `OrderController`, `OrderArtworkController`, `OrderDispatchController`, `OrderPaymentController`.
  - Register all endpoints in `routes/web.php` with authorization and validation.

### Wave 4: Frontend User Experience (Tasks 8 - 10)
- **Task 8: Orders Pipeline & Creation Studio**
  - Create `resources/js/Pages/Orders/Index.vue` with metrics cards, stage tabs, and search.
  - Create `resources/js/Pages/Orders/Create.vue` with quotation converter and PO upload.
  - Add "Convert to Order ➔" button on `resources/js/Pages/Quotations/Show.vue`.
- **Task 9: Order 360° Studio & Visual Production Stepper**
  - Create `resources/js/Pages/Orders/Show.vue` with visual stepper and 4 interactive tabs (Items, Artwork Gate, Dispatch, Payments).
- **Task 10: Dedicated Dispatch Desk & Navigation**
  - Create `resources/js/Pages/Orders/Dispatch.vue` packaging desk for warehouse team.
  - Update `resources/js/Components/AppSidebar.vue` with Orders & Dispatch links.

### Wave 5: Quality Assurance & Verification (Task 11)
- **Task 11: Automated Test Suite & Visual Verification**
  - Create `tests/Feature/Phase3OrderManagementTest.php` with 5+ comprehensive test cases.
  - Verify `php artisan test` (100% pass rate).
  - Verify `npm run build` (clean Vite asset generation).
  - Capture Chrome headless screenshots for all 4 new screens.

---

## Verification Criteria
- [ ] Concurrency-safe atomic generation of `ORD/26-27/0001`, `DC/26-27/0001`, `RCPT/26-27/0001`.
- [ ] Custom orders strictly blocked from `in_production` until artwork proof approval is logged.
- [ ] Real-time math for order subtotal, customization fees, GST breakdown, paid amount, and outstanding balance.
- [ ] 100% adherence to Option 1 Clean Light theme.
