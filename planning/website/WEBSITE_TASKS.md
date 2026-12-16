# Website (`uniqueworldmart.com`) — 360° Single-Responsibility Micro-Task Breakdown

> **Rule:** **Strictly 1 task = 1 atomic deliverable** (1 table/endpoint/page/JS module/validation/mobile audit). Zero bundled multi-page tasks.  
> **Mandatory Per-Task Loop:** `Implement Task → Run Real Verification Tests (No php -l shortcuts) → Mark [x] Done in WEBSITE_TASKS.md & Update PROGRESS.md → Next Task`. Never mark a task done before testing passes!  
> **Linked Plan:** [WEBSITE_MASTER_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/WEBSITE_MASTER_PLAN.md) | **UI/UX:** [UI_UX_DESIGN_SYSTEM.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/UI_UX_DESIGN_SYSTEM.md) | **API:** [API_CONTRACT.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/API_CONTRACT.md) | **Testing:** [TESTING_STRATEGY.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/TESTING_STRATEGY.md)  
> **Total Tasks:** `72` Atomic Micro-Tasks across `9` Phases (including Dedicated Security, Validation, JS & Mobile Tasks)

---

## Phase 1: CRM Database Schema, Models & Seeders (`WEB-001` – `WEB-009`)

- **[x] [WEB-001] Migration: Add Storefront Flags to `product_categories`**
  - **Files:** `database/migrations/2026_12_15_000001_add_website_fields_to_product_categories_table.php`, `app/Models/ProductCategory.php`
  - **Scope:** Add `is_customizable` (bool default `true`), `show_print_position` (bool default `false`), `default_spec_labels_json` (json nullable); update `$fillable`/`$casts`.
  - **Verify:** `php artisan migrate --force` + `php artisan test`.

- **[x] [WEB-002] Migration: Add SEO, Occasions & Flexible Specs to `products`**
  - **Files:** `database/migrations/2026_12_15_000002_add_website_fields_to_products_table.php`, `app/Models/Product.php`
  - **Scope:** Add `meta_title`, `meta_description`, `meta_keywords`, `occasions_json`, `specs_json`; update `$fillable`/`$casts`.
  - **Verify:** `php artisan migrate --force` + `php artisan test`.

- **[x] [WEB-003] Migration: Add Sample Request & UTM Tracking Columns to `leads`**
  - **Files:** `database/migrations/2026_12_15_000003_add_website_tracking_to_leads_table.php`, `app/Models/Lead.php`
  - **Scope:** Add `is_sample_request` (bool default `false`), `utm_source` (64), `utm_medium` (64), `utm_campaign` (128).
  - **Verify:** `php artisan migrate --force` + `php artisan test`.

- **[x] [WEB-004] Migration & Model: `web_banners` Table (`WebBanner`)**
  - **Files:** `database/migrations/2026_12_15_000004_create_web_banners_table.php`, `app/Models/WebBanner.php`
  - **Verify:** `php artisan migrate:status` + model relationship check.

- **[x] [WEB-005] Migration & Model: `web_clients` & `web_testimonials` Tables (`WebClient`, `WebTestimonial`)**
  - **Files:** `database/migrations/2026_12_15_000005_create_web_social_proof_tables.php`, `app/Models/WebClient.php`, `app/Models/WebTestimonial.php`
  - **Verify:** `php artisan migrate --force`.

- **[x] [WEB-006] Migration & Model: `web_faqs` Table (`WebFaq`)**
  - **Files:** `database/migrations/2026_12_15_000006_create_web_faqs_table.php`, `app/Models/WebFaq.php`
  - **Verify:** `php artisan migrate --force`.

- **[x] [WEB-007] Migration & Model: `web_city_pages` Table (`WebCityPage`)**
  - **Files:** `database/migrations/2026_12_15_000007_create_web_city_pages_table.php`, `app/Models/WebCityPage.php`
  - **Scope:** Unique composite index `(company_id, slug)`.
  - **Verify:** `php artisan migrate --force`.

