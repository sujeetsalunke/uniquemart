# Micro-Level Testing Checklist: Public Website & CRM Portal

**Scope:** Public Website (`http://localhost:3000`) + Laravel CRM Portal (`http://127.0.0.1:8000`)
**Skills Enforced:** `webapp-testing`, `e2e-testing`, `vitest-skill`, `security-auditor`, `ui-a11y`, `empirical-validation`, `verifier`, `systematic-debugging`
**Rule:** Every test ID (`TST-001` to `TST-072`) is **1 atomic check**. Mark `[x]` ONLY after empirical verification (command output, HTTP status, DB query, or Chrome Playwright screenshot/assertion).

---

## Section A: Automated Backend, Build & API Tests
- [x] **TST-001**: Run full Laravel PHPUnit suite (`php artisan test`) and verify 100% pass (210/210 passed, 1805 assertions).
- [x] **TST-002**: Run Laravel Vite production build (`npm run build`) and verify 0 errors (built in 808ms).
- [x] **TST-003**: Run Website TypeScript check (`npm --prefix website run typecheck`) and verify 0 errors.
- [x] **TST-004**: Run Website Vitest unit suite (`npm --prefix website test`) and verify all 4 files / 15 tests pass.
- [x] **TST-005**: Run Website Next.js production build (`npm --prefix website run build`) and verify all 26 routes build with 0 errors.
- [x] **TST-006**: Verify `GET /api/public/bootstrap` returns `company`, `brand`, `categories` (10), `brands` (15), `colors` (21), `fabrics` (7), `occasions`, and `budget_bands`.
- [x] **TST-007**: Verify `GET /api/public/products` filters accurately (`brand=milton`->2, `color=Crimson+Red`->9, `max_moq=25`->24, `q=flask`->6).
- [x] **TST-008**: Verify `GET /api/public/products/{slug}` returns `brand`, `category`, `media[].color_name` (6/6 on Polo), `variants`, `bulk_pricing`.

---

## Section B: Security, Auth & RBAC Matrix Tests
- [x] **TST-009**: Verify Public API rejects missing/invalid `X-Website-Token` with HTTP `401`.
- [x] **TST-010**: Verify CRM protected routes (`/dashboard`, `/masters`, `/products`, `/leads`, `/quotations`, `/orders`) redirect (`302`) unauthenticated requests to `/login`.
- [x] **TST-011**: Verify CRM invalid credentials stay on `/login` without stack trace.
- [x] **TST-012**: Verify RBAC PHPUnit suite (`php artisan test --filter=Rbac`): 16/16 passed (105 assertions).
- [x] **TST-013**: Verify CSRF protection on CRM `POST /masters/brands` (missing CSRF token returns `419`).
- [x] **TST-015**: Verify SQL injection safety on `/api/public/products?q=' OR 1=1 --` (`200`, `count=0`).
- [x] **TST-016**: Verify `.env` config (`APP_ENV=local`, `APP_DEBUG=true` — remember to set `APP_DEBUG=false` before Hostinger production deploy).

---

## Section C: CRM Portal — Masters, Categories & Products (Live Chrome)
- [ ] **TST-017**: Login to CRM Portal (`http://127.0.0.1:8000/login`) as Admin and verify Dashboard KPIs load with 0 console/network errors.
- [ ] **TST-018**: Open `/masters` -> `2. Products & Pricing` -> `Brands` tab; verify all 15 seeded brands display.
- [ ] **TST-019**: In `Brands` tab, click `Add Brand`, submit empty form to verify required validation, then create a test brand (`Test Brand QA`), verify it persists, edit its name, and delete it cleanly.
- [ ] **TST-020**: In `/masters` -> `Color Swatches` tab, verify all 21 colors + hex swatches render cleanly.
- [ ] **TST-021**: Open `/products/categories` and verify all 10 parent categories + 46 subcategories render with thumbnails.
- [ ] **TST-022**: Open `/products/create`, test empty form submit to verify required field validation (`name`, `sku`, `category_id`, `hsn_code`, `moq`).
- [ ] **TST-023**: In `/products/create`, verify selecting a Category dynamically shows/hides Fabric Spec (e.g., shown for Apparel, hidden for Drinkware).
- [ ] **TST-024**: In `/products/create`, create a temporary QA product with `Brand`, `Photo + Photo Color Tag`, `Variants`, and `Bulk Pricing`; verify it saves and appears in `/products`.
- [ ] **TST-025**: Open `/products/{id}/edit` for the QA product; verify `Brand` dropdown and `Gallery Media Color Tags` load existing values, update `color_name`, save, and verify DB persistence.
- [ ] **TST-026**: Test `Clone` action on `/products` and verify cloned SKU is created cleanly.
- [ ] **TST-027**: Test `Toggle Active/Inactive` on QA product and verify inactive product disappears from Public API `/api/public/products`.
- [ ] **TST-028**: Delete/cleanup the temporary QA product so live catalog stays at exact 50 clean products.

