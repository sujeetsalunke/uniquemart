# Current System State & Audit Findings

- **Audit Date:** 17 November 2026
- **Status:** Audit-Only Verified Baseline
- **Audit Basis:** Repository inspection, static code analysis, test execution, Vite build analysis
- **Confidence:** `VERIFIED`

---

## 1. Verified Technology Stack & Runtime

| Component | Verified Technology | Version | Evidence |
|---|---|---|---|
| **Backend Framework** | Laravel Framework | `^13.17` (Laravel 11+ base) | `composer.json:12` |
| **PHP Runtime** | PHP | `8.3` | `composer.json:9`, system PHP 8.3 |
| **Frontend Framework** | Vue.js | `3.5.42` | `package.json:29` |
| **Fullstack Bridge** | Inertia.js (Laravel & Vue) | `inertia-laravel ^3.3`, `@inertiajs/vue3 ^3.7.0` | `composer.json:11`, `package.json:24` |
| **CSS Styling Engine** | Tailwind CSS (v4) | `4.3.3` (with `@tailwindcss/vite ^4.0.0`) | `package.json:17,12` |
| **Build Tool** | Vite | `8.3.0` | `package.json:18`, `npm run build` output |
| **Icons Library** | Lucide Vue Next | `1.0.0` | `package.json:27` |
| **State Management** | Pinia | `4.0.3` | `package.json:28` |
| **PDF Generation** | barryvdh/laravel-dompdf | `^3.1` | `composer.json:10` |
| **Testing Framework** | PHPUnit | `12.5.12` | `composer.json:26`, `phpunit.xml` |
| **Code Formatter** | Laravel Pint | `^1.27` | `composer.json:23` |
| **Database** | MySQL 8.0 (configured) / SQLite (testing) | MySQL 8.0 engine target | `.env:13`, `phpunit.xml:26` |

---

## 2. Directory Structure & Archival Status

```
├── .ai/                    # AI project context and audit deliverables
├── .planning/              # GSD configuration, requirements, and roadmap
├── app/
│   ├── Http/
│   │   ├── Controllers/    # 14 controllers (Auth, Leads, Products, Quotes, Team, Masters)
│   │   └── Middleware/     # SecurityHeaders, InputSanitization, HandleInertiaRequests
│   ├── Models/             # 25 Eloquent Models
│   ├── Providers/          # AppServiceProvider
│   ├── Services/           # LeadService, QuotationService, ProductService, CustomerService, PermissionService
│   └── Traits/             # TenancyScope, HasAuditAttribution
├── bootstrap/app.php       # Middleware pipeline & routing configuration
├── database/
│   ├── database.sqlite     # Local SQLite database
│   ├── factories/          # UserFactory
│   ├── migrations/         # 7 migration files (3 framework + 4 domain)
│   └── seeders/            # DatabaseSeeder, RoleSeeder, MasterDataSeeder, SuperAdminUserSeeder, Phase1SampleDataSeeder
├── docs/                   # Master specifications & architecture contracts
├── planning/               # Project management boards (TASKS, BUGS, MASTER_PLAN, ROADMAP, PROGRESS)
├── public/build/           # Vite compiled assets (manifest.json, app CSS/JS)
├── resources/js/           # Inertia Vue 3 pages, components, and layouts
├── routes/                 # web.php (39 routes), console.php
├── tests/                  # Feature & Unit tests (ExampleTest, Phase0Test, Phase2Test)
└── _archive/               # Safely segregated legacy clutter (temp_app, old planning, scratch files)
```

---

## 3. Verified Feature Status Matrix

