# API & Route Documentation

## Current audit note — 2026-12-05

The live navigation and `routes/web.php` expose Inertia web flows for leads/follow-ups, customers, catalog/branding, quotations, orders/production/dispatch/payments, team/roles, masters/settings, marketing, reports, and audit logs. The audit opened representative read-only pages; it did not submit state-changing routes, test every route response, or verify external integrations. Refer to [`docs/audits/ERP_AUDIT.md`](audits/ERP_AUDIT.md) for the checked screens and limits.

- **Base URL:** `http://localhost:8080` / `https://crm.uniquemart.com`
- **Protocol:** HTTP/2 over HTTPS (Inertia SPA & JSON Payloads)
- **Authentication:** Laravel Session (Web) / Sanctum Token (API)
- **Evidence:** `routes/web.php`, `app/Http/Controllers/*`

---

## 1. Authentication Endpoints

| Method | Endpoint | Description | Auth Required | Parameters / Body |
|---|---|---|---|---|
| `GET` | `/login` | Render Login Page | Guest | None |
| `POST` | `/login` | Authenticate User Session | Guest | `email` (string), `password` (string), `remember` (bool) |
| `POST` | `/logout` | Invalidate Session | Yes | None |
| `GET` | `/forgot-password` | Render Password Reset Request | Guest | None |
| `GET` | `/profile/security` | Profile & Session Security View | Yes | None |
| `POST` | `/profile/password` | Update User Password | Yes | `current_password`, `password`, `password_confirmation` |

---

## 2. Core Business Endpoints (Phase 0 - 2)

### 2.1 Leads & Follow-ups
| Method | Endpoint | Action | Key Parameters |
|---|---|---|---|
| `GET` | `/leads` | List all leads | Filters: `status_id`, `source_id`, `search` |
| `POST` | `/leads` | Create a new lead | `contact_name`, `company_name`, `phone`, `email`, `source_id`, `status_id`, `estimated_value` |
| `GET` | `/leads/{id}` | View lead detail | ID of lead (Note: requires route model binding fix to `{lead}`) |
| `POST` | `/leads/{id}/followup` | Log a follow-up action | `scheduled_at`, `outcome`, `notes` |
| `GET` | `/followups` | Telecaller follow-up desk | Date filters, completion status |

### 2.2 Customers & Directory
| Method | Endpoint | Action | Key Parameters |
|---|---|---|---|
| `GET` | `/customers` | List all customer accounts | Search, industry segment filter |
| `POST` | `/customers` | Create a customer | `company_name`, `contact_person`, `phone`, `email`, `gstin`, `state_code` |

### 2.3 Products & Customization Catalog
| Method | Endpoint | Action | Key Parameters |
|---|---|---|---|
| `GET` | `/products` | List product catalog | Category filter, active status |
| `GET` | `/products/create` | Render product creation form | None |
| `POST` | `/products` | Store new product with variants & bulk pricing | `sku`, `name`, `category_id`, `hsn_code`, `gst_rate`, `base_cost`, `selling_price`, `variants[]`, `bulk_pricing[]` |
| `GET` | `/products/categories` | List categories | Parent hierarchy |
| `POST` | `/products/categories` | Create category | `name`, `slug`, `parent_id` |
| `GET` | `/customization-options` | List branding methodologies | None |
| `POST` | `/customization-options` | Create branding method | `name`, `type`, `setup_cost`, `unit_cost` |

### 2.4 Quotations Proposal Engine
| Method | Endpoint | Action | Key Parameters |
|---|---|---|---|
| `GET` | `/quotations` | List quotations | Status, date, customer filters |
| `GET` | `/quotations/create` | Render quotation builder | None |
| `POST` | `/quotations` | Generate new quotation | `customer_id` or `lead_id`, `valid_until`, `items[]` (quantities, discounts, customizations) |
| `GET` | `/quotations/{id}` | View quotation details | Quotation ID |
| `POST` | `/quotations/{id}/revision` | Clone quotation as new version | Quotation ID |

---

## 3. Administration & Configuration Endpoints

| Method | Endpoint | Action |
|---|---|---|
| `GET` | `/team/users` | List system users and active employees |
| `POST` | `/team/users` | Invite/create new user account with role |
| `GET` | `/team/roles` | View roles and permission assignments |
| `GET` | `/masters` | View and edit master lookup tables |
| `POST` | `/masters/sources` | Add new lead source |
| `GET` | `/settings/company` | View company profile and settings |
| `POST` | `/settings/company` | Update company configuration and GST data |

## Email Center routes

Authenticated routes require company settings and email permissions. Writes also require the corresponding Email Center permission and settings update access.

| Method | Path | Purpose |
|---|---|---|
| GET | `/email-center` | Admin and filtered history; dispatch filters include state, event, dates and entity. |
| POST | `/email-center/preview` | Render synthetic preview data. |
| POST | `/email-center/test` | Send an explicitly confirmed sample test. |
| GET | `/email-center/templates/{key}` | List company versions. |
| POST | `/email-center/templates/{key}/draft` | Save a new draft. |
| POST | `/email-center/templates/{key}/publish` | Publish a saved version. |
| POST | `/email-center/templates/{key}/restore` | Copy an earlier version to a draft. |
| POST | `/email-center/rules/{key}/dry-run` | Check an authorized sample record without sending. |
| POST | `/email-center/rules/{key}` | Save a rule; automatic mode requires a valid dry run and confirmation. |
| POST | `/email-center/preferences` | Record suppression or a permitted preference; marketing consent cannot be granted here. |
| POST | `/email-center/preferences/lookup` | Look up the company scoped preference for a supplied address. |
| POST | `/email-center/dispatches/{id}/retry` | Requeue an eligible dispatch. |
| GET | `/emails/center-templates` | List applicable published manual templates for an authorized record. |
| GET | `/emails/quotation-template/{quotation}` | Render the authorized published quotation template. |

`POST /emails/send` accepts an `email_center_version_id` and UUID `request_id` for published manual dispatch. Public signed GET/POST routes `/email/consent/{company}/{hash}` and `/email/unsubscribe/{company}/{hash}` require a valid, unexpired signature; POST confirms the action. Website enquiries may submit `marketing_opt_in` and must confirm by email before marketing sends.

Website product enquiries send `items[].product_id`, `items[].quantity` and optional `items[].branding_notes` to `POST /api/public/website-leads`. The CRM calculates prices from its own catalog.

See [operations](EMAIL_CENTER_OPERATIONS.md) for queue behavior and limitations.