---

## Section D: CRM Portal — Leads, Quotations, Orders & Website CMS (Live Chrome)
- [ ] **TST-029**: Open `/leads`, click `Add Lead`, test empty required validation, then create a QA B2B Lead and verify it appears in the Leads pipeline.
- [ ] **TST-030**: Open Lead detail, change Lead Status, add a Follow-up Note, reload page, and verify persistence.
- [ ] **TST-031**: Open `/quotations/create`, select Lead/Customer, add a product with Bulk Quantity + Custom Branding option, verify subtotal + GST calculation, and save Quotation.
- [ ] **TST-032**: Download Quotation PDF (`/quotations/{id}/pdf`) and verify HTTP `200` + valid `application/pdf` response.
- [ ] **TST-033**: Convert QA Quotation to Order (`/orders`), verify Order number & `order_items` created.
- [ ] **TST-034**: On Order detail (`/orders/{id}`), test Production Stage update and Payment entry validation (reject negative/invalid amount, accept valid payment).
- [ ] **TST-035**: On Order detail, record a Dispatch Challan / Tracking ID and verify Order status updates.
- [ ] **TST-036**: Open `/website-cms`, verify Banners, Clients, Testimonials, FAQs, Blogs, and City Pages tabs load cleanly without console errors.
- [ ] **TST-037**: Open `/settings`, verify Global `show_website_prices` toggle exists and toggling it off changes Website `/api/public/products` `show_price` to `false` ("Price on Request"), then restore to `true`.
- [ ] **TST-038**: Clean up all temporary QA Lead / Quotation / Order test records created in `TST-029`–`TST-035`.

---

## Section E: Website — Homepage, Navigation, Search & Catalog Filters (Live Chrome)
- [x] **TST-039**: Open `http://localhost:3000/` (1440×900); verified Hero, refined `Our Signature Range` (5,156px total height, Why Choose Us removed), and 0 broken images.
- [x] **TST-040**: On `/`, verified all 12 `Shop by Category` tiles have real images (`imgs=12`, `broken=0`).
- [x] **TST-041**: On `/`, verified `Featured Products`, `Budget Bands`, `Client Marquee`, and `Testimonials` render with 0 broken images.
- [ ] **TST-042**: On `/`, verify Header dropdowns (`Products`, `Industries`, `Custom Branding`) and Footer links navigate without 404s.
- [ ] **TST-043**: Type `"polo"` and `"flask"` in Header Search Bar; verify Live Search Suggest dropdown appears with matching products and pressing Enter opens `/search?q=...`.
- [x] **TST-044**: Open `/categories` and verified `broken_imgs=0`.
- [x] **TST-045**: Open `/products` -> `FilterSidebar`; selected Brand = `Milton` -> verified `/products?brand=milton` (`cards=2`).
- [x] **TST-046**: On `/products`, clicked Color Swatch `Crimson Red` -> verified `/products?color=Crimson+Red` (`cards=9`).
- [ ] **TST-047**: On `/products`, test `Material / Fabric` filter, `Maximum MOQ` filter (`<= 25`), and `Min/Max Price` filter; verify results match criteria.
- [x] **TST-048**: On `/products?sort=price_asc`, verified 24 cards rendered cleanly.
- [ ] **TST-049**: On `/products`, test `ActiveFilterChips` individual chip removal (`×`) and `Reset All` button.
- [x] **TST-050**: On `/products?page=2`, verified 24 cards rendered cleanly across pagination.

