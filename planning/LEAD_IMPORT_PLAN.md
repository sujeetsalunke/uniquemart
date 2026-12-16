# Lead Import (CSV Bulk Upload) — Implementation Plan

## 1. Objective
Enable sales & admin users to bulk-import B2B leads from CSV spreadsheets (Excel `.csv`, IndiaMART, JustDial, TradeIndia, Exhibition sheets) directly from `/leads` with dry-run preview, duplicate detection, and per-row error reporting.

## 2. Verified Codebase Context
- **Table & Model:** `leads` (`App\Models\Lead`), scoped by `company_id` (`TenancyScope`), soft-deletes enabled.
- **Lead Creation Pipeline:** `App\Services\LeadService::createLead(array $data)` auto-generates `lead_code` via `SequenceService` (`LD-...`), defaults `whatsapp_number` to `phone`, maps `lead_priority` (`hot|warm|cold`) to `priority` (`urgent|medium|low`), and logs initial `LeadActivity`.
- **Master Dependencies:** `masters_lead_sources` (`source_id`), `masters_lead_statuses` (`status_id`), `masters_industries`, `product_categories`.
- **Current Limitation:** Only single-lead creation (`POST /leads` via "Add Inbound Lead" modal in `resources/js/Pages/Leads/Index.vue`) exists. No bulk import route, service, or UI exists.

## 3. Architecture & Design Decisions
1. **Zero-Dependency Native PHP CSV Parsing:** Use PHP's built-in `fgetcsv` with UTF-8 BOM stripping and header normalization instead of adding external spreadsheet packages. Excel/Google Sheets users can export `.csv` directly, and the template downloads as UTF-8 BOM CSV so it opens cleanly in Excel.
2. **Dedicated Controller & Service:**
   - `App\Services\LeadImportService`: header alias mapping, row validation, phone normalization, duplicate matching (both in-DB per `company_id` and in-file), preview summary, and transactional batch import.
   - `App\Http\Controllers\LeadImportController`: `template()`, `preview()`, `store()` endpoints.
3. **Flexible Column Mapping (Header Aliases):** Support common column names case-insensitively (e.g., `contact_name` / `name` / `contact person`, `phone` / `mobile` / `contact number`, `company_name` / `company`, `email`, `city`, `pincode`, `gst_number` / `gstin`, `industry`, `product_category_inquiry` / `product` / `category`, `moq` / `quantity`, `estimated_value` / `budget`, `lead_priority` / `priority`, `requirement_description` / `notes` / `requirement`).
4. **Safe Duplicate Handling:**
   - Normalize phone numbers (strip spaces, hyphens, leading `+91`/`0` for 10-digit comparison) and lowercase email when checking existing `leads` in the same `company_id`.
   - User chooses `skip` (default/recommended), `update` (updates non-empty fields on matched lead), or `create_anyway`.
5. **3-Step Guided UI (`ImportLeadsModal.vue`):**
   - Step 1: Download Sample CSV + Upload `.csv` + Select Default Source, Initial Stage & Duplicate Mode.
   - Step 2: Dry-Run Preview table with row-level status (`Ready`, `Duplicate`, `Error`) and counts.
   - Step 3: Import Result Summary + automatic refresh of `/leads`.

## 4. Routes
- `GET /leads/import/template` → `leads.import.template`
- `POST /leads/import/preview` → `leads.import.preview`
- `POST /leads/import` → `leads.import.store`

## 5. Risks & Mitigations
- **Large CSV timeouts:** Cap single-upload size at 5 MB / 1,000 rows per batch with clear validation message.
- **Cross-tenant leakage:** Enforce `Auth::user()->company_id` on `source_id`, `status_id`, and duplicate phone/email queries.
- **Malformed UTF-8 / Excel BOM:** Strip `\xEF\xBB\xBF` BOM and convert encoding safely before header matching.

## 6. Verification Plan
- **PHPUnit (`tests/Feature/LeadImportTest.php`):** Template download, preview validation & duplicate detection, transactional import (`skip` and `update`), and tenant isolation.
- **CLI & Build:** `php artisan test`, `php artisan system:verify`, `npm run build`.
- **Live Chrome E2E:** Open `/leads`, open Import CSV modal, upload test CSV, verify preview table, complete import, verify new leads appear on `/leads` with 0 console/HTTP errors.
