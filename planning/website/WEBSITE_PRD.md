# Product Requirements Document (PRD) — `uniqueworldmart.com`

> **Product:** Unique World B2B Corporate Gifting & Apparel Storefront  
> **Domain:** `uniqueworldmart.com` (connected to CRM `uniqueworldstore.in`)  
> **Target Market:** Pan-India B2B Corporate Buyers (Pune, Mumbai, Thane, Nashik, Bangalore, Delhi NCR, etc.)

---

## 1. Target Personas
1. **HR / People Ops Manager:** Needs Employee Onboarding / Welcome Kits (T-Shirt + Diary + Pen + Bottle + Bag in a branded box) with fast bulk quotes and sample verification.
2. **Corporate Procurement / Admin Head:** Compares MOQ, bulk tier pricing, HSN/GST compliance, and reliable pan-India delivery timelines; needs downloadable PDF catalogs & spec sheets for internal approval.
3. **Event / Marketing Lead:** Needs festival gifting (Diwali, New Year) or conference merchandise (caps, lanyards, tote bags) with custom logo branding and quick WhatsApp/email turnaround.

---

## 2. Core Functional Requirements

### FR-1: Brand & Navigation Bootstrap
- Storefront loads company name, logo, icon, contact phone/email, WhatsApp number, 4-color theme palette, category hierarchy, industries, occasions, and budget bands from CRM `/api/public/bootstrap`.

### FR-2: Discovery & Catalog Filtering
- Visitors can browse by:
  - **Category & Subcategory** (`/categories/{slug}`)
  - **Occasion** (`/occasions/{slug}`: Diwali Gifts, Welcome Kits, Corporate Events, Eco-Friendly)
  - **Budget Band** (`/budget/{band}`: Under ₹300, ₹300–₹500, ₹500–₹1000, Above ₹1000)
  - **Industry** (`/industries/{slug}`: IT/Corporate, Hospital, Factory, Hotel, School, Security)
  - **Keyword Search** (`/search?q=...` matching name, SKU, description, specs)
- Paginated (`24` products/page) with sort (`featured`, `price_asc`, `price_desc`, `newest`) and multi-facet filters.

### FR-3: Dynamic Category-Driven Product Configurator
- Renders product gallery, spec PDF download, and dynamic attribute blocks:
  - Fabric/GSM block shown **only** when `category.show_fabric_spec === true`.
  - Variant selector shown **only** when `variants.length > 0`, labeled by `category.variant_dimension_label`.
  - Flexible Key-Value specs table rendered from `product.specs_json`.
  - Interactive **Bulk Tier Calculator** computing live discounted unit price from `product_bulk_pricing` for any `qty >= product.moq`.
  - **Branding Estimator** shown **only** when `category.is_customizable === true`; **Print Position** shown **only** when `category.show_print_position === true`.
  - **Request Sample** checkbox/option.

### FR-4: Multi-Item Quote Basket & Quick Enquiry
- **Add to Quote Basket:** Persists items (`product_id`, `variant_id`, `customization_option_id`, `print_position_id`, `quantity`, `branding_notes`, `is_sample_request`) in browser `localStorage` with live header counter.
- **Quick Enquire Now:** Opens modal on product page for instant single-item submission.
- **Quote Basket Submission (`/quote-basket`):** Captures `contact_name*`, `phone*`, `company_name*`, `email`, `city`, `industry`, `gst_number`, `notes`, optional `logo_file` (`PNG/JPG/WEBP/PDF <= 5MB`; `.svg` disallowed for XSS safety), plus hidden UTM parameters (`utm_source`, `utm_medium`, `utm_campaign`) and anti-spam honeypot.
- **CRM Integration:** Creates a real `Lead` (`LD-YYYY-XXXX`) + `lead_items` + `lead_attachments` + `lead_score` + notification + confirmation email/WhatsApp.

### FR-5: Live Order & Quotation Tracker (`/track-order`)
- Client enters `ORD-...` or `QT-...` + registered phone number to view sanitized status milestones (*Confirmed → Artwork Approved → In Production → Dispatched + Tracking*).

### FR-6: Trust, Geo-SEO, Blog & CRM Website CMS
- Static/CMS pages: About Us, Clients, Downloadable Catalogs, Contact Us, FAQs, Privacy Policy, Terms.
- City SEO pages (`/corporate-gifts-supplier-in-{city}`) and Blog (`/blog`, `/blog/{slug}`).
- CRM Admin (`uniqueworldstore.in/website-cms`) manages all CMS content, plus category/product SEO & behavior flags.

---

## 3. Non-Functional Requirements (SLAs)
- **Performance:** LCP `< 2.5s`, CLS `< 0.1`, INP `< 200ms` (beating Kapoor Brothers' `12–15s` load).
- **Security:** Server-side `X-Website-Token` BFF proxy, honeypot + rate limiting (`10/min` on quote submit), strict file MIME/size validation, no internal CRM data exposed in public APIs.
- **SEO:** Single `H1`, canonical URLs, dynamic `/sitemap.xml` & `/robots.txt`, JSON-LD (`Organization`, `WebSite`, `Product`, `BreadcrumbList`, `FAQPage`, `Article`).
