
# Database Schema & Entity Relationships

## Email Center storage — 16 December 2026

Six additive migrations create five tables. The local `unique_crm` MySQL database has all six migrations recorded and the new tables were empty after migration.

| Table | Purpose and constraints |
|---|---|
| `email_center_templates` | One key per company; optional legacy template and published version. The published version must belong to the same template and company. |
| `email_center_versions` | Versioned subject and HTML; unique version number per template. Company and template references use a composite foreign key. |
| `email_automation_rules` | One event per company. New rules default to `off`. |
| `email_dispatches` | One idempotency key per company, state and attempt metadata, optional version in the same company. |
| `email_recipient_preferences` | Unique company, recipient hash, channel and purpose; consent defaults to `unknown`. |

User attribution and legacy template references require application checks for company ownership. Published version immutability and dispatch state transitions require application enforcement. No data was backfilled. Migration rollback refuses to drop the new tables; disable new application paths and retain records for review.

## Current audit note — 2026-12-05

phpMyAdmin structure view showed 74 InnoDB tables and 449 rows in the populated local MySQL database. The migration-based table inventory is in [`docs/audits/DATABASE_TABLES.md`](audits/DATABASE_TABLES.md). Older sections below contain stale schema recommendations and missing-table claims; current migrations include order, channel, marketing, reporting-support, and document tables. No destructive or data-integrity queries were run against the populated database.

- **Database Engine:** MySQL 8.0 (InnoDB) target / SQLite (in-memory test isolation)
- **Status:** Verified from Migrations & DDL Audit
- **Primary Source:** `database/migrations/*`, `_archive/planning_and_tasks/CRM_ARCH_PLAN.md`



## 1. Overview & Tenancy Architecture

All operational business tables implement **logical multi-tenancy** scoped by `company_id`. Even though Release 1.0 serves a single tenant enterprise, the presence of `company_id` on all business records guarantees tenant isolation and eliminates the need for future data refactoring.

```mermaid
erDiagram
    COMPANIES ||--o{ USERS : employs
    COMPANIES ||--o{ CUSTOMERS : serves
    COMPANIES ||--o{ PRODUCTS : catalogs
    COMPANIES ||--o{ LEADS : captures
    COMPANIES ||--o{ QUOTATIONS : issues

    USERS ||--o{ LEADS : owns
    CUSTOMERS ||--o{ CUSTOMER_CONTACTS : has
    CUSTOMERS ||--o{ LEADS : converted_from
    CUSTOMERS ||--o{ QUOTATIONS : billed_to

    LEADS ||--o{ LEAD_FOLLOWUPS : schedules
    LEADS ||--o{ LEAD_NOTES : logs
    LEADS ||--o{ LEAD_ACTIVITIES : records
    LEADS ||--o{ QUOTATIONS : generates

    PRODUCTS ||--o{ PRODUCT_VARIANTS : has
    PRODUCTS ||--o{ PRODUCT_BULK_PRICING : offers
    PRODUCTS ||--o{ PRODUCT_MEDIA : attaches

    QUOTATIONS ||--o{ QUOTATION_ITEMS : contains
    PRODUCTS ||--o{ QUOTATION_ITEMS : snapshots
    PRODUCT_VARIANTS ||--o{ QUOTATION_ITEMS : selects
    CUSTOMIZATION_OPTIONS ||--o{ QUOTATION_ITEMS : applies
```

---

## 2. Table Directory & Purpose

### 2.1 Foundation & Administration Tables

