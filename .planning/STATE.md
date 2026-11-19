# GSD Project State & Memory

- **Project:** Unique Merchandise B2B CRM
- **Current Milestone:** Milestone 1, 2 & 3 (Foundation, Core Sales & Quotation Engine) Completed; Milestone 4 Ready
- **Active Phase:** Phase 0, Phase 1 & Phase 2 Exhaustively Re-verified with Multi-Phase E2E Suite; Phase 3 Ready for Kickoff
- **Phase Status:** Phase 0, Phase 1 & Phase 2 100% Complete & Verified (22/22 Tests, 133 Assertions Passing)
- **Last Updated:** 17 November 2026

---

## 1. Current Context & Operating State

- **Completed Actions:**
  - Segregated legacy clutter into `_archive/` and verified git hygiene.
  - Phase 0: Concurrency-safe `SequenceService` with `sequence_counters` row-level locks and Indian FY (`LD/26-27/0001`, `QT/26-27/0001`, `CUST/26-27/0001`).
  - Phase 1: Inbound Lead pipeline, duplicate merge utility with quote re-link, auto-conversion to Customer upon Won with primary contact, Telecaller followup desk, and automated <2h SLA breach scanner (`leads:check-sla`).
  - Phase 2: Merchandise Catalog with variants and bulk volume pricing, DomPDF corporate proposal generation with Indian GST breakdown & bank details, public client acceptance portal (`/q/{token}`), and internal discount approval split.
  - **Cross-Phase E2E Real Verification:** Created `tests/Feature/EndToEndSalesToQuotationFlowTest.php` covering the complete real user flow: Inbound Lead -> Telecaller Desk Followup -> Quotation with Customization & Variant -> Discount Approval -> Public Token Client Acceptance Portal -> PDF Generation -> Auto Customer Conversion & Quotation Re-linking.
  - **Full Seeding Check:** Integrated `Phase2SampleDataSeeder` into `DatabaseSeeder.php` and verified `migrate:fresh --seed` runs cleanly.
  - Test Suite: 22 tests, 133 assertions, 0 failures across Unit, Feature, Phase 0, Phase 1, Phase 2, and Multi-Phase E2E test suites.
  - Code Formatting: Laravel Pint 100% clean (0 violations).
  - Frontend: Compiled cleanly with Vite (712ms) and Tailwind CSS v4.
- **Current Gate:**
  - **PHASES 0, 1 & 2 EXHAUSTIVELY RE-VERIFIED & PASSED.** Ready to begin **Phase 3: Order Management & Lean Production Workflow (Artwork Approval Gate, Stage Templates, Dispatch Challans & Payments Ledger)**.

---

## 2. Locked Decisions

1. **Stack:** Laravel 11.x (PHP 8.3) + Inertia.js v3 + Vue 3.5 + Tailwind CSS v4.
2. **Tenancy:** Multi-tenant enforced with `company_id` on all business models via global `TenancyScope`.
3. **Numbering:** Dedicated `sequence_counters` table with row-level locks (`lockForUpdate`) and Indian FY (`LD/26-27/0001`, `QT/26-27/0001`, `CUST/26-27/0001`, `ORD/26-27/0001`, `DC/26-27/0001`).
4. **Quotations:** Split internal discount approval (`internal_approval_status`) from customer commercial acceptance (`customer_acceptance`).
5. **Production:** Lean stage templates with mandatory Customer Artwork Approval Gate.
6. **WhatsApp:** Direct Meta WhatsApp Cloud API integration behind clean interface.

---

## 3. Next Immediate Actions (Phase 3 Kickoff)

1. **[TASK-007] Order Schema & State Machine:**
   - Create migrations for `orders`, `order_items`, `order_stages`, `order_artwork_proofs`, `delivery_challans`, and `order_payments`.
   - Implement Quotation-to-Order conversion with PO reference and stage template selection (`Stock Item` vs `Custom Order`).
2. **[TASK-008] Mandatory Customer Artwork Approval Gate:**
   - Hard gate preventing order transition to `In Production` without recorded proof sign-off evidence.
3. **[TASK-009] Dispatch Logistics & Payments Ledger:**
   - Dispatch queue with challan generation (`DC/{FY}/{SEQ}`) and payment schedule (Advance % / Balance %).
