# Website Engineering & Operating Rules (`uniqueworldmart.com`)

> **Scope:** Mandatory rules governing all work on `uniqueworldmart.com` (Next.js App Router) and its headless backend endpoints in `uniqueworldstore.in` (Laravel 13 CRM) from first migration to final Hostinger deployment.

---

## 1. Architecture & Boundary Rules
1. **Single Source of Truth (Database):**
   - Only the **CRM (`uniqueworldstore.in`)** may create or run database migrations (`database/migrations/`) and seeders (`database/seeders/`).
   - The Next.js storefront (`website/`) **never** runs SQL directly and **never** writes directly to MySQL; all reads and writes go through the CRM Headless API (`GET/POST /api/public/*`).
2. **Secret Protection (BFF Proxy Pattern):**
   - `WEBSITE_API_TOKEN` is **server-only** (`process.env.CRM_API_TOKEN`, never `NEXT_PUBLIC_*`).
   - Browser components **never** call `uniqueworldstore.in/api/public/*` directly with a token. All client mutations (Quote Basket submit, Enquire Now, Contact Form, Order Tracking) post to Next.js Route Handlers (`/api/quote`, `/api/track`), which validate honeypot/input and forward server-to-server with `X-Website-Token`.
3. **Brand Asset Reuse:**
   - Must reuse the CRM's Unique World logo (`unique-world-logo.jpg`), icon (`unique-world-icon.png`), company profile, and 4-color brand palette (`#0284C7`, `#DC2626`, `#16A34A`, `#F59E0B`) delivered via `GET /api/public/bootstrap`. Never hardcode placeholder company names, phone numbers, or dummy logos.
4. **Dynamic Category Rule (Zero Hardcoding):**
   - Never write `if (category.slug === 't-shirts')` or `if (category.slug === 'pens')`. All UI behavior (Fabric specs, Variant dimension label, Customizable branding estimator, Print position selector, Kit badge, Flexible `specs_json`) MUST be driven by `product_categories` flags and product relations.

---

## 2. Code Quality & Strict English Rules
5. **Strict English in Software & UI:** Zero Marathi/Devanagari characters in `website/src/`, `app/`, `resources/`, `routes/`, `config/`, or `database/`.
6. **TypeScript Strictness (`website/`):** `strict: true` in `tsconfig.json`, zero `any` types on API contracts, shared interfaces in `src/types/crm.ts`.
7. **UI/UX Compliance:** Every page and component MUST comply with [UI_UX_DESIGN_SYSTEM.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/UI_UX_DESIGN_SYSTEM.md) — no generic AI-template cards, no missing loading/empty/error states, no layout shifts (`CLS < 0.1`).
8. **SEO Compliance:** Every public page MUST have **strictly 1 `<h1>`**, unique `<title>` + `<meta name="description">`, `<link rel="canonical">`, OpenGraph tags, and valid JSON-LD where applicable ([SEO_AND_CONTENT_SPEC.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/SEO_AND_CONTENT_SPEC.md)).

---

## 3. Verification & Definition of Done (No Shortcuts)
9. **No `php -l` Only Verification:** Syntax checks alone are never sufficient. Every completed task MUST pass:
   - CRM backend: `php artisan test` (100% pass rate, 0 failures)
   - Next.js frontend: `npx tsc --noEmit` + `npm run build` (0 errors)
   - Real browser E2E (Playwright / Live Google Chrome at `1440px` desktop & `390px` mobile) with 0 console errors and 0 page errors
   - Live MySQL `unique_crm` persistence check for write flows.
10. **Task Tracking Discipline:** Update [PROGRESS.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/PROGRESS.md) and check off acceptance criteria in [WEBSITE_TASKS.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/WEBSITE_TASKS.md) only after all verification checks pass.
