# 100% Strict Product-Level Testing Rules (Website + CRM Portal)

**Sources Consolidated:**
- Project Docs: [TESTING_STRATEGY.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/TESTING_STRATEGY.md), [SECURITY_ARCHITECTURE.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/SECURITY_ARCHITECTURE.md), [WEBSITE_RULES.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/WEBSITE_RULES.md), [TEST_SCOPE_AND_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/docs/audits/TEST_SCOPE_AND_PLAN.md)
- Skills Enforced: `webapp-testing`, `tdd-workflow`, `security-auditor`, `ui-a11y`, `empirical-validation`, `systematic-debugging`, `verifier`

**Zero-Tolerance Policy:** No test may be marked `[x]` without empirical proof (command output, DB state, HTTP status, or Chrome Playwright assertion/screenshot).

---

## A. Core Execution & Validation Rules

### Rule 1: Hard Assertions Mandatory (No Silent Zeros)
- Every automated or Playwright check MUST use strict assertions (`assert count > 0`, `assert status == 200`, `assert expected in body`).
- If any check returns `0`, `False`, or empty output unexpectedly, the run MUST halt and fail immediately (`exit 1`) — never skip or gloss over a `0` result.

### Rule 2: "Tab/Modal Opened" ≠ "Tested" (Full Submit + Reload Persistence)
- Opening a tab (`Artwork`, `Production`, `Payment`, `Dispatch`) or modal (`Add Brand`, `Lost Reason`) does NOT count as tested.
- You MUST fill all relevant fields (required + optional), click Submit, **reload the page**, and assert both UI rendering AND live MySQL persistence.

### Rule 3: 3-Way Form Validation Rule (Every Form)
Every form on Website and CRM MUST pass all 3 checks:
1. **Empty Submit:** Missing required fields MUST trigger visible validation errors or HTML5 `:invalid` block.
2. **Invalid / Boundary Data:** 9-digit phone, malformed email, `qty < MOQ`, negative/over-balance payment, `discount > 100%`, oversized (`> 5MB`) or disallowed file MIME MUST be rejected (`422`) without a `500` error.
3. **Valid Submit:** Valid data MUST persist cleanly and show user feedback.

### Rule 4: Cross-Module Relation & Math Proof
Every action MUST be verified on its downstream module:
- Website Contact / Quote Basket → CRM `/leads` + `lead_items` (SKU, color, size, qty, branding) + `lead_attachments`.
- Lead Assign → Visible in assigned Telecaller login (`Own` scope isolation) + comment/follow-up persistence.
- Lead Convert → Customer created in `/customers` with Lead link intact.
- Quotation Approve + Client Accept (`/q/{token}`) → Order creation unlocked (`/orders/create`).
- Order Payment → `paid_amount` and `balance_due` match exact arithmetic (`total - paid`).
- Order Dispatch Tracking ID → Live status & tracking number visible on Website `/track-order`.
- Product `brand_id` & `media.color_name` → Website Filters (`/products?brand=&color=`) & PDP Color-to-Image Switch.

### Rule 5: Double-Submit & Idempotency Guard
- Clicking Submit twice rapidly (or refreshing after POST) on Lead/Quote/Order/Payment forms must NOT create duplicate records or double-charge balances.

### Rule 6: Dynamic Category Behavior (Zero Hardcoding)
- Verify Apparel (`show_fabric_spec=true`) shows Fabric & Print Position; Stationery (`show_fabric_spec=false`) hides Fabric; Non-customizable (`is_customizable=false`) hides Branding Estimator.
- Never hardcode `category.slug === ...` conditionals in UI logic.

---

## B. Security, Anti-Bot, RBAC & Data Protection Rules

### Rule 7: BFF Token & Secret Isolation
- `WEBSITE_API_TOKEN` / `CRM_API_TOKEN` MUST remain server-only and NEVER appear in browser HTML, JS bundles, or client network requests.
- `VerifyWebsiteToken` MUST return `401` on missing/invalid `X-Website-Token` (and `503` in production if empty).
- Verify `APP_DEBUG=false` and `APP_ENV=production` readiness check (no stack traces leaked).

### Rule 8: Anti-Spam, Honeypot, Time-Trap & Rate Limits
- Hidden honeypot (`website_url_hp` filled) MUST be rejected and create **0 leads** in MySQL.
- Minimum Time-Trap (`< 2000ms` submit) MUST be rejected.
- BFF `POST /api/quote` and `POST /api/track` with mismatched `Origin`/`Referer` MUST return `403`.
- Public rate limits (`website-read` 120/min, `website-lead` 10/min, `website-track` 10/min) must be active.

### Rule 9: RBAC, Scope Isolation & IDOR Enforcement (`security-auditor`)
- Unauthenticated access to CRM routes MUST redirect (`302`) to `/login`.
- Non-admin roles (`Telecaller`, `Production`, `Accounts`) MUST receive `403 Forbidden` on unauthorized Admin/Settings/Roles/Masters mutations.
- `Own` vs `Company` scope isolation must be verified (Telecaller sees only own/assigned records when scoped to `Own`).
- Cross-company / unauthorized ID access (IDOR) MUST return `403` or `404`.
- Missing CSRF token on CRM `POST`/`PUT`/`DELETE` MUST return `419`.

