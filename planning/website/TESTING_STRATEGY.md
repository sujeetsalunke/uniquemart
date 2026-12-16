# Real 4-Layer Testing & Verification Strategy (`uniqueworldmart.com`)

> **Core Rule:** `php -l` or "it looks good" is **never** accepted as testing. Every feature MUST pass real automated + live browser + database verification.

---

## Layer 1: CRM Backend & Headless API Tests (`php artisan test`)
- **Database:** `RefreshDatabase` + real MySQL `unique_crm` migration & seeder checks (`php artisan migrate:status`).
- **Required PHPUnit Suites:**
  1. `WebsiteCatalogApiTest.php`:
     - Token enforcement (`401` on missing/bad `X-Website-Token`).
     - `/bootstrap` returns CRM logo, icon, 4-color theme, active categories, industries.
     - `/products` pagination, budget/occasion/industry/keyword filters, inactive products excluded.
     - `/products/{slug}` returns variants, `product_bulk_pricing`, `customization_options`, `print_positions`, `specs_json`, and `404` on invalid slug.
  2. `WebsiteLeadApiTest.php`:
     - Unauthenticated `POST /api/public/website-leads` with valid token creates `Lead` (`LD-YYYY-XXXX`), `lead_items`, `lead_attachments` (logo file), and triggers `LeadScoringService`.
     - Invalid phone/missing required fields return `422`.
     - Invalid file MIME (e.g. `.exe`/`.php`) rejected with `422`.
  3. `PublicTrackingApiTest.php`:
     - Matching `reference_number` + `phone` returns sanitized milestones (no internal cost/margin leakage).
     - Mismatched phone returns `404`.
  4. `WebsiteCmsTest.php`:
     - RBAC authorization (`403` for unauthorized roles, `200/302` for `marketing`/`admin`/`super_admin`).
     - Full CRUD + file upload validation for Banners, Clients, Testimonials, FAQs, City Pages, Blogs.

---

## Layer 2: Next.js TypeScript, Build & Unit Tests (`website/`)
- `npx tsc --noEmit` → Strictly `0` TypeScript errors.
- `npm run lint` → Strictly `0` ESLint errors.
- `npm run build` → Production Next.js SSR/ISR build completes with `0` errors.
- Unit tests (Vitest) for pure business logic:
  - `bulkPricingCalculator.test.ts`: Tests MOQ floor, percentage vs flat-price bulk tiers, customization setup + unit cost math.

---

## Layer 3: Real Playwright & Live Google Chrome E2E Testing
- **Viewports Tested:** Desktop (`1440 × 900`) and Mobile (`390 × 844`).
- **End-to-End Journeys Verified in Live Chrome:**
  1. **Brand & Home Verification:** Unique World CRM logo renders (`naturalWidth > 0`), 4-color stripe visible, zero broken images, `< 2.5s` local load, 0 console/page errors.
  2. **Dynamic Category Behavior:**
     - Open Apparel product → Fabric specs + Print Position selector visible.
     - Open Pen/Stationery product → Fabric specs & Print Position hidden; Laser/UV Branding + Bulk Calculator work.
     - Open Consumable (`is_customizable = false`) → Branding estimator hidden.
  3. **Bulk Calculator Math:** Change qty from `50` to `250` → unit price & savings update live.
  4. **Quote Basket → CRM MySQL Verification:**
     - Add 2 products to Quote Basket → header badge updates to `Get Quote (2)`.
     - Go to `/quote-basket`, upload test PNG logo, fill contact details, submit.
     - Verify `/quote-thank-you?ref=LD-...` renders.
     - **Verify in Live MySQL (`unique_crm`) & CRM UI (`127.0.0.1:8000/leads`):** Lead exists with `source = Website`, 2 `lead_items`, and uploaded logo in `lead_attachments`!
  5. **Honeypot Anti-Spam:** Filling hidden honeypot returns rejection and creates `0` leads in DB.
  6. **Order Tracker:** Enter real `ORD-...` + phone on `/track-order` → milestone stepper renders accurately.

---

## Layer 4: SEO, Accessibility & Security Audit
- Verify every route (`/`, `/categories/...`, `/products/...`, `/corporate-gifts-supplier-in-pune`, `/blog`, `/faqs`) has:
  - Strictly **1 `<h1>`**
  - Non-empty `<title>` & `<meta name="description">`
  - Valid `<link rel="canonical">`
  - Valid JSON-LD (`JSON.parse` passes)
- Verify `/sitemap.xml` returns `200` XML and `/robots.txt` returns `200` text.
- Verify `X-Website-Token` never appears in browser HTML, JS bundles, or client network requests.
- Verify `0` Devanagari characters in `website/src/`, `app/`, `resources/`, `routes/`.
