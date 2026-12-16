# Lead Management Module: Full Audit Fixes & UX Hardening — Task Board

> **Objective:** Bring Lead Management (`/leads`, `/leads/{id}`, `/followups`) from **6.5 / 10** to **9.5+ / 10** — 100% error-free, clean, and effortless for first-time users.  
> **Verification Standard:** Real MySQL migration + `php artisan test` + `php artisan system:verify` + `npm run build` + Live Google Chrome E2E verification (zero `php -l` shortcuts).

---

## Audited Gaps & Bugs Summary (8 Findings)

1. **Broken Quotations Card on `Leads/Show.vue`:** Reads `q.quotation_code`, `q.status`, and `q.grand_total` instead of actual DB columns `q.quotation_number`, `q.customer_acceptance`, and `q.total_amount`, causing blank numbers and `₹0.00` totals.
2. **Duplicate Pipeline Stages in `masters_lead_statuses` (18 columns on Kanban):** Both `MasterDataSeeder` and `UnifiedMasterDataSeeder` seeded overlapping stages (`New Lead` + `New`, `Contacted / Follow-up` + `Contacted`, `Won / Order Converted` + `Won`, `Lost / Closed` + `Lost`).
3. **Wrong Default WhatsApp Template & Unordered Query:** `LeadController::show` queries `masters_whatsapp_templates` without `orderBy('id')`, and `Leads/Show.vue` should explicitly default to `LEAD_WELCOME`.
4. **Raw ISO Timestamps on `Leads/Show.vue`:** Activity timeline (`act.created_at`) and quotation validity (`q.valid_until`) display raw `2026-11-19T06:24:44.000000Z` strings.
5. **No Quick Stage Move on Kanban Board / Table:** Users cannot change a lead's stage directly from `/leads` without opening `/leads/{id}`.
6. **No Soft-Delete / Archive Lead Action:** `leads` supports `SoftDeletes`, but there is no `DELETE /leads/{lead}` route or UI button to remove spam/test leads.
7. **Long `Add Inbound Lead` Modal for New Users:** Optional GSTIN, Address, Pincode, and Alternate Phone fields clutter the initial view instead of being tucked into an optional toggle.
8. **Header Button Wrapping on `/leads`:** `Kanban`, `List Table`, and `Add Inbound Lead` wrap onto multiple lines due to missing `whitespace-nowrap`.

---

## Micro-Level Tasks

### [TASK-LM-01] Consolidate Duplicate `masters_lead_statuses` (MySQL + Seeder Cleanliness)
**Files:**
- Create: `database/migrations/2026_12_04_000003_consolidate_duplicate_lead_statuses.php`

- [x] **Step 1:** Write an idempotent migration that maps any `leads` on duplicate stage names (`New` → `New Lead`, `Contacted` → `Contacted / Follow-up`, `Quotation Sent` → `Quotation Shared`, `Won` → `Won / Order Converted`, `Lost` → `Lost / Closed`), removes duplicate rows per `company_id`, and sets clean `sort_order` (1–8) for an uncluttered Kanban board.
- [x] **Step 2:** Run `php artisan migrate --force` on real MySQL (`unique_crm`) and verify `masters_lead_statuses` has zero duplicate names.

---

### [TASK-LM-02] Fix `Leads/Show.vue` Quotations Card, Raw Dates & Default WhatsApp Template
**Files:**
- Modify: `app/Http/Controllers/LeadController.php` (`orderBy('id')` on `whatsappTemplates`)
- Modify: `resources/js/Pages/Leads/Show.vue`

- [x] **Step 1:** Replace `q.quotation_code`, `q.status`, `q.grand_total` with `q.quotation_number`, `q.customer_acceptance`, `q.total_amount`.
- [x] **Step 2:** Format `q.valid_until` as `YYYY-MM-DD` (or `DD MMM YYYY`) and `act.created_at` with `toLocaleString('en-IN', ...)`.
- [x] **Step 3:** Explicitly default `selectedTemplateCode` to `LEAD_WELCOME` (falling back to `whatsappTemplates[0]?.code`).

---

### [TASK-LM-03] Add Quick Stage Selector on `/leads` & Clean Header / Collapsible Modal
**Files:**
- Modify: `resources/js/Pages/Leads/Index.vue`

- [x] **Step 1:** Add `whitespace-nowrap` to header view toggle and `Add Inbound Lead` button.
- [x] **Step 2:** Add a compact 1-click stage `<select>` on Kanban cards and Table rows calling `POST /leads/{lead}/status` (`preserveScroll: true`).
- [x] **Step 3:** Group optional B2B address/GSTIN/alternate phone fields inside a clean collapsible *"Add GSTIN & Delivery Address (Optional)"* toggle in the Add Lead Modal so new users can capture a lead in 15 seconds.

---

### [TASK-LM-04] Add Soft-Delete Lead (`DELETE /leads/{lead}`) with Security Guard
**Files:**
- Modify: `app/Http/Controllers/LeadController.php` (`destroy(Lead $lead)`)
- Modify: `routes/web.php`
- Modify: `resources/js/Pages/Leads/Show.vue` (Archive/Delete button with confirmation)

- [x] **Step 1:** Implement `LeadController::destroy()` checking `company_id` ownership, blocking deletion if linked to active Orders (`Order::where('lead_id', $lead->id)->exists()`), and logging `LeadActivity` before soft-deleting.
- [x] **Step 2:** Add `Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');`.

---

### [TASK-LM-05] Real Automated Tests & Live Google Chrome Verification
**Files:**
- Modify: `tests/Feature/LeadManagementB2BTest.php`

- [x] **Step 1:** Add feature tests covering:
  - `Leads/Show` renders linked quotation `quotation_number` and `total_amount` accurately.
  - `DELETE /leads/{lead}` soft-deletes unlinked leads, blocks cross-company deletion (`403`), and blocks deletion if an active order exists.
  - Quick status transition via `POST /leads/{lead}/status`.
- [x] **Step 2:** Run full **5-Step Verification Protocol** (`migrate:status`, `php artisan test`, `system:verify`, `npm run build`, 0 Devanagari) + Live Google Chrome E2E screenshot verification of `/leads` and `/leads/1`.
