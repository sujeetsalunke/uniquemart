# API Contract — Laravel CRM (`uniqueworldstore.in`) ↔ Next.js (`uniqueworldmart.com`)

> **Auth Header (Server-to-Server Only):** `X-Website-Token: <WEBSITE_API_TOKEN>`  
> **Base URL (Local):** `http://127.0.0.1:8000/api/public`  
> **Base URL (Prod):** `https://uniqueworldstore.in/api/public`  
> **Media URL:** `<CRM_STORAGE_URL>/<file_path>` (or `<CRM_BASE_URL>/images/...` for static brand assets)

---

## Layer A: Laravel CRM Public APIs (`uniqueworldstore.in/api/public/*`)

### 0. `GET /api/public/health`
Healthcheck endpoint for deployment & uptime checks.
```json
{ "status": "ok", "timestamp": "2026-12-14T16:45:00Z" }
```

### 1. `GET /api/public/bootstrap`
Returns global storefront configuration, **CRM Brand Assets**, live stats, and navigation trees (cached 15 min in Next.js ISR).
```json
{
  "company": {
    "id": 1,
    "name": "Unique World",
    "trade_name": "Unique World",
    "email": "sales@uniqueworldstore.in",
    "phone": "+91 ...",
    "whatsapp_number": "91...",
    "address": "...",
    "city": "Pune",
    "gstin": "..."
  },
  "brand": {
    "logo_url": "https://uniqueworldstore.in/images/unique-world-logo.jpg",
    "icon_url": "https://uniqueworldstore.in/images/unique-world-icon.png",
    "theme": {
      "primary": "#0284C7",
      "accent": "#DC2626",
      "success": "#16A34A",
      "warning": "#F59E0B"
    },
    "gtm_id": null
  },
  "stats": {
    "products_count": 48,
    "categories_count": 14,
    "clients_count": 12
  },
  "categories": [
    {
      "id": 1,
      "name": "Corporate T-Shirts",
      "slug": "corporate-t-shirts",
      "parent_id": null,
      "is_featured": true,
      "is_kit": false,
      "show_fabric_spec": true,
      "is_customizable": true,
      "show_print_position": true,
      "variant_dimension_label": "Size",
      "icon_url": "...",
      "banner_url": "...",
      "products_count": 12,
      "children": []
    }
  ],
  "industries": [{ "id": 1, "name": "Corporate Office", "slug": "corporate-office" }],
  "occasions": [
    { "slug": "diwali-gifts", "label": "Diwali Gifts" },
    { "slug": "welcome-kits", "label": "Welcome Kits" },
    { "slug": "events", "label": "Events & Exhibitions" },
    { "slug": "eco-friendly", "label": "Eco-Friendly" }
  ],
  "budget_bands": [
    { "slug": "under-300", "label": "Under ₹300", "min": 0, "max": 300 },
    { "slug": "300-500", "label": "₹300 – ₹500", "min": 300, "max": 500 },
    { "slug": "500-1000", "label": "₹500 – ₹1,000", "min": 500, "max": 1000 },
    { "slug": "above-1000", "label": "Above ₹1,000", "min": 1000, "max": null }
  ]
}
```

### 2. `GET /api/public/home`
Returns `{ banners, featured_categories, trending_products, bestseller_products, clients, testimonials, latest_blogs }`.

### 3. `GET /api/public/categories`
Returns full active parent & child categories directory with descriptions, banner URLs, SEO meta, and product counts for `/categories`.

### 4. `GET /api/public/products`
**Query Params:** `category` (slug), `occasion`, `industry`, `min_price`, `max_price`, `max_moq`, `fabric_id`, `q`, `sort` (`featured|price_asc|price_desc|newest`), `page`, `per_page` (default `24`, max `48`).  
**Response:** `{ data: ProductSummary[], meta: { current_page, last_page, per_page, total }, active_category?: CategoryDetail, filters: { fabrics, price_range } }`.

### 5. `GET /api/public/products/search-suggest?q=...`
Fast lightweight autocomplete for Header Search Bar (returns top 6 matching active products: `id`, `name`, `slug`, `sku`, `image_url`, `selling_price`, `moq`).

