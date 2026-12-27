# Current System State & Audit Findings

## Production Domains (Canonical — 27 December 2026)

- **CRM (Laravel PHP + MySQL on Hostinger):** `https://uniqueworld.co.in/`
- **Website (Next.js Node.js):** `https://uniqueworldmart.com`

## Local verification — 18 December 2026

- Connected Email Center events were checked for duplicate triggers, disabled rules and source changes before sending. The isolated SQLite and MySQL suites passed.
- Chrome checks covered Email Center tabs, selected keyboard and role boundaries, CRM email and quotation WhatsApp dialogs, and website enquiry paths at desktop and 375px widths. Quick product enquiry payload mapping was corrected to send CRM quantity and branding fields.
- No production deployment, main database changes or external sends were made. Website fonts were served locally for the isolated Chrome run; inbox delivery and staging remain unverified.

## Email Center event integration — 2026-12-16

- Local code connects manual templates, selected CRM events, scheduled reminders and website double opt-in. New automatic rules require an authorized dry run and confirmation. Marketing email requires verified consent and HTTPS unsubscribe.
- Invoice and receipt PDFs, payment links, overdue payment reminders and artwork review links remain disabled. Production stages and tracking require approved allowlists. No production deployment or real sends were performed.
- See [operations](../docs/EMAIL_CENTER_OPERATIONS.md) and [task evidence](../planning/EMAIL_CENTER_TASKS.md) for limitations and release gates.

## Local Email Center storage — 2026-12-16

- Local MySQL `unique_crm` has six new migrations and five Email Center tables. All five were empty immediately after application.
- The migrations and constraints were tested on an isolated MySQL server and the SQLite suite passed. Production has not been migrated.
- Local Admin supports draft, publish and restore. Published quotation emails use the dispatch queue with PDF, duplicate protection and transactional suppression. Other event integrations, marketing consent enforcement and automatic sending remain pending. See [operations](../docs/EMAIL_CENTER_OPERATIONS.md) and [progress](../planning/PROGRESS.md).

## Deployment and dependency review — 2026-12-08

- Hostinger review was scoped to `uniqueworld.co.in`: its document root is `/home/<Hostinger account>/domains/uniqueworld.co.in/public_html`, currently containing Hostinger `default.php`. Web PHP 8.3 and the needed extensions are enabled. Default CLI PHP is 8.0.30; `/opt/alt/php83/usr/bin/php` is PHP 8.3.37 and works with Composer 2.9.8.
- Repository checks: `php artisan test --compact` passed (129 tests, 1,038 assertions); `npm run build` passed with the locally preinstalled Vite 8.3.0; Composer and npm audits report zero advisories for the updated lockfiles.
- `package-lock.json` selects patched Vite 8.3.3 and supporting patch releases. The npm archive fetch was blocked, so Vite 8.3.3 is not installed locally and the build was not rerun against that binary.
- The reviewed release is live from `/home/<Hostinger account>/domains/uniqueworld.co.in/crm/releases/20261208`, outside `public_html`; Composer production dependencies are installed. Its `.env` has production-safe flags, owner-entered DB settings (values are not recorded here), a set `APP_KEY` (verified without displaying its value), and mode `0600`. The owner confirmed the database is CRM-only and backed up. All 22 migrations and production bootstrap completed. `/opt/alt/php83/usr/bin/php artisan system:go-live-check` and `system:verify` passed. The owner reports the first administrator was created. The compiled `public/build` assets are served from the target document root. DNS resolves to Hostinger `82.112.239.74`; the login page is live on HTTPS, HTTP redirects to HTTPS, and basic targeted exposure/header checks passed. `/storage` remains denied pending authenticated document downloads. Original `default.php` and the removed Vite hot marker have domain-scoped backups. Other Hostinger sites were not changed.
- The repository working tree contains extensive pre-existing changes. Review and explicitly select the release contents before uploading; do not assume every local modification belongs in production.

## Current audit note — 2026-12-05 (latest retest)

Current evidence and limitations are in [`docs/audits/ERP_AUDIT.md`](../docs/audits/ERP_AUDIT.md), with issues in [`docs/audits/BUGS.md`](../docs/audits/BUGS.md). This section supersedes the earlier audit note below; older sections are historical snapshots and may describe outdated feature status.

- Chrome retest: Admin and Telecaller sign-in; selected Telecaller allow/deny routes; Lead create with optional budget blank and edit/restore; customer-to-quotation handoff; quote/revision create; master create/edit; category create; branding option create/disable; product edit/restore; campaign draft save (0 sent); drip sequence create/pause (0 enrolled).
- RBAC retest: Admin `leads.view` Company→Own save, Own→Company restore, reload confirmed Company. 12 roles / 105 permissions per role are visible. This was one persistence-path check, not exhaustive role coverage.
- Automated evidence: `php artisan test` PASS (125 tests, 1,022 assertions; SQLite `:memory:`); `npm run build` PASS; `php artisan system:verify` PASS against MySQL `unique_crm` (0 pending migrations, 73 critical tables/columns verified, 21 route probes returned 200).
- Synthetic audit rows were added to the user-designated test DB and remain there. No real communications, payments, external shipments, or legal acceptances were performed.
- Do not treat old baseline counts or historical audit rows below as current measurements. Full single-form/role matrix coverage, MySQL integrity scans, tenant isolation, and external integrations remain unverified.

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