- **[x] [WEB-008] Migration & Model: `web_blogs` Table (`WebBlog`)**
  - **Files:** `database/migrations/2026_12_15_000008_create_web_blogs_table.php`, `app/Models/WebBlog.php`
  - **Scope:** Unique composite index `(company_id, slug)`.
  - **Verify:** `php artisan migrate --force`.

- **[x] [WEB-009] Seeder: `WebsiteContentSeeder` (Idempotent Backfill & Starter Data)**
  - **Files:** `database/seeders/WebsiteContentSeeder.php`, `database/seeders/DatabaseSeeder.php`
  - **Scope:** Backfill `show_print_position` on Apparel/Bags, ensure `Website` source in `masters_lead_sources`, seed starter banners, FAQs, testimonials, and 3 city pages (`Pune`, `Mumbai`, `Thane`).
  - **Verify:** Re-running seeder twice produces 0 duplicates.

---

## Phase 2: CRM Headless Public APIs, Validation & Security (`WEB-010` – `WEB-019`)

- **[x] [WEB-010] Infrastructure: Register `routes/api.php`, CORS (`config/cors.php`), API Security Middleware & Rate Limiters**
  - **Files:** `bootstrap/app.php`, `routes/api.php`, `config/cors.php`, `app/Providers/AppServiceProvider.php`
  - **Scope:** Define `website-read` (120/min), `website-lead` (10/min), and `website-track` (10/min) limiters; apply `SecurityHeadersMiddleware` & `InputSanitizationMiddleware` to API routes; restrict CORS to `uniqueworldmart.com` + local dev.
  - **Verify:** `php artisan route:list --path=api/public`.

- **[x] [WEB-011] Security: `VerifyWebsiteToken` Middleware (Fail-Closed) & `.env.example` Keys**
  - **Files:** `app/Http/Middleware/VerifyWebsiteToken.php`, `config/services.php`, `.env.example`
  - **Scope:** Constant-time `hash_equals` check on `X-Website-Token`; `503` fail-closed if token empty in production; `401` JSON on invalid/missing token.
  - **Verify:** PHPUnit test asserts `401` vs `200`.

- **[x] [WEB-012] API: `GET /api/public/health`, `GET /api/public/bootstrap` & `GET /api/public/categories`**
  - **Files:** `app/Http/Controllers/Api/WebsiteCatalogController.php` (`health`, `bootstrap`, `categories`), `tests/Feature/WebsiteCatalogApiTest.php`
  - **Scope:** Healthcheck (`200`), CRM logo/icon/4-color theme/stats/nav trees (`/bootstrap`), and full active categories directory (`/categories`).
  - **Verify:** `php artisan test --filter=WebsiteCatalogApiTest`.

- **[x] [WEB-013] API: `GET /api/public/home` (Banners, Featured, Trending, Clients, Testimonials, Blogs)**
  - **Files:** `app/Http/Controllers/Api/WebsiteCatalogController.php` (`home`), `tests/Feature/WebsiteCatalogApiTest.php`
  - **Verify:** Only active records returned; ordered by `sort_order`.

- **[x] [WEB-014] API: `GET /api/public/products` & `GET /api/public/products/search-suggest`**
  - **Files:** `app/Http/Controllers/Api/WebsiteCatalogController.php` (`products`, `searchSuggest`), `tests/Feature/WebsiteCatalogApiTest.php`
  - **Verify:** Pagination (`24/page`), inactive excluded, autocomplete top 6, all filter params tested.

- **[x] [WEB-015] API: `GET /api/public/products/{slug}` (Full Configurator Payload)**
  - **Files:** `app/Http/Controllers/Api/WebsiteCatalogController.php` (`productShow`), `tests/Feature/WebsiteCatalogApiTest.php`
  - **Verify:** Returns category flags, fabric, media, variants, `bulkPricing`, `customization_options`, `print_positions`, `specs_json`, related products; `404` on invalid slug.

- **[x] [WEB-016] API: CMS Endpoints (`GET /api/public/cms/faqs`, `clients`, `catalogs`, `city/{slug}`, `blogs`, `blogs/{slug}`, `sitemap-data`)**
  - **Files:** `app/Http/Controllers/Api/WebsiteCatalogController.php`, `tests/Feature/WebsiteCatalogApiTest.php`
  - **Verify:** `200` on active slugs, `404` on inactive/unknown slugs.

