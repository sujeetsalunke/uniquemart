# Phase 3: Orders, Optional Artwork, Production & Dispatch — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `executing-plans` or `subagent-driven-development` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a zero-friction, multi-tenant **Order-to-Cash, Production Tracking, Delivery Challan & Payments Ledger Engine** that converts accepted quotations (or direct POs) into confirmed orders (`ORD/26-27/0001`), supports **optional** artwork proof storage, tracks production/job-work stages via Unified Masters, generates branded Delivery Challan PDFs (`DC/26-27/0001`), and reconciles customer payments (`RCPT/26-27/0001`).

**Architecture:** Thin Laravel controllers validate inputs via dedicated `FormRequest` classes and delegate all transactional business logic to `OrderService`. All models enforce multi-tenant isolation using `TenancyScope`, atomic document numbering via `SequenceService` (`ORD`, `DC`, `RCPT`), and clean Inertia.js + Vue 3 (Option 1 Clean Light Theme) interfaces.

**Tech Stack:** Laravel 12, PHP 8.3+, MySQL 8.0 (`unique_crm`), Inertia.js, Vue 3 (`<script setup>`), Tailwind CSS v4, DomPDF (`barryvdh/laravel-dompdf`), PHPUnit 12.

---

## Global Constraints

- **Zero Marathi in Software:** 100% clean, professional English in all migrations, models, controllers, requests, routes, Blade/DomPDF views, Vue templates, and validation messages.
- **Multi-Tenant Isolation:** Every Phase 3 table includes `company_id` and every model uses `App\Traits\TenancyScope`. All `Rule::exists()` validations must scope by `company_id`.
- **Optional & Zero-Friction Artwork:** Artwork proof upload and client approval are **strictly optional**. An order must NEVER be blocked from moving to `in_production` or `ready_for_dispatch` due to missing artwork proofs. A soft `require_artwork_approval` boolean flag (default `false`) may display an informational badge only.
- **Laravel Expert Standards:** Thin controllers, business logic in `OrderService` wrapped in `DB::transaction()`, dedicated `FormRequest` validation, eager-loading to prevent N+1 queries.
- **Mandatory 5-Step Verification Protocol:** Every wave must pass: (1) Real MySQL `migrate --force`, (2) `php artisan test`, (3) `php artisan system:verify`, (4) `npm run build`, (5) Zero Devanagari check.

## Review Focus (Edge Cases & Failure Modes)

1. **Unapproved Quotation Conversion:** Attempting to convert a quotation whose `customer_acceptance !== 'accepted'` or whose `internal_approval_status` is `'pending'` or `'rejected'` must be rejected with a clear validation/domain error.
2. **Duplicate Order Conversion Guard:** Converting the same `quotation_id` twice (when an active non-cancelled order already exists for that quotation) must be blocked.
3. **Lead-Only Quotation Auto-Conversion:** If an accepted quotation has `lead_id` set and `customer_id === null`, `OrderService::convertQuotationToOrder()` must automatically call `LeadService::convertToCustomer()` so the Order always receives a valid `customer_id` with full GSTIN/address mapping.
4. **Payment Over-Allocation, Voiding & Balance Math:** Recording a payment receipt with `amount <= 0` must fail validation; deleting/voiding an erroneous receipt must recalculate `paid_amount` and `balance_amount = max(0, total_amount - paid_amount)` atomically, updating `payment_status` accurately (`pending` → `partial_advance` → `advance_paid` → `fully_paid`).
5. **Zero-Friction Production Transition:** Transitioning a `custom` order from `confirmed` directly to `in_production` WITHOUT any uploaded artwork proof must succeed cleanly (no hard block).
6. **Partial vs Final Dispatch:** Supporting multiple delivery challans (`partial` vs `final`) per order so batch shipments (`partially_dispatched` → `dispatched`) are tracked accurately.
7. **Cross-Tenant Foreign Key Injection:** Passing a `quotation_id`, `customer_id`, `vendor_id`, `production_stage_id`, `dispatch_method_id`, or `payment_mode_id` belonging to another `company_id` must be rejected by `FormRequest` `Rule::exists(...)->where('company_id', ...)`.
8. **Pre-Dispatch Balance Warning:** Dispatching an order when `balance_amount > 0` must still succeed when confirmed, while exposing `has_pending_balance` so the UI displays a clear warning banner without blocking urgent dispatches.

