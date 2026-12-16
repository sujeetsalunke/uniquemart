# ERP Audit: Missing Features and Coverage Gaps

Audit date: 2026-12-05 (Asia/Kolkata). These are product gaps, policy questions, or audit coverage gaps; they are not all confirmed bugs.

## Product / policy gaps

| Area | Gap or open question | Impact | Recommended next step |
|---|---|---|---|
| Dispatch | Enforce destination address or model an explicit pickup flow end-to-end. | Prevents incomplete dispatch records and ambiguous challans. | Confirm business policy, then validate in UI, request, and service. |
| Communication templates | Some WhatsApp placeholders remain unresolved in follow-up and dispatch link previews. | Users can transmit literal tokens to customers. | Shared renderer + required-variable checks + template regression tests. |
| CRM data completeness | Customer GSTIN, address, state, and contact fields can be optional. | Quote tax and delivery details may be incomplete. | Define required fields by customer/order type and validate at conversion. |
| Role administration | RBAC matrix and save flow work in a scoped browser retest, but full role/action/endpoint coverage, audit trail, and tenant-aware behavior were not exhaustively verified. | Incorrect scopes could hide or expose records. | Run the 12-role × 21-module authorization matrix with one isolated user per role. |
| Shared KPIs | Dashboard may share tenant-wide leads while list visibility remains own-scoped. | User may see aggregate data without list details; acceptable only if intended. | Confirm product intent and align dashboard/query policy. |
| Data quality | Lead source registry includes overlapping labels (e.g. Website Form/Website and WhatsApp Inquiry/WhatsApp). | Reporting can split the same channel across labels. | Choose canonical values and migrate only after approval. |

## Coverage gaps (not verified as absent features)

- Lead-to-delivery flow is not complete in this retest: no quote acceptance, order-from-accepted-quote, final challan, shipment, or delivery confirmation.
- Product edit/media upload, customer document upload/merge, category and branding CRUD, team-user CRUD, company-settings save, and the remaining master groups were not exercised.
- Not every field, invalid boundary, duplicate case, edit, export, import, pagination, filter, or delete/archive path was tested.
- Reports and CSV exports were not reconciled against all source tables.
- SMTP/WhatsApp/courier/payment gateways, webhooks, background workers, and scheduled automation were not triggered.
- Backup/restore, concurrency/load, accessibility, mobile layout, browser compatibility, and cross-tenant isolation remain unverified.
- Automated suite uses SQLite `:memory:`; live MySQL schema integrity is checked by `system:verify`, but this is not full MySQL behavior coverage.

## Verified strengths

- Main user flows span leads, customers, products, quotations, order fulfillment, messaging, automation, reports, team, permissions, and audit logs.
- The current permission matrix exposes 12 roles and 105 module/action combinations per role.
- Lead create with omitted optional budget and customer-to-quotation preselection both pass the new browser retest.
- A synthetic master record create/edit, quotation create/revision, and temporary role change/restore passed in Chrome.

## Existing data and test precautions

Audit test records are retained in MySQL `unique_crm`; names use `[AUDIT-TEST]` where the form permits. No external communication or real payment was made. Cleanup needs an explicit scoped plan because the test database contains pre-existing records too.
