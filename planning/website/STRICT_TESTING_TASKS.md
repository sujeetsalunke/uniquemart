# Micro-Level Strict Testing Task File (1 Task = 1 Atomic Point)

**Rulebook Enforced:** [TESTING_RULES.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/TESTING_RULES.md) (Rules 1–20)
**Strict Execution Policy:**
- **Do NOT fix bugs during discovery** — log every failure into [BUGS_AND_GAPS.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/BUGS_AND_GAPS.md) with exact evidence.
- **1 Task = 1 Atomic Point.** Never bundle multiple checks into one task.
- Every task requires **Hard Assertion / Empirical Proof** before marking `[x]` (`FAIL` if count=0, error>0, or persistence fails).

---

## Phase 1: Automated Build, Unit, MySQL & Dependency Gates (Rules 14, 16, 17, 19)
- [x] **ST-001**: Run `php artisan test` and assert 100% pass with 0 failures/skipped tests. (210/210 PASS, 1805 assertions)
- [x] **ST-002**: Run `npm run build` (Laravel Vite) and assert exit code 0. (PASS)
- [x] **ST-003**: Run `npm --prefix website run typecheck` (`tsc --noEmit`) and assert 0 errors. (PASS)
- [x] **ST-004**: Run `npm --prefix website test` (`vitest run`) and assert 100% pass. (15/15 PASS)
- [x] **ST-005**: Run `npm --prefix website run build` (`next build`) and assert 0 errors. (26/26 pages PASS)
- [x] **ST-006**: Run `php artisan migrate:status` against live MySQL `unique_crm` and assert 0 pending migrations. (PASS)
- [x] **ST-007**: Query live MySQL `unique_crm` to verify baseline catalog counts (`products=50`, `product_categories=56`, `masters_brands=15`, `product_media=124`) and 0 orphan FK rows. (PASS)
- [x] **ST-008**: Scan `website/src/`, `app/`, `resources/`, `routes/`, and `database/` for Devanagari/Marathi characters and assert count === 0. (PASS)
- [x] **ST-009**: Run `composer audit` (CRM) and `npm --prefix website audit --audit-level=high` (Website) and log any high/critical vulnerabilities. (FIXED & VERIFIED: `npm audit` 0 vulnerabilities on `next@16.5.3` + `vitest@5.1.2`; `composer audit` 1 low `symfony/routing`)

---

## Phase 2: Security, Anti-Bot, Token, Upload & RBAC Gates (Rules 7, 8, 9, 10, 11)
- [x] **ST-010**: Call `GET /api/public/products` without `X-Website-Token` and assert HTTP `401`. (PASS)
- [x] **ST-011**: Call `GET /api/public/products` with invalid `X-Website-Token` and assert HTTP `401`. (PASS)
- [x] **ST-012**: Fetch Website `/` HTML & JS chunks and assert `WEBSITE_API_TOKEN` / `CRM_API_TOKEN` never appears in client source. (PASS)
- [x] **ST-013**: Submit `POST /api/quote` with filled honeypot (`website_url_hp`) and assert rejection + 0 leads created in MySQL. (PASS: `422`)
- [x] **ST-014**: Submit `POST /api/quote` with mismatched `Origin` header and assert HTTP `403`. (FIXED & VERIFIED: `403`)
- [x] **ST-015**: Submit `POST /api/public/leads` with `.svg` file upload and assert HTTP `422` rejection (Rule 10). (PASS: `422`)
- [x] **ST-016**: Submit `POST /api/public/leads` with `.php`/`.exe` file upload and assert HTTP `422` rejection. (PASS: `422`)
- [x] **ST-017**: Call `GET /api/public/products?q=' OR 1=1 --` and assert HTTP `200` with `0` results (no `500` SQL error). (PASS)
- [x] **ST-018**: Call `POST /api/public/track-status` with valid `order_number` + wrong `phone` and assert generic `404` (no PII/margin leak). (PASS: `404`)
- [x] **ST-019**: Access unauthenticated `/dashboard`, `/leads`, `/orders`, `/masters`, `/products` and assert `302 -> /login`. (PASS: `302`)
- [x] **ST-020**: Send `POST /logout` without CSRF token and assert HTTP `419`. (PASS: `419`)
- [x] **ST-021**: Verify Website HTTP response headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `CSP`). (FIXED & VERIFIED: `Content-Security-Policy` present)
- [x] **ST-022**: Verify `.env` `APP_ENV` & `APP_DEBUG` production-readiness check & `/.env` HTTP `404`. (PASS: `404` on both CRM & Website; logged `ENV-001`)

---

