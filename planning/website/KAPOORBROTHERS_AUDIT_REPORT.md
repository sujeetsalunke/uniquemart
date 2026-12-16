# Reference Website Audit Report — `https://www.kapoorbrothers.com/`

> **Target URL:** `https://www.kapoorbrothers.com/`  
> **Audit Date:** 2026-12-14  
> **Collection Method:** `rea` (`rea-agents@7.1.0` `capture-browser-scenario` on `Chromium@158.0.8127.109`) + Live HTTP/HTML/Header inspection (`rea` CLI was used directly because `rea` MCP tool declarations were not loaded in the chat schema).  
> **REA Evidence IDs:** `ev_e7c43967825f68844123b50182eedf6786608c9edd47fc8cc9bc675b571723fb` (Home → Product), `ev_00184beee098c77a428cf2dc62d47bb595dd4a0145f15c20c302a6b7c4d3e4e8` (Home → Category with Network + Console + Accessibility).

---

## 1. Business & Positioning Overview
- **Company:** Kapoor Brothers (Pune, Maharashtra — est. 1979), B2B Corporate Gifts & Branded Merchandise supplier.
- **Core Catalog Scale:** Homepage advertises `1769` corporate gifting products across categories, occasions, price ranges, and brands.
- **Primary Conversion Model:** **B2B Enquiry / Multi-Item Enquiry Cart** (NOT online payment checkout). Product pages feature **`Enquire Now`** and **`Add Enquiry`** buttons instead of "Add to Cart / Buy Now".

---

## 2. Technology, Network & Performance Observations (REA Telemetry)
- **Stack:** Custom PHP (`*.php` routes: `about-us.php`, `catalogs.php`, `clients.php`, `contact-us.php`, city pages `corporate-gifts-supplier-in-*.php`) on Apache, server-side rendered HTML.
- **Measured Load Timings (`Chromium@158.0.8127.109` via `rea capture-browser-scenario`):**
  - Homepage (`/`): **`12,803 ms` – `15,181 ms`** (`load` event)
  - Category page (`/corporate-gifts/gift-sets/5`): **`13,868 ms`**
  - Product detail page (`/corporate-gifting/welcome-kit-set-of-4pcs/4472`): **`9,586 ms`**
- **Network & Asset Breakdown (`222` transactions across Home + Category):**
  - **Resource Types:** `148` images, `34` scripts, `18` stylesheets, `16` fonts, `3` fetch, `2` document, `1` xhr (`217` 2xx, `5` 3xx, `0` failed).
  - **Origins:** `199` first-party (`kapoorbrothers.com`), `6` Google Tag Manager (`googletagmanager.com`), `4` Meta/Facebook Pixel (`connect.facebook.net`), `4` Zopim/Zendesk Live Chat (`v2.zopim.com`, `ekr.zdassets.com`, `static.zdassets.com`), `4` `cdnjs.cloudflare.com`, `1` Google Analytics (`google-analytics.com`).
  - **Console / Runtime:** `24` console events, `0` uncaught `page-errors`.
- **Payload Size & Bloat Risk:**
  - Homepage HTML: `88.5 KB` | Product detail HTML: `76.1 KB` | Category page HTML: **`359.2 KB`**.
  - Unpaginated image-heavy category pages (`148` images + `34` scripts + `18` stylesheets) cause `12–15s` full page loads — a major Core Web Vitals opportunity for `uniqueworldmart.com` to win on speed (`< 2.5s` LCP).
- **Caching:** `cache-control: max-age=2592000`, Apache `Mod_Security` active.

---

