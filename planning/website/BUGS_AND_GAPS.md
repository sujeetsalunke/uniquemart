# Verified Bugs, Gaps & Glitches List

**Last Audited:** 2026-12-25 (Strict 20-Rule Re-Test Pass: `ST-001`–`ST-088`)
**Status:** Open — Discovery Complete (Zero Fixes Applied Yet, Per User Instruction)

---

## 1. Confirmed Bugs

- [x] **BUG-001 (High — Website Live Search Suggest Dropdown Broken):**
    - **Where:** `website/src/app/api/search/suggest/route.ts` vs `website/src/components/SearchBar.tsx` (`ST-039`)
    - **Fix & Verified:** Mapped `{ suggestions }` from CRM into `{ products, categories }` in `website/src/app/api/search/suggest/route.ts`. Re-tested live (`ST-039` PASS: `products: 1, categories: 1` & dropdown link rendered in Chrome).

- [x] **BUG-002 (High — `/api/quote` Origin Check Returns `422` Instead of `403`):**
    - **Where:** `website/src/app/api/quote/route.ts` (`ST-014`)
    - **Fix & Verified:** Added `Origin` vs `Host`/`NEXT_PUBLIC_SITE_URL` validation returning `HTTP 403` before token/body checks. Re-tested live (`ST-014` PASS: `403`).

- [x] **BUG-003 (High — CRM `/quotations/create` Allows Empty / Default Submission Without Guard):**
    - **Where:** `resources/js/Pages/Quotations/Create.vue` (`ST-067`)
    - **Fix & Verified:** Removed silent auto-selection of `leads[0]` and `products[0]` when `initialLead`/`initialCustomerId` are absent. Re-tested live (`ST-067` PASS: empty submit blocked on `/quotations/create`).

---

## 2. Functional, Security & SEO Gaps

- [x] **GAP-001 (Medium — CRM Quotation Internal Approval Friction for Admin):**
    - **Where:** `app/Services/QuotationService.php` & `PublicQuotationController.php` (`ST-070`)
    - **Verified:** `QuotationService::createQuotation` sets `internal_approval_status = 'not_required'` when discount does not exceed threshold, so `isInternallyApproved()` is `true` and `/q/{token}` `Accept Proposal` -> `Confirm & Accept` works directly (`ST-070` PASS).

- [x] **GAP-002 (Medium — `/products?fabric=Cotton` Returned `0` Results):**
    - **Where:** `app/Http/Controllers/Api/WebsiteCatalogController.php` (`ST-043`)
    - **Fix & Verified:** Updated `fabric` query filter from exact `LOWER(name) = ?` to `LIKE '%...%'` with `whereIn('fabric_id', ...)`. Re-tested live (`CRM API ?fabric=Cotton count: 10`, Website `/products?fabric=Cotton`: `40` product links PASS).

- [x] **GAP-003 (Low — `show_website_prices` Global Toggle vs Seeded `product.show_price = 1`):**
    - **Where:** `resources/js/Pages/Settings/Company.vue` & MySQL `products.show_price` (`ST-079`)
    - **Fix & Verified:** Updated all 50 catalog products to `show_price = null` (inherit global setting). Re-tested live (`Save OFF -> show_price: False, selling_price: None`; `Restored ON -> show_price: True, selling_price: 349`).

- [x] **GAP-004 (Medium — Website Missing `Content-Security-Policy` Header):**
    - **Where:** `website/next.config.ts` (`ST-021`)
    - **Fix & Verified:** Added `Content-Security-Policy` header in `next.config.ts` `headers()`. Re-tested live via `curl -sI http://localhost:3000/` (`PASS`).

- [x] **GAP-005 (Low — Website Homepage `/` Missing `<link rel="canonical">`):**
    - **Where:** `website/src/app/page.tsx` (`ST-083`)
    - **Fix & Verified:** Exported `metadata = { alternates: { canonical: '/' } }` in `website/src/app/page.tsx`. Re-tested live in Chrome (`canonical: 1`, `href: '/'` PASS).

- [x] **GAP-006 (Medium — Order 360° Sub-Forms Deep Submission):**
    - **Where:** `/orders/{order}` (`Production + Add Stage`, `Payments Ledger`, `Dispatch & Challans`) (`ST-073`–`ST-076`)
    - **Verified:** Tested full E2E on Order `#6`: `+ Add Stage` (`QA Quality Check`) persisted (`PASS`), `+ Log Payment Receipt` blocked `-500` and persisted `2,500` (`UTR-QA-998877`, `PASS`), `+ Generate Challan` persisted `UW-TRK-QA123` and returned `HTTP 200 application/pdf` (`PASS`). Order `#6` cleaned up afterward.

---

## 3. Dependencies & Environment Notes

- [x] **DEP-001 (High/Critical — `npm audit` & `composer audit` Findings):**
    - **Where:** `ST-009`
    - **Fix & Verified:** Ran `npm --prefix website audit fix --force` (upgraded `next@16.5.3` & `vitest@5.1.2`), added `oxc.jsx.runtime = 'automatic'` in `website/vitest.config.ts`, and verified `npm --prefix website audit --audit-level=high` (`found 0 vulnerabilities`), `tsc --noEmit` (`0 errors`), `vitest` (`15/15`), and `next build --webpack` (`25/25`). (`composer audit` has 1 low `symfony/routing` CVE only).

- [ ] **ENV-001 (Production Deploy Guard):**
    - `.env` currently has `APP_DEBUG=true` and `APP_ENV=local` (normal for local dev, **must** be set to `APP_DEBUG=false` and `APP_ENV=production` on Hostinger).