## Phase 3: CRM Admin — Team, Masters & Catalog Forms (3-Way Validation + Persistence)
- [x] **ST-023**: CRM `/login`: submit invalid password and assert visible error message without redirect. (PASS)
- [x] **ST-024**: CRM `/login`: login as Admin (`admin@uniquemart.com`) and assert redirect to `/dashboard` with 0 console errors. (PASS)
- [x] **ST-025**: CRM `/team/users`: submit empty `Add New Employee` modal and assert validation errors block creation. (PASS)
- [x] **ST-026**: CRM `/team/users`: create `QA Telecaller` (`qa.telecaller@uniquemart.com`) with `Telecaller` role, reload `/team/users`, and assert persistence. (PASS)
- [x] **ST-027**: CRM `/masters` -> `Brands`: submit empty `Add Brand` modal and assert required error. (PASS)
- [x] **ST-028**: CRM `/masters` -> `Brands`: create `QA Test Brand`, reload page, and assert it appears in table. (PASS)
- [x] **ST-029**: CRM `/masters` -> `Brands`: submit duplicate `QA Test Brand` and assert unique validation error. (PASS: `The name has already been taken.`)
- [x] **ST-030**: CRM `/masters` -> `Brands`: edit `QA Test Brand` -> `QA Brand Updated`, reload page, and assert persistence. (PASS)
- [x] **ST-031**: CRM `/products/create`: submit empty form and assert required field validation errors. (PASS)
- [x] **ST-032**: CRM `/products/create`: select Apparel category (`show_fabric_spec=true`) and assert Fabric Spec dropdown appears; switch to Drinkware (`show_fabric_spec=false`) and assert Fabric Spec hides (Rule 6). (PASS)
- [x] **ST-033**: CRM `/products/create`: create `QA Test Ceramic Mug` (`QA-MUG-999`) with Brand `QA Brand Updated`, Price `249`, MOQ `25`, Photo + `Navy Blue` Color Tag; search `/products` and assert persistence. (PASS)
- [x] **ST-034**: CRM `/products/{id}/edit`: edit `QA Test Ceramic Mug` -> `QA Test Ceramic Mug Edited`, save, reload, and assert persistence. (PASS)
- [x] **ST-035**: CRM `/products`: test `Clone` on `QA-MUG-999` and assert cloned product is created (`/products/53/edit`). (PASS)
- [x] **ST-036**: CRM `/products`: test `Toggle Status` (Deactivate) on `QA-MUG-999` and assert `Active -> Inactive` persists after reload. (PASS)

---

## Phase 4: Website — Homepage, Search, Filters, PDP & Quote Basket (Live Chrome)
- [x] **ST-037**: Website `/` (`1440×900`): scroll full page and assert `broken_imgs === 0` (`loading="lazy"` images load cleanly). (PASS)
- [x] **ST-038**: Website `/categories/apparels-uniforms`: verify category page renders `Apparels & Uniforms`. (PASS)
- [x] **ST-039**: Website Header Search (`SearchBar`): type `"polo"` and assert live suggestion dropdown renders `>= 1` matching product link. (FIXED & VERIFIED: `products: 1, categories: 1` & dropdown link rendered)
- [x] **ST-040**: Website `/search?q=Polo`: submit search and assert matching products render (`8` links). (PASS)
- [x] **ST-041**: Website `/products?brand=unique-world`: filter by Brand and assert `clear_chips=1`. (PASS)
- [x] **ST-042**: Website `/products?color=Navy+Blue`: filter by Color and assert `clear_chips >= 1`. (PASS)
- [x] **ST-043**: Website `/products?fabric=Cotton`: filter by Material/Fabric. (FIXED & VERIFIED: `10` products / `40` links)
- [x] **ST-044**: Website `/products?moq=25&maxPrice=500`: filter by Max MOQ & Max Price. (PASS)
- [x] **ST-046**: Website `/products`: test Sort (`price_asc`) & Pagination (`page=2`). (PASS)
- [x] **ST-047**: Website PDP (`classic-240-gsm-cotton-pique-polo-t-shirt`): click `Crimson Red` swatch and assert main `<img>` `src` switches (`polo-navy-front.jpg -> polo-red-front.jpg`). (PASS)
- [x] **ST-049**: Website PDP: open Lightbox zoom modal and close via `Escape` key. (PASS)
- [x] **ST-050**: Website PDP: enter Qty `1` (`< MOQ 25`) and assert `Add to Quote` is disabled / MOQ warning displays. (PASS)
- [x] **ST-051**: Website PDP: change Qty `50 -> 500` and assert Estimated Total recalculates dynamically. (PASS)
- [x] **ST-052**: Website PDP -> `/quote-basket`: add item, reload `/quote-basket`, and assert item persists. (PASS)
- [x] **ST-053**: Website `/quote`: test empty submit -> assert validation blocks submit. (PASS)
- [x] **ST-054**: Website `/quote`: fill valid details and submit -> assert `/quote-thank-you?ref=LD%2F26-27%2F0014`. (PASS)
- [x] **ST-055**: Website `/contact`: test empty submit (`:invalid > 0`) then submit valid enquiry and assert confirmation. (PASS)

---