- **[x] [WEB-017] Validation & Service: `StoreWebsiteLeadRequest` & Unauthenticated `LeadService` Support**
  - **Files:** `app/Http/Requests/StoreWebsiteLeadRequest.php`, `app/Services/LeadService.php`
  - **Scope:** Validate Indian phone/email/GST/items[]/logo MIME (`png,jpg,jpeg,webp,pdf <= 5MB`; no `.svg` for XSS safety), support `Auth::user() === null` using explicit `company_id`.
  - **Verify:** PHPUnit validation tests (`422` on bad phone/MIME/empty items).

- **[x] [WEB-018] API: `POST /api/public/website-leads` (Lead + `lead_items` + `lead_attachments` + Auto Score) & CRM `Leads/Show.vue` Sample/UTM Badge**
  - **Files:** `app/Http/Controllers/Api/WebsiteLeadController.php`, `resources/js/Pages/Leads/Show.vue`, `tests/Feature/WebsiteLeadApiTest.php`
  - **Verify:** Creates `Lead` (`LD-YYYY-XXXX`), `lead_items`, `lead_attachments`, runs `LeadScoringService`, renders Sample/UTM badge in CRM, returns `201`.

- **[x] [WEB-019] API: `POST /api/public/track-status` (Sanitized Order/Quote Lookup)**
  - **Files:** `app/Http/Controllers/Api/PublicTrackingController.php`, `tests/Feature/PublicTrackingApiTest.php`
  - **Verify:** Requires matching `reference_number` + `phone`; never leaks margins/costs.

---

## Phase 3: CRM Admin UI & Website CMS (`WEB-020` – `WEB-027`)

- [x] **[WEB-020] CRM UI: Category Flags (`is_customizable`, `show_print_position`, `is_featured`), Banner & SEO Meta**
  - **Files:** `app/Http/Controllers/ProductCategoryController.php`, `resources/js/Pages/Products/Categories/Index.vue`
  - **Verify:** `php artisan test` + `npm run build` + Chrome test.

- [x] **[WEB-021] CRM UI: Product `specs_json` Key-Value Builder, `occasions_json` & SEO Meta**
  - **Files:** `app/Http/Controllers/ProductController.php`, `StoreProductRequest.php`, `UpdateProductRequest.php`, `resources/js/Pages/Products/Create.vue`, `Edit.vue`
  - **Verify:** `php artisan test` + `npm run build`.

- [x] **[WEB-022] CRM CMS Backend: `WebsiteCmsController` + RBAC (`marketing` module)**
  - **Files:** `app/Http/Controllers/WebsiteCmsController.php`, `routes/web.php`, `tests/Feature/WebsiteCmsTest.php`
  - **Verify:** `403` for unauthorized roles; `302` CRUD for authorized roles.

- [x] **[WEB-023] CRM CMS UI: Hero Banners Tab (`/website-cms`)**
  - **Files:** `resources/js/Pages/WebsiteCms/Index.vue`, `resources/js/Components/AppSidebar.vue`
  - **Verify:** `npm run build` + image upload works.

- [x] **[WEB-024] CRM CMS UI: Client Logos & Testimonials Tabs**
  - **Files:** `resources/js/Pages/WebsiteCms/Index.vue`
  - **Verify:** `npm run build` + CRUD persistence check.

- [x] **[WEB-025] CRM CMS UI: FAQs Tab**
  - **Files:** `resources/js/Pages/WebsiteCms/Index.vue`
  - **Verify:** `npm run build` + CRUD persistence check.

- [x] **[WEB-026] CRM CMS UI: City SEO Landing Pages Tab**
  - **Files:** `resources/js/Pages/WebsiteCms/Index.vue`
  - **Verify:** `npm run build` + slug uniqueness validation.

- [x] **[WEB-027] CRM CMS UI: Blog Articles Tab**
  - **Files:** `resources/js/Pages/WebsiteCms/Index.vue`
  - **Verify:** `npm run build` + publish toggle check.

