# Coding Standards & Architecture Patterns

- **Target Language Versions:** PHP 8.3 | ECMAScript 2024 (Vue 3.5, Node 20+)
- **Framework Standards:** Laravel 11.x, Inertia.js v3, Tailwind CSS v4

---

## 1. Backend PHP Standards (Laravel 11 / PHP 8.3)

### 1.1 Language Features & Typing
- Use strict typing where applicable.
- Leverage PHP 8.3 constructor property promotion, match expressions, and typed properties.
- Use explicit return type hints on all controller methods, service methods, and Eloquent relationships.

### 1.2 Controllers & Thin Architecture
- Controllers must remain thin. HTTP controllers handle input validation, delegate to dedicated Service classes, and return Inertia responses or redirects.
- Do not place heavy calculations (GST breakdowns, sequence number generation, quotation totals) directly inside controller actions.

### 1.3 Form Requests & Validation
- Validate all incoming user inputs. Use dedicated Form Request classes for multi-field forms (e.g. Quotation creation, Lead intake, Product catalog).
- Strip harmful HTML via `InputSanitizationMiddleware` while maintaining sanitization at request boundaries.

### 1.4 Eloquent Models & Multi-Tenancy
- Every business model must include `App\Traits\TenancyScope` and `App\Traits\HasAuditAttribution`.
- Always define `$fillable` explicitly (never use `$guarded = []` on business models).
- Always define explicit casts using `protected function casts(): array`.
- Soft delete implementation must use `Illuminate\Database\Eloquent\SoftDeletes`.

---

## 2. Frontend Standards (Vue 3 & Inertia v3)

### 2.1 Component Structure
- Always use Vue 3 `<script setup>` syntax.
- Use Inertia.js `<Link>` for internal SPA routing; do not use raw `<a>` tags.
- Use `useForm` from `@inertiajs/vue3` for all interactive forms to manage validation errors and processing states.

### 2.2 Styling with Tailwind CSS v4
- Use semantic Tailwind utility classes.
- Ensure all screens are mobile-responsive (use `hidden md:table-cell`, responsive drawers, flex-wrap).
- Maintain consistent status badge styling:
  - Active / Won / Approved: `bg-emerald-50 text-emerald-700 ring-emerald-600/20`
  - Pending / Sent / Progress: `bg-amber-50 text-amber-700 ring-amber-600/20`
  - Lost / Cancelled / Rejected: `bg-rose-50 text-rose-700 ring-rose-600/20`
  - Draft / Archived: `bg-slate-50 text-slate-700 ring-slate-600/20`

---

## 3. Indian Business & Localization Conventions

1. **Currency:** All financial amounts displayed as INR (`₹`). Use Indian digit grouping (`1,00,000.00`) in UI and PDF documents.
2. **Dates:** Display dates formatted as `DD-MM-YYYY` or `DD-MM-YYYY hh:mm A`. Store normalized UTC in database.
3. **GST Tax Calculation Rules:**
   - Intra-state (Customer `state_code` === Company `state_code` e.g., '27' Maharashtra): Split equally into **CGST** and **SGST** (e.g. 9% + 9% for 18% GST).
   - Inter-state (Customer `state_code` !== Company `state_code`): Single **IGST** (18%).
   - Calculation must be performed at the line-item taxable subtotal level, then summed to prevent rounding errors.