### 6. `GET /api/public/products/{slug}`
Returns full product detail:
```json
{
  "product": {
    "id": 10,
    "sku": "TSH-POLO-01",
    "name": "Bio-Washed Polo T-Shirt",
    "slug": "bio-washed-polo-t-shirt",
    "selling_price": 350.00,
    "moq": 50,
    "uom": "PCS",
    "hsn_code": "6105",
    "gst_rate": 18.00,
    "short_description": "...",
    "long_description": "...",
    "specs_json": [{ "label": "GSM", "value": "240 GSM" }],
    "occasions_json": ["welcome-kits", "events"],
    "meta_title": "...",
    "meta_description": "...",
    "fabric": { "id": 1, "name": "100% Combed Cotton" },
    "category": { "id": 1, "name": "...", "slug": "...", "show_fabric_spec": true, "is_customizable": true, "show_print_position": true, "variant_dimension_label": "Size", "is_kit": false },
    "media": [{ "id": 1, "file_type": "image", "url": "...", "is_primary": true }],
    "variants": [{ "id": 5, "variant_sku": "...", "color": "Navy", "size": "L", "material": null, "price_modifier": 0 }],
    "bulk_pricing": [{ "min_qty": 100, "max_qty": 249, "discount_type": "percentage", "discount_value": 10 }]
  },
  "customization_options": [{ "id": 1, "name": "Chest Embroidery", "type": "embroidery", "setup_cost": 500, "unit_cost": 40 }],
  "print_positions": [{ "id": 1, "name": "Left Chest" }],
  "related_products": []
}
```

### 7. CMS Read Endpoints (`GET /api/public/cms/*`)
- `GET /api/public/cms/faqs` → `{ faqs: [...] }`
- `GET /api/public/cms/clients` → `{ clients: [...], testimonials: [...] }`
- `GET /api/public/cms/catalogs` → `{ catalogs: [...] }` (active products/categories with PDF spec sheets)
- `GET /api/public/cms/blogs` → paginated published blogs
- `GET /api/public/cms/blogs/{slug}` → `{ blog, related_blogs }`
- `GET /api/public/cms/city/{slug}` → `{ city_page, featured_products }`
- `GET /api/public/cms/sitemap-data` → `{ categories: [{slug, updated_at}], products: [{slug, updated_at}], cities: [{slug, updated_at}], blogs: [{slug, updated_at}] }`

### 8. `POST /api/public/website-leads` (`multipart/form-data`)
Unified lead intake for `Enquire Now`, `Quote Basket`, and `Contact Us`:
- **Fields:** `contact_name*`, `phone*`, `company_name*`, `email`, `city`, `industry`, `gst_number`, `is_sample_request`, `notes`, `utm_source`, `utm_medium`, `utm_campaign`, `logo_file` (`png,jpg,jpeg,webp,pdf <= 5MB`; `.svg` disallowed on public uploads), `items[]` (`product_id`, `variant_id?`, `customization_option_id?, print_position_id?`, `quantity`, `branding_notes?`).
- **Response (`201 Created`):**
```json
{
  "lead_code": "LD-2026-0042",
  "message": "Your bulk quote request has been received. Our team will reach out within 2 hours."
}
```

### 9. `POST /api/public/track-status` (`application/json`)
**Request:** `{ "reference_number": "ORD-2026-0001", "phone": "9876543210" }`  
**Response (`200 OK`):**
```json
{
  "type": "order",
  "reference_number": "ORD-2026-0001",
  "status": "in_production",
  "client_name": "TechCorp Solutions",
  "milestones": [
    { "key": "confirmed", "label": "Order Confirmed", "completed": true, "date": "2026-12-10" },
    { "key": "artwork", "label": "Artwork Approved", "completed": true, "date": "2026-12-11" },
    { "key": "production", "label": "In Production", "completed": true, "date": null },
    { "key": "dispatched", "label": "Dispatched", "completed": false, "tracking_number": null, "courier_name": null }
  ]
}
```

---

## Layer B: Next.js BFF Proxy Routes (`uniqueworldmart.com/api/*`)
- `GET /api/search-suggest?q=...` → Proxies to CRM `GET /api/public/products/search-suggest`
- `POST /api/quote` → Validates honeypot (`website_url_hp`) + forwards `multipart/form-data` with `X-Website-Token` to CRM `POST /api/public/website-leads`
- `POST /api/track` → Forwards `{ reference_number, phone }` with `X-Website-Token` to CRM `POST /api/public/track-status`
- `POST /api/revalidate` → Secret-protected webhook (`REVALIDATE_SECRET`) to purge Next.js ISR cache when CRM updates products/CMS

---

## Layer C: CRM Internal Admin Routes (`uniqueworldstore.in/website-cms/*`)
Protected by `auth` + `marketing` RBAC permissions:
- `GET /website-cms`
- `POST/PUT/DELETE /website-cms/banners/{banner?}`
- `POST/PUT/DELETE /website-cms/clients/{client?}`
- `POST/PUT/DELETE /website-cms/testimonials/{testimonial?}`
- `POST/PUT/DELETE /website-cms/faqs/{faq?}`
- `POST/PUT/DELETE /website-cms/city-pages/{cityPage?}`
- `POST/PUT/DELETE /website-cms/blogs/{blog?}`
