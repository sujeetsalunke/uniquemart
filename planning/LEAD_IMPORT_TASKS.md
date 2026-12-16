# Lead Import (CSV Bulk Upload) — Task Checklist

## Overview
Build a complete, user-friendly, duplicate-safe CSV Lead Import workflow on `/leads` backed by `LeadImportService`, `LeadImportController`, `ImportLeadsModal.vue`, and comprehensive PHPUnit + live Chrome E2E tests.

---

### TASK-LI-01: LeadImportService (CSV Parser, Header Aliases, Validation & Duplicate Engine)
- [x] Create `app/Services/LeadImportService.php`
  - [x] Implement UTF-8 BOM stripping and `fgetcsv` parsing with empty-row skipping and max-row guard (1,000 rows).
  - [x] Implement case-insensitive header alias normalization (`contact_name`, `phone`, `company_name`, `email`, `whatsapp_number`, `alternate_phone`, `designation`, `city`, `pincode`, `gst_number`, `address`, `industry`, `product_category_inquiry`, `moq`, `estimated_value`, `lead_priority`, `requirement_description`).
  - [x] Implement phone normalization helper (strip non-digits, normalize Indian 10-digit mobile for duplicate matching) and per-row validation (`contact_name` required, `phone` required, valid `email` if present, numeric `moq`/`estimated_value`, valid `lead_priority` defaulting to `warm`).
  - [x] Implement `preview(UploadedFile $file, int $companyId): array` returning `summary` (`total`, `ready`, `duplicates`, `errors`) and per-row status/reasons (checking both existing DB `leads` for `company_id` and in-file duplicates).
  - [x] Implement `import(UploadedFile $file, int $companyId, int $sourceId, int $statusId, string $duplicateAction): array` inside `DB::transaction` calling `LeadService::createLead()` for new leads and updating/skipping duplicates as configured.
  - [x] Implement `generateTemplateCsv(): string` returning UTF-8 BOM CSV with clean headers and 2 sample B2B rows.

### TASK-LI-02: LeadImportController & Web Routes
- [x] Create `app/Http/Controllers/LeadImportController.php`
  - [x] `template()`: streams `leads_import_template.csv` with `text/csv; charset=UTF-8` headers.
  - [x] `preview(Request $request)`: validates `file` (`required|file|mimes:csv,txt|max:5120`) and returns JSON preview payload.
  - [x] `store(Request $request)`: validates `file`, `source_id` (scoped to `company_id`), `status_id` (scoped to `company_id`), `duplicate_action` (`in:skip,update,create_anyway`), executes `LeadImportService::import()`, and returns JSON/redirect summary.
- [x] Register routes in `routes/web.php` inside auth middleware group:
  - [x] `GET /leads/import/template` (`leads.import.template`)
  - [x] `POST /leads/import/preview` (`leads.import.preview`)
  - [x] `POST /leads/import` (`leads.import.store`)

### TASK-LI-03: Frontend Import Wizard (`ImportLeadsModal.vue` & `Leads/Index.vue`)
- [x] Create `resources/js/Components/Leads/ImportLeadsModal.vue`
  - [x] Step 1: Sample CSV download link, `.csv` file input with selected filename/size display, default **Lead Source** & **Initial Stage** selects, and **Duplicate Handling** selector (`Skip duplicates` default).
  - [x] Step 2: Dry-run preview summary badges (`Total`, `Ready`, `Duplicates`, `Errors`) and preview table showing row number, status pill, Contact Name, Phone, Company, and exact error/duplicate message.
  - [x] Step 3: Import completion summary (`Imported`, `Updated`, `Skipped`, `Failed`) and "Done & Refresh" button.
- [x] Update `resources/js/Pages/Leads/Index.vue`
  - [x] Add **"Import CSV"** button (with `Upload` icon and `whitespace-nowrap`) next to **"Add Inbound Lead"** in the header.
  - [x] Wire `ImportLeadsModal` open/close and `router.reload({ only: ['leads'] })` on completion.

### TASK-LI-04: Automated Tests (`tests/Feature/LeadImportTest.php`)
- [x] Create `tests/Feature/LeadImportTest.php` covering:
  - [x] Sample CSV template download returns `200` and valid CSV headers.
  - [x] Preview detects missing `contact_name`/`phone`, invalid email, and existing DB duplicates (scoped by `company_id`).
  - [x] Import creates leads with `LD-...` `lead_code` and `LeadActivity`, skips duplicates in `skip` mode, updates existing lead in `update` mode, and blocks cross-company `source_id`/`status_id`.

### TASK-LI-05: Full Verification (Tests, System Verify, Build & Live Chrome E2E)
- [x] Run `php artisan test` — all tests pass with 0 failures.
- [x] Run `php artisan system:verify` — all tables, HTTP routes, and 0 Devanagari checks pass.
- [x] Run `npm run build` — clean Vite production build.
- [x] Verify `/leads` and Import CSV modal in live Google Chrome with 0 console/page/HTTP errors.