---

## Operational Lifecycle & State Machine (Zero-Friction Flow)

```mermaid
stateDiagram-v2
    [*] --> Confirmed : Quotation Accepted / Direct PO
    Confirmed --> InProduction : 1-Click Start Production (Artwork Optional)
    Confirmed --> ReadyForDispatch : Fast-Track Stock Order
    InProduction --> ReadyForDispatch : Production & QC Complete
    ReadyForDispatch --> PartiallyDispatched : Partial Batch Challan
    PartiallyDispatched --> Dispatched : Final Batch Challan
    ReadyForDispatch --> Dispatched : Delivery Challan Generated (DC/26-27/0001)
    Dispatched --> Delivered : POD / Delivery Confirmed
    Confirmed --> Cancelled : Cancelled
```

- **Optional Artwork & Designs Tab:** Staff can upload design mockups (`v1`, `v2`), record placement notes, or click **"Mark Approved (Phone / WhatsApp / Email)"** at any time without blocking production.

---

## File Structure & Responsibility Map

### 1. Database & Migrations
- `database/migrations/2026_12_04_000001_create_order_and_production_tables.php`
  - `orders`: Core PO, financials, IGST/CGST/SGST, payment summary, delivery address, `require_artwork_approval` (boolean, default `false`), status enum (`confirmed`, `in_production`, `ready_for_dispatch`, `partially_dispatched`, `dispatched`, `delivered`, `cancelled`), `cancelled_at`, `cancellation_reason`, milestone timestamps.
  - `order_items`: Cloned items with `product_id`, `variant_id`, `customization_option_id`, `print_position_id`, `print_position_name`, `uom`, `quantity`, pricing, GST breakdown.
  - `order_artwork_proofs`: Optional mockup files, `version_number`, `title`, `notes`, `status` (`pending`, `shared`, `approved`, `rejected`), `approval_channel`, `client_approved_by`, `client_approval_evidence_path`, `approved_at`.
  - `order_production_stages`: Links `order_id` to `masters_production_stages` (`production_stage_id`) and `masters_vendors` (`vendor_id`), `stage_name`, `status` (`pending`, `in_progress`, `completed`, `skipped`), `target_date`, `completed_at`, `notes`.
  - `order_dispatches`: Delivery challans (`challan_number` `DC/26-27/0001`), `dispatch_type` (`partial` / `final`), `dispatch_method_id` (`masters_dispatch_methods`), `packaging_type_id` (`masters_packaging_types`), `warehouse_id` (`masters_warehouses`), `courier_name`, `tracking_number`, `boxes_count`, `total_weight_kg`, `status`.
  - `order_payments`: Receipts (`receipt_number` `RCPT/26-27/0001`), `payment_type` (`advance`, `balance`, `full`, `ad_hoc`), `amount`, `payment_date`, `payment_mode_id` (`masters_payment_modes`), `bank_account_id` (`masters_bank_accounts`), `transaction_reference`, `notes`.

### 2. Models (All with `TenancyScope`)
- `app/Models/Order.php` (`HasAuditAttribution`, `SoftDeletes`, `TenancyScope`)
- `app/Models/OrderItem.php` (`TenancyScope`)
- `app/Models/OrderArtworkProof.php` (`TenancyScope`)
- `app/Models/OrderProductionStage.php` (`TenancyScope`)
- `app/Models/OrderDispatch.php` (`TenancyScope`)
- `app/Models/OrderPayment.php` (`TenancyScope`)
- Update `Company.php`, `Customer.php`, `Quotation.php` with inverse `orders()` / `order()` relationships.