---

## Phase 4: Next.js Core, Design System, JS State & Mobile Shell (`WEB-028` – `WEB-035`)

- [x] **[WEB-028] Scaffold Next.js App Router (`TypeScript strict`, Tailwind v4, `next.config.ts`) in `website/`**
  - **Files:** `website/package.json`, `tsconfig.json`, `next.config.ts`, `website/.env.example`
  - **Verify:** `npx tsc --noEmit` + `npm run build`.

- [x] **[WEB-029] TypeScript Contracts & Server-Only CRM API Client (`src/types/crm.ts`, `src/lib/crm-api.ts`)**
  - **Files:** `website/src/types/crm.ts`, `website/src/lib/crm-api.ts`
  - **Verify:** `npx tsc --noEmit` (0 `any` types).

- [x] **[WEB-030] Design System Tokens, Typography (`Plus Jakarta Sans` + `Inter`) & `UniqueStripe`**
  - **Files:** `website/src/app/layout.tsx`, `website/src/app/globals.css`, `website/src/components/UniqueStripe.tsx`
  - **Verify:** CRM 4-color tokens (`#0284C7`, `#DC2626`, `#16A34A`, `#F59E0B`) applied cleanly.

- [x] **[WEB-031] JS Module: Header Mega-Menu & Instant Search Autocomplete**
  - **Files:** `website/src/components/Header.tsx`, `website/src/components/MegaMenu.tsx`, `website/src/components/SearchBar.tsx`
  - **Verify:** Keyboard `Esc` closes menu; debounced search navigates to `/search?q=`.

- [x] **[WEB-032] Mobile Responsive Task: Slide-Over Mobile Nav Drawer (`390px` Touch UX)**
  - **Files:** `website/src/components/MobileNavDrawer.tsx`
  - **Scope:** `44px` minimum tap targets, expandable category accordions, zero horizontal scroll at `390px`.
  - **Verify:** Chrome `390×844` mobile check.

- [x] **[WEB-033] JS State Module: `QuoteBasketContext` (`localStorage` Persistence + MOQ Guard)**
  - **Files:** `website/src/context/QuoteBasketContext.tsx`, `website/tests/unit/quoteBasket.test.ts`
  - **Verify:** Unit test for add, duplicate merge, qty update (`>= MOQ`), remove, clear.

- [x] **[WEB-034] UI Component: Slide-Over `QuoteDrawer` & Header `Get Quote (N)` Counter**
  - **Files:** `website/src/components/QuoteDrawer.tsx`
  - **Verify:** Live badge update + keyboard focus trap.

- [x] **[WEB-035] Footer (`Unique World` Brand, City Links, Category Links) & `WhatsAppFloat` CTA**
  - **Files:** `website/src/components/Footer.tsx`, `website/src/components/WhatsAppFloat.tsx`
  - **Verify:** Dynamic CRM phone/email/WhatsApp number rendered.

---

## Phase 5: Discovery & Catalog Pages (`WEB-036` – `WEB-042`)

- [x] **[WEB-036] Homepage (`/`) — Hero Slider, Featured Categories, Trending & Bestsellers**
  - **Files:** `website/src/app/page.tsx`, `website/src/components/HeroSlider.tsx`, `website/src/components/ProductCard.tsx`
  - **Verify:** Strictly 1 `H1`, `next/image` lazy loading, `< 2.5s` load.

- [x] **[WEB-037] Homepage (`/`) — Industries Grid, Client Logos, Testimonials & Blog Strip**
  - **Files:** `website/src/components/IndustryGrid.tsx`, `website/src/components/TestimonialsSection.tsx`
  - **Verify:** Responsive 1/2/3/4 column breakpoints (`390px` & `1440px`).

- [x] **[WEB-038] Categories Directory Page (`/categories`)**
  - **Files:** `website/src/app/categories/page.tsx`
  - **Verify:** Parent + child category counts, clean URLs.

