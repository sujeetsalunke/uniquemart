
# Architecture Decision Records (ADRs)

## Audit evidence note — 2026-12-05

The latest read-only implementation audit and module ratings are in [`docs/audits/ERP_AUDIT.md`](audits/ERP_AUDIT.md). They record current UI/code evidence and open risks; they are not approvals for proposed architecture changes and do not supersede these ADRs.


- **Standard:** MADR / Nygard format
- **Authority:** Binding project architectural decisions


---

## ADR-001: Laravel 11 + Inertia.js v3 + Vue 3 Monolith

- **Context:** Need rapid fullstack delivery with tight database validation, admin-heavy screens, and rich interactive components (live GST calculator, quotation builder).
- **Decision:** Selected Laravel 11 + Inertia.js v3 + Vue 3.5. Rejected standalone Node/NestJS or decoupled REST API + React SPA.
- **Consequences:** Eliminates API serialization boilerplate, route duplication, and token refresh complexity. Provides instant server-driven routing while retaining Vue 3 SPA responsiveness.

---


## ADR-002: Direct Meta WhatsApp Cloud API Integration

- **Context:** WhatsApp is the primary communication channel for Indian B2B buyers. Third-party BSPs (Wati, Interakt) introduce per-conversation markups and vendor lock-in.
- **Decision:** Integrate directly with Meta WhatsApp Cloud API behind a clean provider interface (`WhatsAppServiceInterface`).
- **Consequences:** Direct billing from Meta, full control over webhook receipt, and zero middleman fee. Requires engineering automated template approval tracking and webhook failure retries.

---

## ADR-003: Logical Multi-Tenancy from Day One (`company_id`)

- **Context:** Release 1.0 is single-company, but business roadmap anticipates multi-branch and future SaaS distribution.
- **Decision:** Add `company_id` to all business tables and enforce it automatically via `App\Traits\TenancyScope`.
- **Consequences:** Near-zero initial cost. Prevents catastrophic database refactoring later when adding branches or tenants.

---

## ADR-004: Dual Quotation Approval Separation

- **Context:** Previous drafts conflated internal discount approval by Sales Managers with customer commercial acceptance of the quotation.
- **Decision:** Split into two distinct states: `internal_approval_status` (`not_required`, `pending`, `approved`, `rejected`) and `customer_acceptance` (`draft`, `sent`, `viewed`, `accepted`, `rejected`, `expired`).
- **Consequences:** Order conversion strictly requires both internal discount sign-off AND verified customer acceptance evidence.

---

## ADR-005: Lean Production Pipeline & Mandatory Artwork Gate

- **Context:** Gifting merchandise orders vary between off-the-shelf stock items and customized branded products. Fixed granular shop-floor stages create adoption friction.
- **Decision:** Collapsed production stages to **In Production &rarr; Ready for Dispatch**, configured via stage templates in Masters. For custom orders, introduced a hard **Customer Artwork Approval Gate** requiring proof upload and client sign-off evidence before production can start.
- **Consequences:** Drastically reduces shop-floor data entry burden while eliminating the #1 source of corporate gifting customer disputes (unapproved logo placement/color discrepancies).

---

## ADR-006: Dedicated Atomic Sequence Counters Table

- **Context:** Current code used `count() + 1` for lead, quotation, customer, and order numbers, leading to race conditions and unique constraint crashes during concurrent submissions.
- **Decision:** Implement a `sequence_counters` table utilizing MySQL row-level locking (`SELECT ... FOR UPDATE`) with strict Indian Fiscal Year formatting (`{PREFIX}/{FY}/{SEQ}`).
- **Consequences:** Completely prevents duplicate code generation and race conditions in production.

---

## ADR-007: Email Center additive storage

- **Context:** Template versions, dispatch deduplication and consent need company scoped records and constraints.
- **Decision:** Add separate template, version, rule, dispatch and preference tables. Keep branding in existing settings and retain legacy templates and email logs. The owner approved application to local MySQL on 16 December 2026.
- **Consequences:** New rules default to off. Composite foreign keys protect version ownership. The application creates new versions and controls publishing and dispatch transitions. Only quotation dispatch is connected in this phase. Production rollout and automatic sending require separate approval.
