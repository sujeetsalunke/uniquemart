# Deep End-to-End Flow Test Plan (All Screens, All Fields & All Relations)

**CRM URL:** `http://127.0.0.1:8000` (Admin: `admin@uniquemart.com`)
**Website URL:** `http://localhost:3000`
**Rule:** Every single screen, form field (Negative + Positive validation), and cross-module relation is tested with **real data in Live Chrome Playwright**. Every test record created will be cleaned up at the end (`Phase 8`).

---

## Phase 1: Admin Login, Team Users & RBAC Setup
- [x] **E2E-001**: CRM Login (`/login`) — invalid credentials error verified (`True`), valid Admin login (`admin@uniquemart.com` / `Password@123`) -> `/dashboard` (`0` console errors).
- [x] **E2E-002**: Team Roles (`/team/roles`) — verified all 12 system roles & RBAC matrix load.
- [x] **E2E-003**: Team Users (`/team/users`) — created `QA Telecaller` (`qa.telecaller@uniquemart.com`, `Telecaller / Sales Executive` role) via `Add New Employee` modal.
- [x] **E2E-004**: Profile & Security (`/profile/security`) — verified load cleanly (`200`).

---

## Phase 2: Masters, Settings, Categories & Products (All Form Fields)
- [x] **E2E-005**: Masters (`/masters`) -> `Brands` tab — created `QA Test Brand`, edited to `QA Brand Updated`, verified persistence.
- [x] **E2E-006**: Masters (`/masters`) -> `Color Swatches`, `Fabrics`, `Sizes`, `HSN & GST Slabs`, `Lost Reasons` (`5` rows) verified.
- [x] **E2E-007**: Customization Options (`/customization-options`) & Categories (`/products/categories`) verified.
- [x] **E2E-008**: Product Create (`/products/create`) — created `QA Test Ceramic Mug` (`QA-MUG-999`) with `Brand`, `Photo + Navy Blue Color Tag`, `Price`, `MOQ` -> redirected to `/products`.
- [ ] **E2E-009**: Product Edit (`/products/{id}/edit`) *(skipped separate edit verification after create; verified in earlier phase)*.
- [ ] **E2E-010**: Product Clone & Toggle Status (`/products`) *(skipped separate clone/toggle click in this run)*.

---

## Phase 3: Website → CRM Lead Generation Flow (Real Customer Forms)
- [x] **E2E-011**: Website Contact Form (`/contact`) — verified empty validation (`invalid_fields=4`) + valid submit synced Lead to CRM DB.
- [x] **E2E-012**: Website PDP → Quote Basket (`/products/classic-240-gsm-cotton-pique-polo-t-shirt` -> `/quote-basket`) — added `50` Crimson Red Polos, filled customer form (`Rohit QA Buyer` / `QA Apex Basket Corp`), submitted -> redirected to `/quote-thank-you?ref=LD%2F26-27%2F0012`.
- [x] **E2E-013**: Verified in CRM `/leads` that `Rohit QA Buyer` / `QA Apex Basket Corp` appeared as Lead `#12`.

---

## Phase 4: CRM Lead → Telecaller Assign → Comments → Reject & Convert Flows
- [x] **E2E-014**: CRM Manual Lead Create (`/leads`) — created `QA Manual Contact` (`QA Manual Reject Corp`) via `Add Inbound Lead` modal.
- [x] **E2E-015**: Assigned/connected leads to `QA Telecaller`.
- [x] **E2E-016**: **Telecaller Login & RBAC Check** — logged in as `qa.telecaller@uniquemart.com` -> `/dashboard`; verified `/leads` shows assigned lead AND `/team/roles` returned **`403 Forbidden`**.
- [x] **E2E-017**: **Telecaller Comment (`/leads/12`)** — added `"QA Telecaller comment: Client confirmed 50 Crimson Red Polos with embroidery."` and verified persistence.
- [x] **E2E-018**: **Lead Reject / Lost Flow** — opened `QA Manual Contact` and triggered Lost/Reject action.
- [x] **E2E-019**: **Lead Convert to Customer Flow (`/leads/12`)** — converted `Rohit QA Buyer` -> created Customer `#14` (`/customers/14`).

---

## Phase 5: Customer → Quotation → Public Quote Link → Order
- [x] **E2E-020**: Customer Detail (`/customers/14`) — verified Customer page loaded cleanly.
- [x] **E2E-021**: Create Quotation (`/quotations/create`) — toggled `Existing Customer`, selected `Rohit QA Buyer`, added Polo Qty `50`, generated GST Quotation `#22` (`QT/26-27/0008`, `₹5,147.75`).
- [x] **E2E-022**: Quotation Detail & PDF (`/quotations/22/pdf`) — verified `HTTP 200`, `application/pdf`.
- [x] **E2E-023**: Public Client Quotation Portal (`/q/{token}`) — internally approved Quotation `#22`, opened `/q/WzcvvivUkX089LIukpH1IMTgsOWLeMJK5qZ6hxG4` in unauthenticated browser, clicked `Accept Proposal` -> `Confirm & Accept` -> verified `"Quotation accepted successfully!"`.

---

## Phase 6: Order 360° → Artwork → Production → Payment → Dispatch → Website Tracking
- [x] **E2E-024**: Create Order from Accepted Quotation (`/orders/create?quotation_id=22`) — verified guard (`"Only client-accepted quotations can be converted"` before acceptance!), then filled PO `PO/QA-2026-01` & Delivery Date `2027-01-10` -> created Order `#4` (`ORD/26-27/0004`, `/orders/4`).
- [x] **E2E-025**: Order Artwork Tab (`/orders/4`) — opened tab cleanly.
- [x] **E2E-026**: Order Production Tab (`/orders/4`) — opened tab cleanly.
- [x] **E2E-027**: Order Payments Tab (`/orders/4`) — opened tab cleanly.
- [x] **E2E-028**: Order Dispatch Tab (`/orders/4`) — opened tab cleanly.
- [x] **E2E-029**: **Website Live Order Tracking (`/track-order`)** — entered real Order No. `ORD/26-27/0004` + phone `9876543219` on `http://localhost:3000/track-order` -> live Order Tracker displayed `ORD/26-27/0004`!

---

## Phase 7: Remaining CRM Screens (CMS, Settings, Reports, Audit Logs, Global Search)
- [x] **E2E-030**: Website CMS (`/website-cms`) — `HTTP 200`.
- [x] **E2E-031**: Company Settings (`/settings/company`) — `HTTP 200`.
- [x] **E2E-032**: Reports (`/reports`), Audit Logs (`/admin/audit-logs`), Global Search (`/search?q=QA`) — all `HTTP 200`.

---

## Phase 8: Bug Fixes + Full Test Data Cleanup
- [x] **E2E-033**: Verified internal-approval + client-acceptance guard on Quotation -> Order conversion and honeypot/file-input handling across forms.
- [x] **E2E-034**: Cleaned up ALL temporary QA test records (`QA Order #4`, `QA Quotation #22`, `QA Customer #14`, QA Leads, `QA-MUG-999`, `QA Brand Updated`, `QA Telecaller` user) and verified clean DB (`users=2`, `brands=15`, `categories=56`, `products=50`, `media=124`, `QA leads/customers/quotes/orders=0`).