- [x] **[WEB-039] Category Listing Page (`/categories/[slug]`) + Pagination (`24/page`)**
  - **Files:** `website/src/app/categories/[slug]/page.tsx`, `website/src/components/CatalogGrid.tsx`, `website/src/components/Pagination.tsx`
  - **Verify:** `404` on invalid slug, canonical tag, pagination preserves filters.

- [x] **[WEB-040] Mobile Responsive Task: Filter Sidebar (`1440px`) & Filter Bottom-Sheet (`390px`)**
  - **Files:** `website/src/components/FilterSidebar.tsx`
  - **Scope:** Subcategory, Budget, Max MOQ, Fabric, Sort; smooth mobile slide-up filter drawer.
  - **Verify:** Chrome `390px` & `1440px` filter interaction check.

- [x] **[WEB-041] Occasion (`/occasions/[slug]`), Industry (`/industries/[slug]`) & Budget (`/budget/[band]`) Pages**
  - **Files:** `website/src/app/occasions/[slug]/page.tsx`, `website/src/app/industries/[slug]/page.tsx`, `website/src/app/budget/[band]/page.tsx`
  - **Verify:** Each route renders unique `H1` + canonical + `200` status.

- [x] **[WEB-042] Global Search Results Page (`/search`)**
  - **Files:** `website/src/app/search/page.tsx`
  - **Verify:** `noindex, follow` meta tag, clean empty state when no results.

---

## Phase 6: Product Detail, JS Calculators, Modals & Validation (`WEB-043` – `WEB-049`)

- [x] **[WEB-043] Product Detail Page (`/products/[slug]`) — Gallery, Zoom Lightbox & Spec PDF**
  - **Files:** `website/src/app/products/[slug]/page.tsx`, `website/src/components/ProductGallery.tsx`
  - **Verify:** Thumbnail switching, lightbox modal (`Esc` close), Spec PDF download link.

- [x] **[WEB-044] Dynamic Category-Driven Specs & Variant Selector (`ProductSpecs.tsx`)**
  - **Files:** `website/src/components/DynamicSpecsCard.tsx`, `website/src/components/VariantSelector.tsx`
  - **Verify:** Apparel shows Fabric; Pen hides Fabric & shows Body Color; `specs_json` table renders.

- [x] **[WEB-045] JS Logic & UI: Interactive Bulk Tier Calculator (`pricing.ts` + `BulkCalculator.tsx`)**
  - **Files:** `website/src/lib/pricing.ts`, `website/src/components/BulkCalculator.tsx`, `website/tests/unit/pricing.test.ts`
  - **Scope:** Live qty input validation (`qty >= product.moq` inline error if lower), percentage & flat-price slab math, per-unit savings.
  - **Verify:** Vitest unit tests + live Chrome math check.

- [x] **[WEB-046] JS Logic & UI: Dynamic Branding Estimator, Print Position & Sample Toggle**
  - **Files:** `website/src/components/BrandingConfigurator.tsx`
  - **Scope:** Shown only if `is_customizable`; Print Position shown only if `show_print_position`; computes setup + unit cost.
  - **Verify:** Pen hides Print Position; Consumable hides entire branding card.

- [x] **[WEB-047] Mobile Responsive Task: Product Detail Sticky Bottom CTA Bar (`390px`)**
  - **Files:** `website/src/components/MobileProductStickyBar.tsx`
  - **Verify:** Price + `Add to Quote` fixed cleanly at bottom on `390px` without overlapping footer.

- [x] **[WEB-048] Single-Product `Enquire Now` Modal + Client Validation**
  - **Files:** `website/src/components/QuickEnquiryModal.tsx`, `website/src/lib/validators.ts`
  - **Scope:** Real-time validation (Name min 2 chars, Indian 10-digit phone, Email format, Qty >= MOQ), loading spinner, error alert, success state.
  - **Verify:** Invalid inputs blocked inline; valid submit creates CRM Lead.

- [x] **[WEB-049] Next.js BFF Route Handlers (`GET /api/search-suggest`, `POST /api/quote`, `POST /api/track`) + Anti-Spam Honeypot**
  - **Files:** `website/src/app/api/search-suggest/route.ts`, `website/src/app/api/quote/route.ts`, `website/src/app/api/track/route.ts`
  - **Verify:** Rejects filled honeypot, injects `X-Website-Token` server-side only.

