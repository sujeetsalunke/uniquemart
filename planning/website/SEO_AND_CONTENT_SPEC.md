# SEO & Content Specification — `uniqueworldmart.com`

> **Skills Applied:** `seo-fundamentals`, `schema-markup`, `seo-audit`, `ux-copy`  
> **Goal:** Outrank legacy B2B gifting directories and `kapoorbrothers.com` on speed (`< 2.5s` LCP), clean semantic URLs, and rich Google JSON-LD structured data.

---

## 1. Clean URL Architecture (Zero `.php` or Numeric ID Suffixes)
| Page Type | URL Pattern | Canonical Rule |
| :--- | :--- | :--- |
| Homepage | `/` | `https://uniqueworldmart.com/` |
| All Categories | `/categories` | `https://uniqueworldmart.com/categories` |
| Category Page | `/categories/{slug}` | Self-canonical (strip sort/filter noise; keep `?page=N` if `N > 1`) |
| Product Detail | `/products/{slug}` | `https://uniqueworldmart.com/products/{slug}` |
| Occasion Page | `/occasions/{slug}` | `https://uniqueworldmart.com/occasions/{slug}` |
| Budget Page | `/budget/{band}` | `https://uniqueworldmart.com/budget/{band}` |
| Industry Page | `/industries/{slug}` | `https://uniqueworldmart.com/industries/{slug}` |
| City SEO Page | `/corporate-gifts-supplier-in-{city}` | `https://uniqueworldmart.com/corporate-gifts-supplier-in-{city}` |
| Blog List / Detail | `/blog`, `/blog/{slug}` | Self-canonical |
| Utility / Noindex | `/quote-basket`, `/quote-thank-you`, `/track-order`, `/search` | `meta robots="noindex, follow"` |

---

## 2. Meta Tag & Heading Rules
- **Strictly 1 `<h1>` per page** (no hidden/duplicate H1s like Kapoor Brothers' 2 H1s).
- **Title Template (`<= 60 chars`):**
  - Product: `{product.meta_title || product.name + ' | Bulk Corporate Gift — Unique World'}`
  - Category: `{category.meta_title || category.name + ' Supplier in India | Custom Logo & Bulk MOQ'}`
  - City: `{city.meta_title || 'Corporate Gifts Supplier in ' + city.city_name + ' | Unique World'}`
- **Meta Description (`140–160 chars`):** Auto-fallback combining product name, MOQ, starting price, and pan-India branding delivery.

---

## 3. JSON-LD Structured Data (`<script type="application/ld+json">`)
1. **Homepage:** `Organization` (Unique World logo, phone, email, address, social links) + `WebSite` (`SearchAction` pointing to `/search?q={search_term_string}`).
2. **Product Page:** `Product` (`name`, `sku`, `image[]`, `description`, `brand: Unique World`, `offers: Offer` with `priceCurrency: "INR"`, `price`, `availability: InStock`) + `BreadcrumbList`.
3. **Category / City Page:** `BreadcrumbList` + `CollectionPage`.
4. **FAQs Page:** `FAQPage` (`mainEntity[]` from `web_faqs`).
5. **Blog Detail Page:** `Article` (`headline`, `image`, `datePublished`, `author: Unique World`).

---

## 4. `sitemap.xml` & `robots.txt`
- **`/sitemap.xml`** (`website/src/app/sitemap.ts`): Fetches `/api/public/cms/sitemap-data` and emits `/`, `/categories`, `/about`, `/clients`, `/catalogs`, `/contact`, `/faqs`, `/blog`, plus all active categories, products, occasions, budgets, city pages, and blogs with `lastModified`.
- **`/robots.txt`** (`website/src/app/robots.ts`): Allows `/`, disallows `/api/`, `/quote-basket`, `/quote-thank-you`, `/track-order`, `/search`, and points to `https://uniqueworldmart.com/sitemap.xml`.