### Rule 10: Upload Hardening, XSS, SQLi & Security Headers
- Anonymous `logo_file` upload MUST **block `.svg`, `.php`, `.exe`** (`422`) and allow only `png, jpg, jpeg, webp, pdf <= 5MB`.
- CMS HTML fields (`web_city_pages.intro_html`, `web_blogs.body_html`) and user inputs (`<script>alert(1)</script>`) MUST be sanitized/escaped.
- SQLi payloads (`' OR 1=1 --`) MUST be parameterized with zero `500` errors.
- Next.js responses MUST include security headers (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `CSP`).

### Rule 11: Order Tracker Enumeration Guard
- `/api/public/track-status` and `/track-order` MUST require exact `reference_number` + full 10-digit normalized `phone` match; wrong phone MUST return generic `404` and NEVER expose internal costs, margins, or full PII.

---

## C. Quality, SEO, Accessibility, Assets & Performance Rules

### Rule 12: Zero Console Errors, Zero 4xx/5xx & Zero Broken Assets
- Every tested page on Desktop (`1440×900`) and Mobile (`390×844`) MUST have:
  - `console.error === 0`, `pageerror === 0`, unexpected HTTP `>= 400 === 0`
  - Broken images (`complete && naturalWidth === 0`) `=== 0`
  - Unique World brand logo (`unique-world-logo.jpg`) & 4-color brand palette intact.

### Rule 13: File Uploads, PDFs & Report Exports Verification
- Every uploaded file (Product photo, Artwork proof, Customer document, Quote logo) MUST load with HTTP `200`.
- Every generated PDF (`Quotation PDF`, `Catalog PDF`, `Dispatch Challan PDF`) MUST return `HTTP 200` with `Content-Type: application/pdf` and non-empty bytes.
- Report exports & figures MUST reconcile against source DB records; Audit Logs MUST record critical mutations.

### Rule 14: SEO, Structured Data & Strict English Rules
- Every public route (`/`, `/categories/...`, `/products/...`, `/corporate-gifts/...`, `/blog`, `/faqs`) MUST have:
  - Strictly **1 `<h1>`**, unique `<title>` + `<meta name="description">`, valid `<link rel="canonical">`, valid JSON-LD (`JSON.parse` passes).
  - `/sitemap.xml` (`200` XML) and `/robots.txt` (`200` text).
- **Strict English Check:** `0` Marathi/Devanagari characters in `website/src/`, `app/`, `resources/`, `routes/`, `database/`.

### Rule 15: WCAG 2.2 AA & Mobile Ergonomics (`ui-a11y`)
- **Zero Horizontal Overflow:** `document.documentElement.scrollWidth <= window.innerWidth` on `390×844` mobile across all key pages.
- **Touch Targets & Overlaps:** Minimum `44×44px` tap targets on primary mobile controls; no sticky bar overlapping CTAs or WhatsApp button.
- **Alt, Labels & Focus:** Every `<img>` MUST have `alt`; every icon-only button MUST have `aria-label`; every visible input MUST have a label or `aria-label`; keyboard `Tab` focus must remain visible.

---

## D. Build, Regression, Database & Teardown Rules

### Rule 16: Full Automated Build & Unit Gate (Never `php -l` Only)
- CRM: `php artisan test` (100% pass), `npm run build` (0 errors).
- Website: `npx tsc --noEmit` (0 errors), `npm --prefix website test` (Vitest 100% pass), `npm --prefix website run build` (0 errors).

### Rule 17: Live MySQL Integrity & Migration Check
- Because PHPUnit uses SQLite `:memory:`, every release MUST also verify **live MySQL `unique_crm`**: `php artisan migrate:status` (0 pending migrations), 0 orphan foreign-key rows, and `php artisan system:verify` (if available).

### Rule 18: Bug -> TDD Regression Lock (`tdd-workflow` + `systematic-debugging`)
- Whenever a bug is found, DO NOT patch blindly or tweak the test script to pass.
- Diagnose root cause -> write a failing automated test reproducing the bug (**RED**) -> fix production code (**GREEN**) -> re-run full suite + Live Chrome verification.

### Rule 19: Cache & Freshness Verification + Dependency Audit
- After updating products, brands, colors, prices, or `show_website_prices` in CRM, verify the Website reflects the update cleanly after revalidation.
- Before production deploy, run `composer audit` (CRM) and `npm --prefix website audit --audit-level=high` (Website) + secret-leak scan.

### Rule 20: Safe Synthetic Execution & Clean Teardown
- Never trigger real external emails, WhatsApp, payments, or shipments during automated tests; use clearly labeled synthetic records (`QA` / `[AUDIT-TEST]`).
- At the end of every test run, delete all temporary QA records and verify exact baseline DB counts (`50` products, `56` categories, `15` brands, `0` QA transactions).