1. **`companies`**: Tenant organization metadata, trade name, GSTIN, registered state code, logo, and address.
2. **`roles`**: 12 system roles (super_admin, sales_manager, telecaller, accountant, production_manager, designer, dispatch, etc.).
3. **`users`**: User login accounts, email, hashed passwords, company and role links.
4. **`employees`**: Extended user profile with reporting manager hierarchy, designation, and department.
5. **`permissions`**: Fine-grained module + action + scope permissions (`none`, `own`, `team`, `company`).
6. **`login_attempts`**: Security monitoring and 15-minute brute-force lockout tracking.
7. **`audits`**: Entity audit log storing user ID, action, JSON old/new values, IP, and timestamp.
8. **`settings`**: Key-value system configuration categorized into groups (`general`, `company`, `gst`, `sla`, `security`).
9. **`masters_lead_sources`**: Configurable lead origins (WhatsApp, IndiaMART, Website, Cold Call, Referral).
10. **`masters_lead_statuses`**: Configurable pipeline stages with `sort_order`, `is_won`, and `is_lost` flags.
11. **`masters_lost_reasons`**: Structured root-cause reasons for lost leads (Price too high, Lead unresponsive, Competitor chosen).
12. **`masters_payment_modes`**: Accepted payment channels (NEFT/RTGS, UPI, Cheque, Cash).
13. **`masters_dispatch_methods`**: Courier services (BlueDart, DTDC, Porter, Self-Pickup).
14. **`masters_document_types`**: Attachment categories (GST Certificate, Visiting Card, Artwork Proof, PO).


### 2.2 Sales Pipeline & Customer Tables

15. **`customers`**: B2B customer accounts with GSTIN, state code, credit limits, account owner, and merge status (`active`, `archived`, `merged`).
16. **`customer_contacts`**: Secondary contact persons per corporate account.
17. **`segments`**: Customer segmentation groups (Corporate, Education, Retail, Government).
18. **`leads`**: Central sales entity with `lead_code`, contact details, estimated value, priority, SLA tracking timestamps (`sla_breached_at`, `won_at`, `lost_at`).
19. **`lead_followups`**: Scheduled interactions with telecaller attribution, scheduled time, completion time, and outcome enum.
20. **`lead_notes`**: Internal notes with author attribution.
21. **`lead_activities`**: Immutable timeline events for leads.
22. **`lead_merges`**: Audit log of duplicate lead merging.

### 2.3 Product & Quotation Tables

23. **`product_categories`**: Hierarchical category tree for corporate merchandise (Apparel, Drinkware, Electronics, Bags).
24. **`products`**: Master merchandise item with SKU, HSN code, GST rate, base cost, standard selling price, and MOQ.
25. **`product_variants`**: SKU extensions by color, size, and material with price modifiers.
26. **`product_bulk_pricing`**: Quantity-tier volume discounts (e.g. 50–99 @ 0%, 100–499 @ 10%, 500+ @ 15%).
27. **`customization_options`**: Branding methodologies (Screen Printing, Embroidery, Laser Engraving, UV Print) with setup and per-unit costs.
28. **`product_media`**: Images and spec sheet PDFs with display order.
29. **`quotations`**: Quotation header with FY-based number, version number, dual approval status, GST summary, validity date, and acceptance token.
30. **`quotation_items`**: Financial snapshot of quoted items, preserving quoted prices, taxes, and customization costs against future product master changes.

---

## 3. Recommended Schema Modernization & Migration Fixes

1. **Incorporate Schema Gaps into Primary Migrations:**
   Merge the columns from `2026_09_03_000001_fix_phase0_1_schema_gaps.php` into `2026_09_01_000001_create_foundation_tables.php` and `2026_09_02_000001_create_sales_pipeline_tables.php` before starting production deployments.
2. **Add Missing Sequence Counters Table:**
    ```sql
    CREATE TABLE `sequence_counters` (
      `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      `company_id` BIGINT UNSIGNED NOT NULL,
      `prefix` VARCHAR(16) NOT NULL,
      `fiscal_year` VARCHAR(8) NOT NULL,
      `last_sequence` INT UNSIGNED NOT NULL DEFAULT 0,
      UNIQUE KEY `uk_seq_prefix_fy` (`company_id`, `prefix`, `fiscal_year`)
    );
    ```
3. **Add Phase 3 Orders & Production Tables (Pending):**
    - `orders`: Order header linked to quotation and customer, PO number, stage template, total value.
    - `order_items`: Order line items with production quantity.
    - `order_stage_histories`: Immutable log of stage transitions and design-proof approval evidence.
    - `order_payments`: Payment schedule and payment receipt ledger.
    - `order_dispatches`: Dispatch challans, courier details, and proof of delivery (POD).