## 3. Information Architecture & Key Sections
1. **Header & Navigation (Verified via REA Accessibility Tree):**
   - Top utility bar: Email (`gifts@kapoorbrothers.com`), Phone (`+91 9011038929`), Facebook/Instagram links, and **`0 Get Quote`** live quote-basket counter.
   - Search bar: `"Search For Corporate Gifts"`.
   - Category mega-menu organized by:
     - **Product Type:** Apparels, T-Shirts, Shirts, Jackets & Sweatshirts, Bags, Bottles/Drinkware, Desktops, Diaries, Keychains, Crystal Trophies, Electronics/Speakers, Home Utility, Gift Sets / Welcome Kits.
     - **Occasion / Theme:** Diwali Gifts, Festive Gifts, Eco-Friendly, Ethnic Collection, New Year, Exhibition, International Yoga Day.
     - **Price Range Buckets:** e.g., `Above Rs 1000` (`/corporate-gifts/above-rs-1000/133`).
   - Utility Pages: `About Us`, `Catalogs` (`catalogs.php` — downloadable PDF catalogs), `Clients` (`clients.php`), `Blog`, `Contact Us`.
2. **Homepage Sections (`H1` / `H2` structure):**
   - Hero banner + value proposition ("since 1979")
   - Browse Corporate Gifts / Categories grid
   - Trending Products & New Arrivals carousels
   - Brands showcase
   - Testimonials + Our Clients logo strip
   - Latest Blog
   - Newsletter Subscribe + WhatsApp floating link (`1` WhatsApp link detected)
3. **Product Detail Page (`/corporate-gifting/{slug}/{id}`):**
   - Product title (`H1`), price (`Rs.`), MOQ indicator, `Enquire Now` (instant single-item form) + `Add Enquiry` (multi-product enquiry basket).
   - 1 `Product` JSON-LD schema + `canonical` link.

---

## 4. SEO & Geo-Targeting Audit
- **What Kapoor Brothers Does Well:**
  - **City-level SEO landing pages** for regional B2B intent (`/corporate-gifts-supplier-in-thane.php`, `navi-mumbai`, `nashik`, `nagpur`, `kolhapur`, `aurangabad`, `goa`).
  - **Price-band & Occasion category pages** (`/corporate-gifts/diwali-gifts/9`, `/corporate-gifts/eco-friendly/2`, `/corporate-gifts/above-rs-1000/133`).
  - **JSON-LD Structured Data:** `WebSite` + `LocalBusiness` on Homepage; `Product` on Product pages; `5` JSON-LD blocks on Category pages.
- **Technical SEO & UX Weaknesses We Can Beat on `uniqueworldmart.com`:**
  1. **Duplicate `H1` tags on Homepage:** Homepage has **2 `H1` tags** (SEO best practice is strictly **1 `H1`** per page).
  2. **Missing `canonical` on Homepage:** `CANONICAL: None` on `/`.
  3. **Messy URL slugs:** Trailing hyphens and numeric IDs (`/corporate-gifting/-duffel-bag-with-backpack-function/4250`, `/corporate-gifting/duffle-bag-/4468`, legacy `.php` extensions). Clean slugs (`/products/duffel-bag-backpack`, `/categories/welcome-kits`) perform much better.
  4. **Huge Category HTML (`359 KB`):** No clean pagination/lazy loading — slower Core Web Vitals (LCP/INP).
  5. **No Interactive Bulk Tier Calculator / Branding Cost Estimator:** Visitor cannot interactively see per-unit savings for 100 vs 500 pcs or screen-print vs embroidery before requesting a quote.

---

## 5. Strategic Takeaways for `uniqueworldmart.com`
1. **Adopt & Upgrade their Proven B2B Model:** Keep the **`Enquire Now` + `Add to Quote Basket`** flow (far better for corporate gifting than forcing rigid B2C checkout), and connect it **directly to our existing CRM (`leads` + `lead_items`)**!
2. **Add B2B Discovery Dimensions:** Browse by **Category**, **Occasion/Festival** (Diwali, Onboarding/Welcome Kits, Events), **Budget Range** (Under ₹500, ₹500–₹1000, Above ₹1000), and **Target City Pages** (Pune, Mumbai, Thane, Nashik, Bangalore, Pan-India).
3. **Win on Speed & Technical SEO:** Clean slug URLs (no `.php`, no trailing IDs), single `H1` per page, strict `<link rel="canonical">`, `JSON-LD` (`Organization`, `Product`, `BreadcrumbList`, `FAQPage`), `< 60 KB` HTML pages with pagination, and WebP/lazy-loaded images.