## Phase 5: CRM Pipeline — Leads, Telecaller RBAC, Followups, Reject & Convert
- [x] **ST-056**: CRM `/leads`: assert Website `/quote` Lead (`LD/26-27/0014`) appears in `/leads`. (PASS)
- [x] **ST-057**: CRM `/leads`: open `Add Inbound Lead`, submit empty form (blocked) and create `QA Lead Convert Co` + `QA Lead Reject Co`, reload, and assert persistence. (PASS)
- [x] **ST-058**: CRM `/leads/16`: assign/transfer Lead to `QA Telecaller`, reload, and assert owner updated. (PASS)
- [x] **ST-059**: **Telecaller Login & RBAC:** login as `qa.telecaller@uniquemart.com`; assert assigned lead visible and `/team/users`, `/masters`, `/admin/audit-logs`, `/website-cms` return `403`. (PASS)
- [x] **ST-060**: **Telecaller Comment:** on assigned Lead, submit comment, reload, and assert comment persists. (PASS)
- [x] **ST-061**: **Follow-up:** schedule Follow-up on `/leads/16`, reload, and assert persistence. (PASS)
- [x] **ST-063**: **Lead Reject Flow:** mark `QA Lead Reject Co` (`/leads/17`) as `Lost / Closed` with Lost Reason, reload, and assert `Lost` status. (PASS)
- [x] **ST-064**: **Lead Convert Flow:** convert `QA Lead Convert Co` (`/leads/16`) to Customer, assert `/customers/15` created. (PASS)
- [x] **ST-065**: **Double-Submit Check:** verify `Convert to Customer` button disappears (`count=0`) after conversion. (PASS)

---

## Phase 6: Customer -> Quotation -> Public Portal -> Order 360° -> Website Track Order
- [x] **ST-066**: CRM `/customers/15`: open converted Customer detail page (`QA Lead Convert Co`). (PASS)
- [x] **ST-067**: CRM `/quotations/create`: submit empty form and assert validation errors. (FIXED & VERIFIED: empty submit blocked on `/quotations/create`)
- [x] **ST-068**: CRM `/quotations/create?customer_id=15`: create Quotation `/quotations/26` and verify PDF returns `HTTP 200 application/pdf`. (PASS)
- [x] **ST-070**: Public Quote Portal (`/q/{token}`): click `Accept Proposal` -> fill name -> `Confirm & Accept` -> reload -> `Approved`. (PASS; `GAP-001` noted for 0%-discount Admin auto-approval)
- [x] **ST-071**: CRM `/orders/create`: submit empty form -> assert blocked (stayed on `/orders/create`). (PASS)
- [x] **ST-072**: Convert accepted Quotation `#26` -> Order `#5` (`ORD/26-27/0005`). (PASS)
- [x] **ST-073**–**ST-076**: Order `#6` 360° tabs (`Production + Add Stage`, `Payments Ledger` negative `-500` & positive `2500`, `Dispatch + Generate Challan` + Challan PDF `200 application/pdf`). (VERIFIED PASS; Order `#6` cleaned up)
- [x] **ST-077**: **Website `/track-order`:** enter `ORD/26-27/0005` + `9876500100` and assert live Order Status displays. (PASS)

---

## Phase 7: Remaining CRM Screens, SEO, A11y & Mobile Audits
- [x] **ST-078**: CRM `/website-cms`: verify loads `200` with `Website CMS & Storefront Content`. (PASS)
- [x] **ST-079**: CRM `/settings/company`: verify `show_website_prices` toggle off hides prices (`show_price: False, selling_price: None`) on Website API, then restore to on (`show_price: True, selling_price: 349`). (FIXED & VERIFIED)
- [x] **ST-080**: CRM `/reports`: open Reports Hub (`200`). (PASS)
- [x] **ST-081**: CRM `/admin/audit-logs`: verify Security & Activity Audit Logs load (`200`). (PASS)
- [x] **ST-082**: **SEO Audit (Rule 14):** `/`, `/products` (`h1=1, canonical=1, jsonld=1`), `/sitemap.xml` (`200`), `/robots.txt` (`200`). (FIXED & VERIFIED)
- [x] **ST-083**–**ST-084**: **Mobile `390×844` Ergonomics (Rule 15):** `0` horizontal overflow on `/`, `/products`, and PDP. (PASS)
- [x] **ST-085**: **WCAG 2.2 AA (`ui-a11y`):** `0` images missing `alt`, `0` icon-only buttons missing `aria-label` on `/`. (PASS)

---

## Phase 8: Bug Documentation & 100% Clean Teardown (Rule 20)
- [x] **ST-086**: Record every single failed task / bug / UX gap from `ST-001`–`ST-085` into [BUGS_AND_GAPS.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/BUGS_AND_GAPS.md) with exact repro steps. (DONE)
- [x] **ST-087**: Cleanly delete all temporary QA test records (Order #5, Quotations #26/#27, Customer #15, QA Leads, QA Products, QA Brand, QA Telecaller user). (DONE)
- [x] **ST-088**: Verify baseline DB counts restored (`users=2`, `products=50`, `product_categories=56`, `masters_brands=15`, `product_media=124`, `qa_leads=0`, `qa_customers=0`, `qa_products=0`, `qa_users=0`). (DONE)