### 3. Services
- `app/Services/SequenceService.php`: Add `'ORD'`, `'DC'`, `'RCPT'` support to `resolveMaxExistingSequence()`.
- `app/Services/OrderService.php`:
  - `convertQuotationToOrder(Quotation $quotation, array $data): Order`
  - `createDirectOrder(array $data, array $items): Order`
  - `updateStatus(Order $order, string $newStatus): Order` (zero-friction transitions)
  - `addArtworkProof(Order $order, array $data): OrderArtworkProof`
  - `approveArtworkProof(OrderArtworkProof $proof, array $data): OrderArtworkProof`
  - `initializeProductionStages(Order $order, array $stageIds = []): void`
  - `updateProductionStage(OrderProductionStage $stage, array $data): OrderProductionStage`
  - `recordPayment(Order $order, array $data): OrderPayment`
  - `createDispatch(Order $order, array $data): OrderDispatch`
  - `generateChallanPdf(OrderDispatch $dispatch): DomPdfInstance`

### 4. FormRequests & Thin Controllers
- `app/Http/Requests/StoreOrderRequest.php`
- `app/Http/Requests/StoreOrderArtworkRequest.php`
- `app/Http/Requests/StoreOrderDispatchRequest.php`
- `app/Http/Requests/StoreOrderPaymentRequest.php`
- `app/Http/Controllers/OrderController.php` (`index`, `create`, `store`, `show`, `update`, `updateStatus`)
- `app/Http/Controllers/OrderArtworkController.php` (`store`, `approve`)
- `app/Http/Controllers/OrderProductionController.php` (`store`, `update`)
- `app/Http/Controllers/OrderDispatchController.php` (`queue`, `store`, `downloadChallanPdf`, `markDelivered`)
- `app/Http/Controllers/OrderPaymentController.php` (`store`, `destroy`)

### 5. Views & Frontend (Vue 3 + DomPDF)
- `resources/views/orders/challan_pdf.blade.php` (Unique World branded Delivery Challan PDF)
- `resources/js/Pages/Orders/Index.vue` (KPI cards + Stage tabs + Searchable table)
- `resources/js/Pages/Orders/Create.vue` (Convert from Accepted Quotation OR Direct PO Entry)
- `resources/js/Pages/Orders/Show.vue` (Order 360° Studio: Visual Stepper + 5 Tabs: Items, Optional Artwork, Production & Vendors, Dispatch & Challans, Payments Ledger)
- `resources/js/Pages/Orders/Dispatch.vue` (Dedicated Warehouse & Dispatch Queue)
- Modify `resources/js/Pages/Quotations/Show.vue` (Add **"Convert to Confirmed Order"** CTA when `customer_acceptance === 'accepted'`)
- Modify `resources/js/Components/AppSidebar.vue` (Add **Orders & Fulfillment** navigation group)
- Modify `app/Console/Commands/VerifySystemIntegrityCommand.php` (Add Phase 3 tables & `/orders`, `/orders/create`, `/orders/dispatch-queue` probes)

---

## Execution Waves

- **Wave 1 (Foundation & Order Intake):** Tasks 3.1 – 3.4 (Migration, Models, `SequenceService` + `OrderService` core, `OrderController`, `Orders/Index.vue`, `Orders/Create.vue`, `Quotations/Show.vue` CTA).
- **Wave 2 (Optional Artwork & Production/Vendor Tracking):** Tasks 3.5 – 3.7 (Optional Artwork service/controller, Production & Job-Work Vendor tracking, `Orders/Show.vue` Studio Tabs 1–3).
- **Wave 3 (Payments, Delivery Challan PDF & Dispatch Desk):** Tasks 3.8 – 3.11 (Payments Ledger, Dispatch Engine + DomPDF Challan, `Orders/Dispatch.vue` + `Orders/Show.vue` Tabs 4–5, Full E2E Tests & 5-Step Verification).
