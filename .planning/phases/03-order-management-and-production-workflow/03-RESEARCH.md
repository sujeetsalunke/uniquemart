# Phase 3 Research: Order Management & Lean Production Workflow

## 1. Domain & Business Overview
In B2B customized merchandise and corporate gifting, an accepted quotation is not a guaranteed revenue event until it is converted into an executable **Order** with clear production specifications and commercial commitments.

The order lifecycle has three distinct operational pillars:
1. **Commercial Commitment:** Capturing the client's official Purchase Order (PO Number, PO Date, and PO Document Attachment) and agreeing on payment terms (typically 50% Advance with PO, 50% before dispatch).
2. **Production & Mandatory Artwork Approval Gate:** Custom printed merchandise (t-shirts with screen printing, bottles with laser engraving, trophies with UV printing) carries high financial risk if printed with flawed artwork. An unbreakable **Customer Proof Gate** ensures the graphic designer's digital mockup is explicitly confirmed by the client before raw inventory is processed in production.
3. **Fulfillment & Logistics:** Packaging verification, Delivery Challan (`DC/26-27/0001`) generation, courier allocation, and dispatch tracking.

---

## 2. Architecture & Existing Patterns Alignment

### 2.1 Multi-Tenant Isolation
Every newly introduced table (`orders`, `order_items`, `order_artwork_proofs`, `order_dispatches`, `order_payments`) must implement the `TenancyScope` trait, enforce `company_id` on all queries, and include foreign key constraints cascading on company deletion.

### 2.2 Atomic Sequence Engine
Leverage `SequenceService` to generate row-locked, non-colliding sequential codes:
- Orders: `ORD/{FY}/{0001}` e.g. `ORD/26-27/0001`
- Delivery Challans: `DC/{FY}/{0001}` e.g. `DC/26-27/0001`
- Payment Receipts: `RCPT/{FY}/{0001}` e.g. `RCPT/26-27/0001`

### 2.3 Quotation-to-Order Conversion Pipeline
When an accepted quotation (`Quotation` model where `customer_acceptance = 'accepted'`) is converted:
- Snapshot quotation line items, variant attributes, and customization fees into `order_items`.
- Pre-populate client billing & delivery address from `Customer` record.
- Preserve tax regime (`is_igst` true for inter-state IGST, false for intra-state CGST+SGST).
- Link `quotation_id` and `customer_id` for end-to-end traceability.

### 2.4 State Machine & Hard Gate Rules
- **Stage Templates:**
  - `stock`: Off-the-shelf items with no customization. Direct transition: `confirmed` &rarr; `ready_for_dispatch`.
  - `custom`: Merchandise requiring printing/branding. Requires `artwork_pending` &rarr; `artwork_approved` &rarr; `in_production`.
- **Artwork Hard Gate:**
  - Attempting to transition an order with `order_type = 'custom'` to `in_production` without an approved proof throws an `UnprocessableEntityException` / validation error.
  - Recording approval requires client signatory name, evidence file/screenshot, and audit timestamp.

---

## 3. Data Contracts & Table Specifications

| Table | Primary Purpose | Key Fields |
| :--- | :--- | :--- |
| `orders` | Core order header & financials | `company_id`, `quotation_id`, `customer_id`, `order_number`, `po_number`, `order_type`, `status`, `total_amount`, `paid_amount`, `balance_amount`, `payment_status` |
| `order_items` | Itemized merchandise lines | `company_id`, `order_id`, `product_id`, `variant_id`, `customization_option_id`, `quantity`, `unit_price`, `customization_setup_cost`, `customization_unit_cost`, `taxable_amount`, `tax_amount`, `total_amount` |
| `order_artwork_proofs` | Mandatory proof gate | `company_id`, `order_id`, `uploaded_by_id`, `version_number`, `file_path`, `status`, `notes`, `client_approved_by`, `client_approval_evidence_path`, `approved_at` |
| `order_dispatches` | Delivery challan & courier | `company_id`, `order_id`, `created_by_id`, `challan_number`, `dispatch_date`, `courier_name`, `tracking_number`, `boxes_count`, `total_weight_kg`, `status` |
| `order_payments` | Payments ledger & UTR log | `company_id`, `order_id`, `recorded_by_id`, `receipt_number`, `payment_type`, `amount`, `payment_date`, `payment_mode`, `transaction_reference`, `receipt_document_path` |

---

## 4. UI/UX Design Contract (Option 1 Clean Light Theme)

All screens must strictly implement Option 1 styling:
- **Card Backgrounds:** Pure white `bg-white` with subtle slate borders `border-slate-200/90` and soft shadows `shadow-sm`.
- **Accent & Actions:** Emerald green primary actions (`bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl`).
- **Typography:** Deep slate text `text-slate-900` for headings, `text-slate-600` for body, `text-slate-400` for metadata.
- **Stage Stepper:** Visual 5-stage progress indicator with completed, active, and pending state nodes.