| Module | Route / Entry Point | Controller / Service | State | Evidence & Notes |
|---|---|---|---|---|
| **Login / Logout** | `/login`, `/logout` | `routes/web.php:24-55` | **VERIFIED WORKING** | Passes `ExampleTest` and `Phase0Test` |
| **Dashboard** | `/dashboard` | `routes/web.php:57` | **PARTIAL** | Renders static shell with placeholder KPI cards |
| **User Directory** | `/team/users` | `Team\UserController@index` | **PARTIAL** | Lists users; password hashing handled; role assignment basic |
| **Role Matrix** | `/team/roles` | `Team\RoleController@index` | **PARTIAL** | Lists roles; custom permission table; lacks UI matrix editing |
| **Master Data** | `/masters` | `MasterDataController@index` | **PARTIAL** | Sources, statuses, lost reasons; UI CRUD partially hooked |
| **Company Settings** | `/settings/company` | `SettingController@index` | **PARTIAL** | Saves company metadata and GST; settings engine basic |
| **Leads Pipeline** | `/leads` | `LeadController@index` | **PARTIAL** | Lists leads with statuses; Kanban view stubbed |
| **Lead Detail / Show** | `/leads/{id}` | `LeadController@show` | **BROKEN** | Route has `{id}`, controller expects `Lead $lead` (implicit binding fails) |
| **Lead Creation** | `POST /leads` | `LeadController@store` & `LeadService` | **PARTIAL** | Generates `LD/yy-yy/xxxx`; race condition on sequence counter |
| **Lead Follow-ups** | `/followups` | `FollowupController@index` | **PARTIAL** | Lists follow-ups; Telecaller desk UI needs SLA highlighting |
| **Customer Directory** | `/customers` | `CustomerController@index` | **PARTIAL** | Lists customers; customer code generation uses un-locked count |
| **Customer Merge** | N/A | `LeadService::mergeLeads` | **BROKEN** | Does not reassign associated quotations; hard deletes secondary lead |
| **Product Categories** | `/products/categories` | `ProductCategoryController` | **VERIFIED WORKING** | Tested in `Phase2Test` |
| **Product Catalog** | `/products`, `POST /products` | `ProductController` & `ProductService` | **VERIFIED WORKING** | Product creation with variants & bulk pricing passes `Phase2Test` |
| **Customization Options** | `/customization-options` | `CustomizationOptionController` | **VERIFIED WORKING** | Tested in `Phase2Test` |
| **Quotations Engine** | `/quotations`, `POST /quotations` | `QuotationController` & `QuotationService` | **PARTIAL** | Calculates items, tax, discounts; FY sequence has calendar bug; lacks PDF export |
| **Quotation Detail** | `/quotations/{id}` | `QuotationController@show` | **PARTIAL** | Views quote items, version number, customer details |
| **Quotation Revision** | `POST /quotations/{id}/revision` | `QuotationController@revision` | **PARTIAL** | Clones quote with incremented version; lacks approval split |
| **Orders Management** | None | None | **NOT IMPLEMENTED** | 0% implemented |
| **Production Tracking** | None | None | **NOT IMPLEMENTED** | 0% implemented |
| **Dispatch Management** | None | None | **NOT IMPLEMENTED** | 0% implemented |
| **WhatsApp Cloud API** | None | None | **NOT IMPLEMENTED** | 0% implemented |
| **Email CRM / Inbound** | None | None | **NOT IMPLEMENTED** | 0% implemented |
| **Marketing Automation** | None | None | **NOT IMPLEMENTED** | 0% implemented |
| **Reports & Analytics** | None | None | **NOT IMPLEMENTED** | 0% implemented |

---

## 4. Key Architectural Flaws & Bugs Found During Audit

### 4.1 Route Model Binding Mismatch (`LeadController::show`)
- **Evidence:** `routes/web.php:68` defines `Route::get('/leads/{id}', [LeadController::class, 'show'])`, but `app/Http/Controllers/LeadController.php:32` has `public function show(Lead $lead)`.
- **Impact:** Laravel's route model binder cannot match `{id}` to `$lead`, injecting an empty `Lead` model. Viewing a lead yields an unpopulated page or 404.

### 4.2 Sequence Counter Concurrency & FY Calculation Bugs
- **Evidence:** `app/Services/QuotationService.php:26-27` and `app/Services/LeadService.php:25-26`.
- **Impact:**
  1. `count() + 1` is not thread-safe or atomic. Concurrent quote/lead submissions will generate duplicate numbers and throw database unique constraint violations.
  2. `date('y') . '-' . (date('y') + 1)` calculates calendar year, not Indian Financial Year (April 1 to March 31). In Jan–March 2027, it outputs `27-28` instead of `26-27`.

### 4.3 Quotation Approval Conflation
- **Evidence:** `app/Models/Quotation.php:28` stores a single `customer_acceptance` enum (`draft`, `sent`, `viewed`, `accepted`, `rejected`, `expired`).
- **Impact:** As flagged in spec §2.5, internal sales manager discount approval and customer commercial acceptance are merged. An approved discount should not mean customer accepted, and customer acceptance should not bypass internal approval.

### 4.4 Patch Migration Debt (`fix_phase0_1_schema_gaps.php`)
- **Evidence:** `database/migrations/2026_09_03_000001_fix_phase0_1_schema_gaps.php`.
- **Impact:** Adds core columns (`sla_breached_at`, `won_at`, `lost_at`, `lost_reason_id`, `merged_into_customer_id`, `deleted_at`) post-facto. In fresh development, these should be consolidated into their parent table migrations.

### 4.5 Unused Spatie Packages Bloat
- **Evidence:** `composer.json:15-16` requires `spatie/laravel-permission` and `spatie/laravel-activitylog`, but the codebase implements custom `App\Models\Permission`, `App\Models\Role`, and `App\Models\Audit`.