---

## Section F: Website — Product Detail Page (PDP) & Configurator (Live Chrome)
- [x] **TST-051**: Open `/products/classic-240-gsm-cotton-pique-polo-t-shirt`; verified breadcrumbs, SKU badge, Brand pill, MOQ badge, and 6 gallery thumbnails render.
- [x] **TST-052**: Clicked `Crimson Red` and `Jet Black` color swatches on Polo PDP; verified main gallery image switches to `polo-red-front.jpg` and `polo-black-product.jpg`.
- [x] **TST-053**: Open `/products/milton-thermosteel-500ml-vacuum-flask`; verified `Navy Blue`, `Jet Black`, and `Silver` color-to-image switching.
- [x] **TST-054**: Clicked main product image zoom button -> Lightbox opened and closed via `Escape`.
- [ ] **TST-055**: Test Size selection (`S`, `M`, `L`, `XL`, `XXL`) and verify selected state updates.
- [x] **TST-056**: Entered quantity `5` below MOQ (`25`) -> `Add to Quote Basket` disabled (`disabled_below_moq=True`); `50` enabled (`enabled_above_moq=True`).
- [ ] **TST-057**: Enter bulk tier quantities (`50`, `200`, `500`) + select Custom Branding Method & Print Position; verify Bulk Discount % and Estimated Total (Excl. GST) recalculate accurately.
- [x] **TST-058**: Clicked `Add to Quote Basket` and verified item persists in `/quote-basket`.

---

## Section G: Website — Quote Basket, Contact Form, Order Tracking & CRM Sync (Live Chrome)
- [x] **TST-059**: Open `/quote-basket`; verified added Polo item displays cleanly.
- [ ] **TST-060**: On `/quote-basket` / `/quote` checkout form, test empty submission + invalid phone (`123`) + invalid email (`abc`) to verify validation errors block submission.
- [ ] **TST-061**: Submit valid Quote Basket enquiry on `/quote-basket` -> verify redirect to `/quote-thank-you` with reference/success confirmation.
- [x] **TST-062**: Open `/contact`; tested empty validation (`invalid_fields=4`) and valid enquiry submission (`ok=True`).
- [x] **TST-063**: Verified in CRM DB `leads` table that the `/contact` enquiry created `id=11` (`QA Automated Test`), then cleaned up QA lead.
- [x] **TST-064**: Open `/track-order`; tested invalid Order ID (`ORD-999999`) -> graceful error state (`body_len=289`, no 500).
- [ ] **TST-065**: Test valid Order ID on `/track-order` and verify live order status & production stage timeline render accurately.
- [x] **TST-066**: Checked `/budget/under-50`, `/occasions/welcome-kits`, `/industries/it-tech`, `/bulk-branding`, `/about`, `/faqs`, `/blog`, `/privacy-policy`, `/terms` — all 9 returned HTTP `200`.

---

## Section H: Responsive, Accessibility & Console/Network Health (Live Chrome)
- [x] **TST-067**: Audited Website at Mobile `390×844` across `/`, `/products`, `/products/[slug]`, `/quote-basket`, `/contact`: 0 horizontal overflow (`scrollWidth <= innerWidth`).
- [x] **TST-068**: On Mobile `390×844`, verified Mobile `Filter & Sort Catalog` bottom-sheet drawer opens cleanly.
- [ ] **TST-069**: On Mobile `390×844` PDP, verify `MobileProductStickyBar` is visible and does not overlap footer/WhatsApp button destructively.
- [ ] **TST-070**: Audit CRM Portal at `1440×900` and `1280×800` across `/dashboard`, `/masters`, `/products`, `/leads`, `/quotations`, `/orders` *(blocked on CRM Admin password for live browser login)*.
- [x] **TST-071**: Accessibility quick audit (`ui-a11y`): verified `noAlt: 0` across tested pages, 0 console errors, 0 failed network requests (`>=400`).
- [ ] **TST-072**: Final Test Summary Sign-off: verify 0 unresolved critical/high bugs and update `planning/website/TESTING_REPORT.md` with exact pass/fail counts & evidence.