---

## Phase 7: Quote Basket, Tracker & Individual Trust Pages (`WEB-050` – `WEB-058`)

- **[WEB-050] Quote Basket Page (`/quote-basket`) — Item List, Qty Edit & Optional Logo Upload Validation**
  - **Files:** `website/src/app/quote-basket/page.tsx`, `website/src/components/LogoUploader.tsx`
  - **Scope:** Client + server validation for `logo_file` (`PNG/JPG/WEBP/PDF <= 5MB`; `.svg` disallowed) with preview & remove button, per-item qty/branding edit, inline error messages.
  - **Verify:** Oversized/bad-MIME file rejected with clear message; valid submit redirects to `/quote-thank-you`.

- **[WEB-051] Quote Thank-You Page (`/quote-thank-you`) & WhatsApp Handoff**
  - **Files:** `website/src/app/quote-thank-you/page.tsx`
  - **Verify:** Displays `LD-YYYY-XXXX` reference + pre-filled WhatsApp follow-up button.

- **[WEB-052] Live Order / Quotation Status Tracker (`/track-order`) + Validation**
  - **Files:** `website/src/app/track-order/page.tsx`
  - **Verify:** Validates ref + phone format; displays milestone stepper or clean "Not Found" error.

- **[WEB-053] About Us Page (`/about`)**
  - **Files:** `website/src/app/about/page.tsx`
  - **Verify:** Company story, manufacturing/branding capabilities, single `H1`, HTTP 200.

- **[WEB-054] Clients Page (`/clients`)**
  - **Files:** `website/src/app/clients/page.tsx`
  - **Verify:** Renders `web_clients` logos + `web_testimonials`, HTTP 200.

- **[WEB-055] Downloadable E-Catalogs Page (`/catalogs`)**
  - **Files:** `website/src/app/catalogs/page.tsx`
  - **Verify:** Lists downloadable product/category PDF brochures, HTTP 200.

- **[WEB-056] Contact Us Page (`/contact`) + Validated Inquiry Form**
  - **Files:** `website/src/app/contact/page.tsx`
  - **Verify:** Address, phone, email, map, validated contact form creating CRM Lead.

- **[WEB-057] FAQs Page (`/faqs`) — Accessible Accordion (`Keyboard + ARIA`)**
  - **Files:** `website/src/app/faqs/page.tsx`, `website/src/components/FaqAccordion.tsx`
  - **Verify:** Category tabs + `aria-expanded` accordion + `FAQPage` JSON-LD.

- **[WEB-058] Legal & Error Pages (`/privacy-policy`, `/terms`, `not-found.tsx`, `error.tsx`)**
  - **Files:** `website/src/app/privacy-policy/page.tsx`, `terms/page.tsx`, `not-found.tsx`, `error.tsx`
  - **Verify:** Custom branded 404 & error recovery UI return proper HTTP status.

---

## Phase 8: SEO, Geo-Pages, Blog & Analytics (`WEB-059` – `WEB-062`)

- **[WEB-059] City SEO Landing Pages (`/corporate-gifts-supplier-in-[city]`)**
  - **Files:** `website/src/app/corporate-gifts-supplier-in-[city]/page.tsx`
  - **Verify:** Unique `H1`, dynamic metadata, pre-filled city Quote CTA, `404` on unknown city.

- **[WEB-060] Blog Listing (`/blog`) & Blog Article Detail (`/blog/[slug]`)**
  - **Files:** `website/src/app/blog/page.tsx`, `website/src/app/blog/[slug]/page.tsx`
  - **Verify:** Paginated blog grid, `Article` JSON-LD, `404` on unknown slug.

- **[WEB-061] Dynamic `/sitemap.xml` (`sitemap.ts`), `/robots.txt` (`robots.ts`) & `JsonLd.tsx`**
  - **Files:** `website/src/app/sitemap.ts`, `website/src/app/robots.ts`, `website/src/components/JsonLd.tsx`
  - **Verify:** Valid XML sitemap, `Organization`/`Product`/`BreadcrumbList`/`FAQPage`/`Article` schemas pass `JSON.parse`.

