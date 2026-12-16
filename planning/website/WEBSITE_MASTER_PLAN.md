# Website Master Plan — `uniqueworldmart.com` (Final Architecture)

> **Reference Audit:** [KAPOORBROTHERS_AUDIT_REPORT.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/KAPOORBROTHERS_AUDIT_REPORT.md)  
> **CRM Portal (Headless Backend):** `uniqueworldstore.in` (Laravel 13 + Inertia + Vue 3 + MySQL)  
> **Public Website (Storefront):** `uniqueworldmart.com` (**Next.js App Router + TypeScript + Tailwind CSS**, deployed on Hostinger Business Node.js)  
> **Status:** `FINALIZED ARCHITECTURE — Pre-Development Governance Pending`  
> **Date:** 2026-12-14

---

## 1. Architecture & Tech Stack
- **Frontend (`website/` — `uniqueworldmart.com`):** **Next.js (App Router, TypeScript, Tailwind CSS)** with SSR/ISR (`revalidate`) and `next/image` WebP optimization for `< 2.5s` LCP and top Google SEO rankings.
- **Backend (`uniqueworldstore.in` — Laravel 13 CRM):** Acts as the **Single Source of Truth & Headless API Engine**:
  - Owns all MySQL (`unique_crm`) schema migrations and seeders.
  - Exposes **Public Read APIs** (`GET /api/public/bootstrap`, `/home`, `/categories`, `/categories/{slug}`, `/products`, `/products/{slug}`, `/industries`, `/pages/{slug}`, `/city/{slug}`, `/blogs`, `/blogs/{slug}`, `/sitemap-data`) authenticated/throttled cleanly.
  - Exposes **Public Write/Lookup APIs** (`POST /api/public/website-leads`, `POST /api/public/track-status`) protected by `X-Website-Token` (server-to-server from Next.js Route Handlers so the token is **never** exposed to the browser!).
- **Brand Assets Reuse (Mandatory):**
  - Next.js MUST reuse the exact **Unique World Brand Assets** already configured in CRM (`companies` profile, `settings` theme colors `#0284C7`, `#DC2626`, `#16A34A`, `#F59E0B`, `public/images/unique-world-logo.jpg`, `public/images/unique-world-icon.png`, and `storage/app/public/` product/category media) served via `GET /api/public/bootstrap` and `NEXT_PUBLIC_CRM_ASSET_URL`.

---

## 2. Dynamic Category Engine (8 Archetypes + Unlimited Custom Categories)
The Next.js Product Detail & Listing components render dynamically from `product_categories` flags + `products.specs_json`:
- `show_fabric_spec` (boolean) → Apparel Fabric/GSM specs.
- `variant_dimension_label` (string) → Dynamic label (`Size`, `Body Color`, `Capacity`, `Pack Size`).
- `is_kit` (boolean) → Curated Gift Set / Welcome Kit badge & box branding.
- `is_customizable` (boolean) → Toggles Branding Estimator + Optional Logo Upload.
- `show_print_position` (boolean) → Toggles `masters_print_positions` (*Left Chest, Back, Sleeve*) for Apparel/Bags.
- `default_spec_labels_json` (json) & `products.specs_json` (json) → Unlimited custom Key-Value specs for any new category without frontend code changes.

---

## 3. Database Changes (1 Additive Migration in CRM)
1. **`product_categories` (add 3 columns):** `is_customizable` (bool, default `true`), `show_print_position` (bool, default `false`), `default_spec_labels_json` (json nullable).
2. **`products` (add 5 columns):** `meta_title`, `meta_description`, `meta_keywords`, `occasions_json`, `specs_json`.
3. **`leads` (add 4 columns):** `is_sample_request` (bool default `false`), `utm_source`, `utm_medium`, `utm_campaign`.
4. **6 New `web_*` CMS Tables (all with `company_id` FK & indexes):**
   - `web_banners`, `web_clients`, `web_testimonials`, `web_faqs`, `web_city_pages`, `web_blogs`.

---

## 4. Complete Feature Map & User Flows
1. **Header & Discovery:** CRM brand logo, top contact bar, Instant Search, Mega-Menu (**By Category**, **By Occasion**, **By Budget**, **By Industry**), **`Get Quote (N)`** live basket drawer/counter.
2. **Homepage:** Single `H1`, Hero Slider (`web_banners`), Featured Categories, Trending & Bestsellers, Solutions by Industry (`masters_industries`), Trust Metrics, Client Logos, Testimonials, Blog Highlights, Floating WhatsApp.
3. **Catalog & Filtering:** Server-rendered paginated (`24/page`), filters by Subcategory, Budget (`<₹300`, `₹300–₹500`, `₹500–₹1000`, `₹1000+`), Occasion, Industry, MOQ, Fabric.
4. **Product Detail Page:** Gallery + Spec PDF download, Dynamic Variants, Flexible `specs_json` table, **Interactive Bulk Tier Price Calculator**, **Dynamic Branding + Print Position Estimator**, **Sample Request toggle**, **`Enquire Now`** (1-click modal), **`Add to Quote Basket`**.
5. **Quote Basket (`/quote-basket`):** Persistent RFQ cart (localStorage + Next.js Route Handler proxy), Qty/Branding edits, **Optional Company Logo Upload** (`PNG/JPG/WEBP/PDF <= 5MB`, `.svg` disallowed → CRM `lead_attachments`), Honeypot + Rate-limit → CRM Lead (`LD-YYYY-XXXX`) + `lead_items` + `utm_*` + Auto Score + Auto Drip.
6. **Live Order / Quote Tracker (`/track-order`):** Order/Quote ref + Phone → sanitized milestone stepper.
7. **Trust, SEO & CRM Control:** About, Clients, E-Catalogs, Contact, FAQs, Legal, City SEO pages, Blog, dynamic `/sitemap.xml`, `/robots.txt`, JSON-LD (`Organization`, `Product`, `BreadcrumbList`, `FAQPage`, `Article`), and **CRM Website CMS (`/website-cms`)**.