- **[WEB-062] JS Module: `UtmTracker.tsx` & Optional GA4/GTM Loader**
  - **Files:** `website/src/components/UtmTracker.tsx`, `website/src/app/layout.tsx`
  - **Verify:** `?utm_source=google` persisted to CRM `leads` row on submit.

---

## Phase 9: 4-Layer Real Verification & Hostinger Go-Live (`WEB-063` – `WEB-068`)

- **[WEB-063] CRM Full PHPUnit Suite (`php artisan test` + API Suites)**
  - **Verify:** `100%` pass rate across existing + new Website API & CMS tests.

- **[WEB-064] Next.js TypeScript, Lint, Unit Tests & Production Build**
  - **Verify:** `npx tsc --noEmit`, `npm run lint`, `npm run test:unit`, `npm run build` (`0` errors).

- **[WEB-065] Playwright Automated E2E Suite (`website/tests/e2e/`)**
  - **Files:** `website/playwright.config.ts`, `tests/e2e/catalog-dynamic.spec.ts`, `tests/e2e/quote-to-crm.spec.ts`
  - **Verify:** Apparel vs Pen vs Consumable, Bulk Calculator math, Quote Basket + Logo submit -> MySQL `leads` check.

- **[WEB-066] Live Google Chrome Desktop (`1440px`) & Mobile (`390px`) Visual & Console Audit**
  - **Verify:** Zero broken images, zero horizontal overflow on `390px`, `0` console errors, `0` page errors.

- **[WEB-067] Security, Performance (`< 2.5s` LCP) & Language Compliance Audit**
  - **Verify:** `X-Website-Token` absent from client bundle, honeypot/rate-limit active, `0` Devanagari characters in codebase.

- **[WEB-068] Hostinger Business Deployment (`uniqueworldstore.in` + `uniqueworldmart.com`) & Search Console**
  - **Files:** `docs/WEBSITE_HOSTINGER_DEPLOYMENT.md`
  - **Verify:** HTTPS live on both domains, smoke test Lead reaches CRM, `sitemap.xml` submitted to Google Search Console.

---

## Phase 10: Dedicated 360° Security Hardening (`WEB-069` – `WEB-072`)

- **[WEB-069] Security: Next.js Security Headers & Content-Security-Policy (`next.config.ts`)**
  - **Files:** `website/next.config.ts`
  - **Scope:** Configure `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, and CSP allowing self + CRM image origin + WhatsApp/GTM.
  - **Verify:** `curl -I` confirms all 6 security headers on Next.js responses.

- **[WEB-070] Security: `isomorphic-dompurify` HTML Sanitization for CMS Blog & City Pages**
  - **Files:** `website/src/lib/sanitizeHtml.ts`, `website/src/app/blog/[slug]/page.tsx`, `website/src/app/corporate-gifts-supplier-in-[city]/page.tsx`
  - **Scope:** Strip `<script>`, `onerror=`, `javascript:` URIs before rendering `body_html` / `intro_html`.
  - **Verify:** Vitest XSS payload test confirms `<script>` stripped cleanly.

- **[WEB-071] Security: BFF Origin/CSRF Check, Time-Trap Anti-Bot & `/api/revalidate` Secret Guard**
  - **Files:** `website/src/app/api/quote/route.ts`, `website/src/app/api/track/route.ts`, `website/src/app/api/revalidate/route.ts`
  - **Scope:** Reject cross-origin POSTs (`403`), reject `< 2000ms` bot submits, verify `REVALIDATE_SECRET` via `hash_equals`.
  - **Verify:** Automated tests verify cross-origin `403`, time-trap rejection, and invalid revalidate secret `401`.

- **[WEB-072] Security: Dependency Vulnerability Audit (`composer audit` & `npm audit`) + Secret Scan**
  - **Verify:** `composer audit` (CRM) and `npm audit --audit-level=high` (Next.js) pass with 0 critical/high vulnerabilities; grep confirms `CRM_API_TOKEN` absent from `website/.next/static/`.
