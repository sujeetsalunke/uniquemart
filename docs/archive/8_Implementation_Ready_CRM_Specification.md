# CRM Platform — Implementation-Ready Specification

**Client:** B2B Customized Products & Corporate Gifting Enterprise
**Version:** 1.0 | **Date:** 1 September 2026 | **Status:** Draft for Client Review
**Supersedes:** None. **Relationship to source docs:** The FRD remains the baseline module reference. This specification consolidates all seven source documents, resolves their inconsistencies, registers missing requirements, and records binding architectural decisions. **Where this spec conflicts with PRD/BRD/SRS/FRD/NFR/Scope/Roles, this spec wins** until the client approves otherwise.

**Inputs:** `1_Project_Vision_PRD.docx`, `2_Business_Requirements_BRD_1.docx`, `3_Software_Requirement_Specification_SRS.docx`, `4_Functional_Requirements_FRD.docx`, `5_Non_Functional_Requirements_NFR.docx`, `6_Scope_and_Future_Scope.docx`, `7_User_Roles_and_Permissions.docx`, `CRM_Documentation_Audit_and_Phased_Plan.md`.

---

## 1. What We Are Building (Consolidated Understanding)

A purpose-built, web-based B2B CRM for an Indian customized-merchandise / corporate-gifting manufacturer. The system's spine is the business workflow:

```
Lead → Follow-up → Quotation → Order → [production pipeline per order template] → Dispatch → Delivered → Payment → Reorder
```

**Production detail is internal to the Order, not part of the CRM's headline flow** (client decision, 1 Sep 2026): the FRD's fixed Design → Production → Printing/Embroidery → Packing chain is collapsed to a lean default — **In Production → Ready for Dispatch** — with an optional **Design (customer approval)** stage for custom/branded orders only. Stage sets are configurable per order type via workflow templates (§7.8); richer granularity can be re-added later without code.

**The business problems being solved (from BRD §2):** leads live in phones and notebooks; follow-ups depend on memory; quotations are rebuilt manually (30–60 min each); no sales↔production visibility bridge; no lead-source ROI; manual reporting.

**Success KPIs (from PRD §6, binding for UAT):**

| KPI | Target |
|---|---|
| First response to new lead | < 2 business hours |
| Lead → Quotation conversion | ≥ 40% |
| Quotation → Order conversion | ≥ 25% |
| Follow-up on-time completion | ≥ 90% |
| Quotation generation time | < 5 minutes |
| Zero un-actioned leads older than 24 h | enforced by exceptions list |

**In scope (Release 1.0):** 21 modules — Authentication, Dashboard, Leads, Follow-ups, Customers, Products, Quotations, Orders, WhatsApp CRM, Email CRM, Marketing Automation, WhatsApp Marketing, Email Marketing, Lead Capture, Segmentation, Documents, Notifications, Reports, Team Management, Masters, Settings.

**Explicitly out of scope (R1):** Accounting/GL, payroll, inventory, MRP/shop-floor scheduling, e-invoice/e-way bill, payment gateway, customer/vendor portals, native mobile app, AI features, multi-company/branch, SaaS packaging.

**Users (R1):** ~10–20 internal users across 12 active roles (see §8). Customers never log in during R1.

---

## 2. Architect's Review — Weak Decisions Challenged

These are the decisions in the source documents I push back on, with verdicts. Each is either **adopted with modification** or **overruled** in this specification.

### 2.1 Building WhatsApp + Email + Marketing Automation fully in-house — CHALLENGED
**Issue:** Four modules (WhatsApp CRM, Email CRM, WhatsApp Marketing, Email Marketing, Marketing Automation) are the highest-risk, highest-maintenance part of the build. Meta's WhatsApp Cloud API policy surface (template approval, 24-hour service window, quality rating, messaging tiers, opt-out enforcement) is a moving target; email deliverability (SPF/DKIM/DMARC, bounce handling, IP warm-up) is operationally demanding.
**Verdict — Adopted with modification:** Keep the modules, but (a) integrate **WhatsApp Cloud API directly** (no BSP middleman markup) behind a provider interface, (b) use a **transactional email provider** (SES/Postmark class) behind a provider interface, (c) R1 Marketing Automation is **slimmed to four rule families** (welcome, quotation no-response, payment-due, reorder) and bulk campaign builders stay but with conservative pacing — see §7.12–7.14. A WhatsApp BSP remains a swap-in alternative if the client prefers managed onboarding.

### 2.2 All 21 modules bundled into "Release 1.0" — CHALLENGED
**Issue:** Scope doc commits all 21 modules to R1 with no internal gates; the audit already flagged this. "R1" as one undifferentiated blob maximizes delivery risk and delays the first usable increment.
**Verdict — Adopted with modification:** R1 = Phases 0–6 with **hard phase gates and acceptance criteria per phase** (§12). Marketing modules are the last to go live and can be deferred one release without breaking the sales spine. The client must sign off the phase plan, not just "R1".

### 2.3 Blanket 30-minute session timeout — OVERRULED
**Issue:** NFR 2.7 sets 30 min idle timeout for everyone. Production/dispatch/shop-floor users on mobiles will be logged out mid-update and will hate the system; forced re-authentication is a top-3 adoption killer for this user class (and adoption risk is already in the PRD risk register as High).
**Verdict:** Role-based idle timeout — **30 min for Admin/Super Admin/Accountant, 8 h sliding window for field/production/dispatch/telecaller roles**, absolute cap 12 h, instant revocation on deactivation. Configurable in Settings.

### 2.4 RPO of 24 hours — OVERRULED
**Issue:** NFR §7 floats RPO ≤ 24 h. For a system of record holding live sales pipeline and payment status, losing a day of quotations and payment updates on failure is unacceptable and unnecessary — managed databases give point-in-time recovery cheaply.
**Verdict:** **RPO ≤ 1 h** (continuous binlog/WAL archiving or managed PITR), **RTO ≤ 4 h**, cross-region backup copies, quarterly restore drills (documented, not assumed).

### 2.5 "Approved" quotation status conflates two different approvals — OVERRULED
**Issue:** FRD module 7 and BRD 4.3 mix (a) internal discount approval (Sales Manager above threshold) with (b) customer acceptance of the quotation, into one `status` field. Orders may only be created from "Approved" quotations (FRD 8) — meaning an internally-approved-but-not-yet-accepted quotation wrongly blocks order creation, and a customer "we accept" on WhatsApp has no place to be recorded.
**Verdict:** Split into **`internal_approval_status`** (not_required / pending / approved / rejected, driven by discount threshold) and **`customer_acceptance`** (sent / viewed / accepted / rejected / expired, with acceptance evidence: who, when, channel). Order creation requires both. See §7.7.

### 2.6 "Design Approved" is modeled as an internal-only stage — CHALLENGED
**Issue:** In customized products, the single most dispute-prone step is **the customer approving the artwork/design proof before production**. The FRD workflow has `Design Pending → Design Approved` with the Designer updating status; nothing captures customer sign-off. Reprints, delays and "that's not what we approved" escalations follow.
**Verdict:** `Design Approved` **requires a customer-approval evidence record** (proof attachment + approver name + timestamp + channel, typically WhatsApp reply screenshot or email) before the stage can be marked complete. Skipping requires manager override with logged reason. This is a hard gate in Order Management.

### 2.7 Payment tracking as status-only — CHALLENGED
**Issue:** BRD 6.5 and FRD 8 track `payment_status: Pending / Partially Paid / Paid` with **no amounts**. "Partially Paid" without amounts cannot drive payment-due automation, reorder gating, or the Accountant's job. B2B gifting convention is advance-before-production, balance-before/after-dispatch.
**Verdict:** Add an order-level **payment schedule** (e.g., advance % due before production start, balance % due before dispatch — configurable) and a **payments ledger** (amount, date, mode, reference, recorded_by). Outstanding = order total − ledger sum; payment status is derived, not hand-set. Still not accounting (no GL, no invoices beyond documents) — receivable visibility only. See §7.8.

### 2.8 Fixed "Printing/Embroidery" stages for every order — CHALLENGED (client concurred)
**Issue:** A print job does no embroidery; a stock-item order does neither. Forcing every order through the FRD's fixed chain (Design → Production → Printing/Embroidery → Packing) creates fake work, meaningless overrides, and data-entry burden for the shop-floor users whose adoption is the top project risk. Client review (1 Sep 2026) confirmed: granular production stages are not needed as a fixed flow.
**Verdict:** **Workflow stage templates** in Masters, selected per order at creation — with **lean defaults**:
- `Stock item`: In Production → Ready for Dispatch → Dispatched
- `Custom order`: Design (customer-approval gate) → In Production → Ready for Dispatch → Dispatched

Production and Printing/Embroidery are collapsed into a single **In Production** stage. Two states remain non-negotiable because they carry business rules: **Ready for Dispatch** (gates the dispatch-pending queue and Dispatch role) and, for custom orders, **Design approval** (customer sign-off evidence — §2.6). A finer split can be re-added per template later without code. See §7.8.

### 2.9 No multi-tenancy now, "SaaS Version" someday — ADOPTED WITH MODIFICATION
**Issue:** Schema in FRD has no tenant scoping; future-scope lists "SaaS Version" and "Multi-Company". Retrofitting tenant isolation into a live system is one of the most expensive refactorings there is.
**Verdict:** R1 is single-company deployment, but **all business tables carry `company_id`** and all queries scope through it from day one. Cost now: near zero. Cost later if skipped: a rewrite. Future "Multi-Company" then becomes a deployment/UX problem, not a data problem.

### 2.10 "Real-time dashboard" — CLARIFIED
**Verdict:** R1 dashboards are **poll-based** (60 s auto-refresh, on-load always) with server-side KPI aggregates. "Real-time" in marketing copy becomes "live, auto-refreshing". Push (SSE/WebSockets) is a future enhancement, not R1.

### 2.11 Inbound email ("emails sent **or received**") in R1 — CHALLENGED
**Issue:** FRD module 10 postcondition requires retaining received emails. True two-way email inbox means inbound parsing, threading, and spam handling — significant scope for the least-differentiating channel (the client's customers live on WhatsApp).
**Verdict — decision for client (D-06):** Recommended R1 scope: **outbound email + unique reply-to addressing** so customer replies are captured and threaded where the provider supports inbound parsing; if provider support is weak, fall back to outbound + manual logging in R1. Full two-way inbox deferred.

### 2.12 Custom build vs off-the-shelf — ADOPTED (with eyes open)
The PRD's custom-build rationale is legitimate for this workflow (production-stage tracking and WhatsApp-first selling are poorly served by generic CRMs), but two consequences must be accepted: (1) commodity features (campaigns, reporting) will cost more and mature slower than SaaS equivalents; (2) the team owns Meta/email policy compliance permanently. This is a conscious trade, recorded here for the client.

---

## 3. Missing Requirements — Registered and Resolved

Gaps found across the seven documents (beyond the audit's list). Each is resolved by a section of this spec unless marked as an open client decision.

| # | Missing requirement | Resolution |
|---|---|---|
| G-01 | `unique.docx` (original feature inventory) referenced by SRS — not in repo | **Open D-01** — obtain; used to verify 21-module completeness |
| G-02 | Business-hours calendar & timezone for "< 2 business hours" SLA | §5.9 Business Hours engine |
| G-03 | Numbering schemes for quotations/orders (FY-based) | §5.6 Numbering |
| G-04 | Masters missing: Lost Reasons, Payment Modes, Dispatch Methods, Document Types, Workflow Stage Templates | §7.20 |
| G-05 | Payment amounts/schedule (only status existed) | §7.8 payments ledger |
| G-06 | Customer design-proof approval evidence | §7.8 design gate |
| G-07 | Workflow stage templates (print / embroidery / stock) | §7.8 |
| G-08 | HSN code & GST rate per product; intra/inter-state tax logic | §7.7, §11.1 |
| G-09 | DPDP Act 2023 compliance (consent, retention, grievance) | §11.3 |
| G-10 | WhatsApp template lifecycle (draft → submitted → approved/rejected → archived) & quality-rating monitoring | §9.2 |
| G-11 | File type/size limits — FRD says "see NFR" but NFR doesn't define them | §5.7 |
| G-12 | Duplicate **merge** workflow (detection exists; merge doesn't) | §7.5 |
| G-13 | Partial dispatch (dispatched qty vs ordered qty, POD capture) | §7.8 |
| G-14 | Customer PO reference & PO document on orders | §7.8 |
| G-15 | Concurrency policy for record edits | §5.8 |
| G-16 | Global search (leads/customers/orders/quotations) — absent everywhere | §5.10 |
| G-17 | Bulk actions on list views (assign, status change, export selection) | §5.11 |
| G-18 | Unified cross-channel customer timeline (calls, WhatsApp, email, notes, docs) | §7.5 |
| G-19 | Environments, CI/CD, monitoring, hosting topology | §4 |
| G-20 | Complete RBAC matrix (Roles doc covers 5 role columns × 12 modules; 12 roles × 21 modules needed) | §8 |
| G-21 | Seed data + onboarding checklist | §12, Phase 0 |
| G-22 | Data migration plan | §13 |
| G-23 | UAT plan / test strategy | §14 |
| G-24 | SLA escalation mechanics (what actually happens at breach) | §5.9 |
| G-25 | Rounding rules for GST & totals (paise) | §11.1 |
| G-26 | Currency/date/locale conventions | §5.5 |
| G-27 | Role naming inconsistency (BRD "Production" vs Roles "Production Manager/Designer/Dispatch"; PRD "Business Owner" vs Roles "Super Admin") | §8 resolves: 12 active roles, mapping table included |
| G-28 | Sample-order path (small paid trial orders common in gifting) | **Open D-08** |
| G-29 | "Calls made" metric source (no telephony in R1) | §7.19 calls are manual entries; auto-counted only from logged follow-ups |
| G-30 | Audit-log retention & mandatory before/after scope | §5.4 |

---

## 4. System Architecture

### 4.1 Stack (binding recommendation)

| Layer | Choice | Rationale |
|---|---|---|
| Backend | **Laravel 11 (PHP 8.3)** | NFR already cites Laravel Sanctum as the exemplar; admin-heavy CRUD velocity; mature queues, auth, validation. Alternative (Node/NestJS) rejected: no ecosystem advantage for this workload |
| Database | **MySQL 8.0** (InnoDB) | Team-familiar, managed PITR available; Postgres acceptable substitute |
| Cache / queues | **Redis** + Laravel Horizon | Campaign pacing, reminders, PDF jobs, webhooks |
| Frontend | **Inertia.js + Vue 3 + Tailwind CSS** | SPA-like UX with server-side routing; mobile-responsive core |
| PDF | **Gotenberg** (HTML→PDF) with DomPDF fallback | Brand-accurate quotation/catalog PDFs, few-second budget |
| Object storage | S3-compatible (private bucket) | Documents/images, encrypted at rest, presigned downloads |
| WhatsApp | **Meta WhatsApp Cloud API** (direct) | See §9.2 |
| Email | Transactional provider (SES or Postmark class) | See §9.3 |
| SMS | MSG91/Twilio class, optional, OTP + critical alerts only | SRS 4.3 |
| Auth | Laravel Sanctum tokens (per NFR 2.1) | Token-based, future mobile clients |

### 4.2 Topology & environments

- **Cloud region:** ap-south-1 (Mumbai) — data residency for Indian business data.
- **Environments:** `staging` (client UAT) and `production`, identical topology; staging gets anonymized data only.
- **Compute:** app node(s) behind HTTPS LB/CDN; **dedicated queue workers** (never in-request work for campaigns/PDF/imports); scheduler for reminders/SLA sweeps.
- **CI/CD:** GitHub Actions — lint, static analysis, tests, migration dry-run, deploy with health checks and instant rollback.
- **Monitoring:** Sentry (errors), uptime probe (1-min), queue-health dashboard, integration health checks (WhatsApp/email) with alerting — per NFR §15.

### 4.3 Data-flow invariants

1. All outbound messaging (1:1 or campaign) flows **only** through the queue with per-provider throttles.
2. All file uploads go to object storage via signed, size/type-checked uploads; DB stores metadata + key only.
3. Every state change on core entities emits: audit log entry + timeline event + (conditionally) notification — one mechanism, three consumers.

---

## 5. Cross-Cutting Conventions (binding)

### 5.1 Identity & auth
- One human = one `users` row; `employees` is an extension profile (reporting manager, joined date), not a second identity.
- Single primary role per user (FRD business rule); fine-grained overrides via the permission matrix only.
- Password policy per NFR 2.4 (min 8, mixed classes, lockout after 5, no plain-text recovery). Password reset token TTL 30 min.

### 5.2 Tenancy
- Every business table carries `company_id`; R1 runs exactly one company. Global queries never bypass the scope (enforced by model-level default scope, verified by tests).

### 5.3 Soft delete & lifecycle
- Nothing user-visible is hard-deleted if referenced: leads with quotations/orders, products in use, master values in use → **archive/deactivate**. Deletion only by Admin on unreferenced records, always audited.

### 5.4 Audit log
- Mandatory before/after snapshots for: leads, customers, quotations, orders, payments, users/roles/permissions, settings, masters.
- Fields: actor, action, module, entity, before/after (JSON), IP, user-agent, timestamp.
- **Retention: 24 months** in DB, then archived to cold storage (7 years total). Login attempts (success/failure) log IP + device signature.

### 5.5 Locale & formats
- Currency INR (₹), `DD-MM-YYYY` display, `Asia/Kolkata` storage-normalized to UTC in DB, English UI. All strings externalized for future language packs (NFR §13). Numbers: Indian digit grouping (1,00,000) in UI and PDFs.

### 5.6 Numbering schemes
- Format `{PREFIX}/{FY}/{SEQ}` — e.g., `QT/26-27/0001`, `OR/26-27/0001` (FY = April–March).
- Per-company sequences table with row-level locking; gaps on rollback are acceptable, duplicates are not.

### 5.7 File uploads
- Allowed: jpg/png/webp/pdf/doc/docx/xls/xlsx. **Max 25 MB/file**, 100 files per entity, per-user upload quota configurable.
- Documents are polymorphic (`parent_type` + `parent_id`), versioned on duplicate filename, type-tagged (GST certificate, visiting card, PO, design proof, dispatch challan, invoice, other).
- Presigned downloads only; access checked against parent-entity record permissions at click time.

### 5.8 Concurrency
- Optimistic locking (updated_at version check) on quotations and orders; conflicts surface a merge-aware error, never silent overwrite.
- Two users editing one quotation: second save is blocked with refresh-and-reapply guidance.

### 5.9 Business Hours & SLA engine
- Configurable weekly calendar (e.g., Mon–Sat 10:00–19:00 IST) + holiday list, per company.
- **First response** = first outbound logged action (call note, WhatsApp, email) by the owner after capture.
- SLA sweep (scheduler): unresponded lead at SLA breach → flag + notify owner; +2 h → escalate to reporting manager; daily digest of SLA breaches to Sales Manager. KPI clocks pause outside business hours.

### 5.10 Global search
- One search box across leads, customers, quotations, orders, products (name/phone/email/GSTIN/SKU/number), results scoped by RBAC. Exact-match phone/GSTIN priority; fuzzy on names. (R1: DB-backed; search engine optional later.)

### 5.11 Bulk operations
- List views support multi-select bulk actions: assign/transfer, status change, export, segment tag, delete (per §5.3 rules). All bulk actions run as queued jobs with progress feedback and a per-row result report.

---

## 6. Domain Model (consolidated)

FRD's 42 tables are consolidated below; **new/changed tables are marked ★**. Full column-level DDL accompanies this spec as an appendix during Phase 0 design review.

```
company ★ ──< users ──> roles ──< permissions(role_id, module, action)
users ──< sessions, activity_logs, login_attempts ★

leads ──> lead_sources, lead_statuses, lead_priorities, segments(customer_categories), lost_reasons ★
leads ──< lead_notes, timeline_events(unified) ★, documents(polymorphic)
leads ──< follow_ups ──< follow_up_reminders
leads ──> users(owner) ; lead_transfer_log

customers ★(+merge) ──< customer_contacts, customer_notes, documents
customers > segments ; customers ──< quotations, orders

product_categories(tree) ──< products(+hsn_code ★, gst_rate ★, status) ──< product_variants, product_images

quotations ★(split approvals, state, numbering) ──< quotation_items, quotation_versions
orders ★(workflow_template, po_number, payment terms) ──< order_items ★(snapshot),
    order_stage_history, dispatches ★(qty, awb, POD), payments ★(ledger), documents

workflow_templates ★ ──< workflow_stages ★(sequence, responsible_role)

whatsapp_templates(+meta_id, category, approval_status ★) ──< whatsapp_messages(conversation-scoped)
conversations ★ (24h window tracking)
email_templates ──< emails ──< email_attachments

campaigns: whatsapp_campaigns ──< campaign_recipients ; email_campaigns ──< campaign_recipients
suppression_list ★ (WhatsApp opt-out ∪ email unsubscribe)

automation_rules ──< automation_log
lead_capture_sources(+hmac secret ★) ──< lead_capture_events ★
documents(polymorphic), document_types ★
notifications ──< notification_preferences ; notification_rules ★
employees ──< targets ; daily_activity (computed view) ★
masters: lead_sources, lead_statuses, lead_priorities, segments, lost_reasons ★,
    payment_modes ★, dispatch_methods ★, document_types ★, workflow_templates ★
settings: company_settings, integration_settings(encrypted), numbering_sequences ★,
    business_hours ★, holiday_calendar ★
backups, report_exports_log, audits ★
```

Key modeling decisions:
- **Unified `timeline_events`** (G-18): one append-only stream per lead/customer with event types (note, call logged, whatsapp_sent, email_sent, quotation_sent, status_change, stage_change, document, automation) — the per-module tabs are views over it.
- **`payments` ledger** (G-05): orders' `payment_status` is **derived** (`pending/partial/paid` from schedule vs ledger), not hand-maintained — eliminates the FRD's reconciliation-by-hand problem.
- **`order_items` snapshot** (★): line items copied from the quotation at order creation, so later quotation edits never mutate confirmed orders.
- **`suppression_list`** (G-10/G-09): single source of truth for WhatsApp opt-outs + email unsubscribes; enforced at send time for 1:1 and campaigns.

---

## 7. Module Specifications (baseline = FRD; deltas binding)

> The FRD's 14-section structure per module remains the QA baseline. This section records **scope, key rules, and deltas**. "No delta" means build per FRD.

### 7.1 Authentication & Access — no delta
Build per FRD §1 + session-timeout rule from §2.3 of this spec + audit-log scope from §5.4.

### 7.2 Dashboard
- KPI cards scoped by role/record-visibility; date-range filters (today/week/month/custom) apply to all widgets; empty states mandatory (FRD).
- **Delta:** polling refresh 60 s (§2.10); KPI computation via cached aggregate queries invalidated on relevant writes; export of dashboard snapshot (PNG/PDF) for Owner's weekly review.

### 7.3 Lead Management
- Per FRD §3: capture (manual/import/web), duplicate detection on phone/email/company, mandatory lost reason, timeline, transfer with reason.
- **Deltas:**
  - Duplicate detection = exact phone (normalized last-10-digit for IN) or email, **or** fuzzy company-name (normalized, ≥ 90% similarity) → warn, never silently block capture (web leads must not be lost to a duplicate false-positive; flagged for human decision instead).
  - Import wizard: template download, column mapping, per-row error report, dry-run preview, idempotent re-run (row hash) — repeated imports don't duplicate.
  - **Lead → Quoted status** is set automatically when the first quotation is sent (not manually) — keeps funnel math honest.
  - Won-lead customer creation is transactional; if a matching customer exists, **merge flow** (G-12) triggers instead.

### 7.4 Follow-up Management
- Per FRD §4: scheduling, outcome-before-complete, 1/3/7-day reminders, missed escalation.
- **Deltas:** cadence configurable per lead priority (default 1/3/7); reminder channels: in-app + browser push; WhatsApp reminders to *executives* are opt-in (personal-number policy). Exceptions list = active leads with no future follow-up — surfaced on dashboard and in daily digest.

### 7.5 Customer Management
- Per FRD §5 + segment mandatory + documents + history.
- **Deltas:**
  - **Merge workflow** (G-12): pick duplicate → choose surviving record → remap orders/quotations/documents/timeline → soft-archive the loser. Audited, reversible within 30 days.
  - **Unified timeline** view (G-18) on profile: calls, WhatsApp, email, notes, quotations, orders, payments, documents — chronological, filterable.
  - Pending-payments panel computes from the payments ledger (§7.8), guaranteeing reconciliation by construction.

### 7.6 Product Management
- Per FRD §6: categories, products, variants, SKU/MOQ/pricing, catalog PDF, share.
- **Deltas:**
  - Products add **`hsn_code` and `gst_rate`** (G-08) — required before quotation use.
  - Archive (not delete) preserved; archived products excluded from new quotations/catalog PDF, visible in history.
  - Catalog PDF filterable by category/segment with client branding (asset pack required at Phase 2 start).

### 7.7 Quotation Management
- Per FRD §7: builder, GST/discount, PDF, share, versioning, expiry.
- **Deltas:**
  - **Dual approval model** (§2.5): `internal_approval_status` (auto `not_required` below discount threshold; `pending` above; Sales Manager approves/rejects with note) + `customer_acceptance` (sent → viewed → accepted/rejected, acceptance evidence: channel + by + at; WhatsApp/email share deep-links tracked).
  - Tax: per-line `gst_rate` from product; **intra-state → CGST+SGST split, inter-state → IGST** from customer's state code; round-off line to ₹0.01, document total to nearest rupee with explicit round-off row (G-25).
  - Numbering per §5.6; validity date default from Settings; expiry warning at T-3 days and T-0.
  - Edit-after-send creates a new version and **resets** customer_acceptance to `sent` (customer must re-accept the changed document).
  - PDF: company logo/letterhead, GSTIN, HSN summary table, terms & conditions block (Settings-managed), bank details block.

### 7.8 Order Management
- Per FRD §8: created from approved quotation (or manager-authorized exception), stage-sequential workflow, dispatch-pending queue.
- **Deltas (significant):**
  - **Workflow stage templates** (§2.8, G-07, client decision 1 Sep 2026): order selects a template; **lean defaults** — `Stock item`: In Production → Ready for Dispatch → Dispatched; `Custom order`: Design (approval gate) → In Production → Ready for Dispatch → Dispatched. Stages enforced within template; Production Manager/Designer/Dispatch see only their stages. Finer stages (e.g., separate Printing/Embroidery) can be added per template in Masters without code.
  - **Design gate** (§2.6): `Design Approved` requires proof attachment + customer-approval evidence record; overridable only by manager with logged reason.
  - **Payments ledger** (§2.7, G-05): order carries payment schedule (advance % / balance %, due rules) and `payments` rows; `payment_status` derived; Accountant role owns ledger entries; Sales sees read-only.
  - **Dispatch record** (G-13): dispatched qty per line (partial dispatches allowed; order closes only when full qty dispatched or manager short-closes with reason), dispatch method (master), courier/AWB, POD document, customer-notified flag.
  - **PO fields** (G-14): customer PO number (text) + PO document attachment, optional but reported on.
  - Stage transitions emit customer-facing updates only when the executive chooses (manual, with 1-click template) — the BRD's "dispatch status update within 1 business day of any stage change" SLA is supported by reminders, not automatic sends (customers must not get automated messages outside WhatsApp policy windows).

### 7.9 WhatsApp CRM
- Per FRD §9: click-to-send, approved templates, webhook-inbound threading, full history.
- **Deltas:**
  - **24-hour service-window enforcement** in UI: after window expiry, composer locks to approved templates only; window countdown shown (Meta policy).
  - Phone normalization to E.164 before send; invalid numbers hard-blocked.
  - Inbound messages matched to lead/customer by phone; unmatched → **unassigned inbox** routed to Admin/Telecaller queue (FRD omits this case).
  - Message status lifecycle (queued/sent/delivered/read/failed) from provider webhooks, with signature verification (§9.2).

### 7.10 Email CRM
- Per FRD §10 + **D-06 decision** (§2.11): outbound always; inbound via provider inbound-parse/threading if supported at go-live, else manual logging. Bounces flagged on the record; suppression on hard bounce.

### 7.11 Marketing Automation
- Per FRD §11: rule builder (trigger, delay, channel, template), cooldown, conflict detection, execution log.
- **Deltas:** R1 rule families limited to: (1) new-lead welcome (channel-configurable), (2) quotation no-response follow-up sequence, (3) payment-due reminder, (4) reorder nudge (customer's configurable cycle days after last delivery). Suppression list checked at execution. All rules disabled by default until client reviews copy.

### 7.12 WhatsApp Marketing
- Per FRD §12: template campaigns to segments, scheduling, per-recipient tracking, throttling, opt-out exclusion.
- **Deltas:** pre-send estimator shows count vs **messaging-tier limit** and flags when the campaign will exceed provider capacity (tier upgrades take days — expectation management); per-recipient variable validation before launch; campaign templates must be Meta `MARKETING` category — costed per message, so estimator also shows estimated spend.

### 7.13 Email Marketing
- Per FRD §13: newsletters/campaigns, scheduling, open/click analytics, unsubscribe enforcement.
- **Deltas:** mandatory unsubscribe link injection + suppression sync; SPF/DKIM/DMARC verification wizard in Settings before first campaign; sending-domain reputation guarded by throttle defaults.

### 7.14 Lead Capture
- Per FRD §14: form/landing-page submissions → lead, spam filtering, auto-assignment.
- **Deltas:** scope R1 = **webhook endpoint + embeddable form script + simple hosted form** — explicitly **not** a landing-page builder (client decision D-07); HMAC signature + timestamp replay protection + per-endpoint rate limit + honeypot; source attribution to `lead_capture_sources`.

### 7.15 Customer Segmentation — no delta
One primary segment per customer, secondary tags allowed; segment set in Masters; delete blocked while referenced.

### 7.16 Document Management — no delta beyond §5.7
Polymorphic, versioned, type-tagged, permission-checked downloads, missing-mandatory-document alerts.

### 7.17 Notifications
- Per FRD §17: in-app + browser push + email; per-user preferences; critical alerts re-routable but not disableable.
- **Deltas:** **critical alert list defined**: SLA-breach escalation, missed follow-up escalation, payment overdue, WhatsApp integration failure. Daily/weekly digest emails with role-appropriate content.

### 7.18 Reports & Analytics
- Per FRD §18: lead/sales/performance/conversion reports, role-scoped, exports.
- **Deltas:** documented funnel definitions (Lead→Quotation = leads with ≥1 sent quotation in period; Quotation→Order uses customer-accepted quotations); all reports computed in IST business days; exports logged (report_exports_log); scheduled weekly summary email to Owner/Managers.

### 7.19 Team Management
- Per FRD §19: employees, reporting managers, targets, daily activity, performance.
- **Deltas:** `daily_activity` is a **computed view over real events** (follow-ups completed, quotations sent, orders closed, calls logged manually) — never self-reported numbers; deactivation blocked until assigned leads are transferred.

### 7.20 Masters
- Per FRD §20 + **added master types** (G-04): Lost Reasons, Payment Modes, Dispatch Methods, Document Types, Workflow Stage Templates (name + ordered stages + responsible role per stage), Bank Details block, Terms & Conditions block.
- Deactivate-not-delete for referenced values; seed data for all masters ships in Phase 0 (G-21).

### 7.21 Settings
- Per FRD §21: company profile/logo/GSTIN, GST config, email/WhatsApp credentials with live test, general locale, backup/restore.
- **Deltas:** integration credentials write-only in UI (never echoed back), encrypted at rest; backup screen reflects §10.4 strategy (managed PITR + nightly logical dumps); restore only to staging in R1 (production restores are a support-engineer procedure).

---

## 8. Complete RBAC Matrix

Resolves G-20/G-27. Roles: **SA** Super Admin, **AD** Admin, **SM** Sales Manager, **TC** Telecaller, **SE** Sales Executive, **PM** Production Manager, **DS** Designer, **DP** Dispatch, **AC** Accountant, **CS** Customer Support, **MK** Marketing, **VW** Viewer.

Scope key: — none | V view | E edit own | T view/edit within team | C create | D delete | X export | A approve | * field/stage-limited edit
Record-level scoping (own/team/company) is **configurable per role** in the live permission screen (Roles doc governance note adopted).

| Module | SA | AD | SM | TC | SE | PM | DS | DP | AC | CS | MK | VW |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Authentication & Access | Full | Full (no SA roles) | — | — | — | — | — | — | — | — | — | — |
| Dashboard | Full | Full | T | Own | Own | Production view | Own stages | Dispatch view | Payment view | V | V | V |
| Lead Management | Full | Full | T (C D X) | C E own | C E own | — | — | — | V | V | V (no edit) | V |
| Follow-up Management | Full | Full | T | E own | E own | — | — | — | — | — | — | — |
| Customer Management | Full | Full | T | V assigned | C E own | V | V | V (delivery fields) | V + payment docs | V + notes | V | V |
| Product Management | Full | Full | V | V | V | V | V | V | V | V | V | V |
| Quotation Management | Full | Full | T + A above threshold | — | C E own (A below threshold) | — | — | — | V | V | — | V |
| Order Management | Full | Full | T | — | C from approved quote (own) | Stage-edit * (In Production, Ready for Dispatch) | Stage-edit * (Design stage only) | Stage-edit * (Dispatch, Delivered) | Payment ledger * | V | — | V |
| WhatsApp CRM | Full | Full | T | Templates own leads | Own leads/customers | — | — | — | — | Templates | — | — |
| Email CRM | Full | Full | T | Templates own leads | Own | — | — | — | — | Templates | — | — |
| Marketing Automation | Full | Full | V | — | — | — | — | — | V (payment rules) | — | Full | V |
| WhatsApp Marketing | Full | Full | V reports | — | — | — | — | — | — | — | Full | V |
| Email Marketing | Full | Full | V reports | — | — | — | — | — | — | — | Full | V |
| Lead Capture | Full | Full | — | — | — | — | — | — | — | — | Full | V |
| Customer Segmentation | Full | Full | V | V | E own records | — | — | — | V | V | Full | V |
| Document Management | Full | Full | T | Own leads | Own records | Order docs | Design proofs | Dispatch docs | Financial docs | V + upload support | — | V |
| Notifications | Full | Full | Full | Own | Own | Own | Own | Own | Own | Own | Own | Own | Own |
| Reports & Analytics | Full | Full | T | Own | Own | Production view | — | Dispatch view | Payment/sales view | — | Campaign view | V |
| Team Management | Full | Full | T (own team) | Own metrics | Own metrics | — | — | — | — | — | — | — |
| Masters | Full | Full | — | — | — | — | — | — | — | — | Templates only | — |
| Settings | Full | E limited (no credentials/restore) | — | — | — | — | — | — | — | — | — | — |

**Role naming resolution (G-27):** BRD "Production" = Roles' Production Manager + Designer + Dispatch (three distinct logins). PRD "Business Owner" = Super Admin in practice (or Viewer if they want zero edit temptation). Accountant/Support/Marketing roles exist in Roles doc but were absent from the matrix — included above.

---

## 9. Integrations

### 9.1 Integration contract pattern
Every external service sits behind a provider interface (`WhatsAppProvider`, `EmailProvider`, `SmsProvider`) with: send, status-webhook parsing, health-check, and a credentials model — so a provider swap is config + adapter, not core logic (NFR §9 adopted).

### 9.2 WhatsApp Cloud API (Meta)
- **Onboarding starts Phase 0** (business verification, phone number, display name, template approval) — lead time is the schedule risk flagged in PRD §16.
- **Template lifecycle (G-10):** draft in CRM → submitted via API → status synced (PENDING/APPROVED/REJECTED + rejection reason) → archived. Rejected templates block dependent automations/campaigns with visible warnings.
- **Compliance enforced in code:** opt-in capture recorded (source + timestamp); 24-h service window for free-form; opt-out keywords (STOP etc.) auto-add to suppression list; marketing templates cost-aware (§7.12).
- **Quality rating & tier monitoring:** daily health job; alert Admin on quality drop or tier reduction (campaign capacity impact).
- **Webhooks:** HMAC signature verification, replay protection, idempotent processing, dead-letter queue for failed events.

### 9.3 Email
- Sending domain verified (SPF/DKIM/DMARC wizard — §7.13); bounce/complaint webhooks feed suppression list; open/click tracking via provider where supported (documented accuracy limits in Reports).

### 9.4 SMS (optional)
- OTP for password reset and urgent payment alerts only; DLT registration required for Indian SMS — started only if client opts in (cost/policy lead time).

### 9.5 Lead-capture webhook
- `POST /api/lead-capture/webhook/{source}` with HMAC header; validation, dedup, spam checks; responds 202; failures logged to `lead_capture_events` with reason for debugging.

### 9.6 Explicitly NOT integrated in R1
Payment gateway, telephony/click-to-call, Google Maps, calendar sync (`.ics` export only, from Follow-ups — cheapest useful slice of SRS 4.6), e-invoice, OCR.

---

## 10. NFR Implementation Targets (binding numbers where NFR was vague)

| Area | Target |
|---|---|
| Page load (p95, lists & dashboard) | ≤ 2 s server time, datasets to 50k records; list endpoints ≤ 500 ms |
| Pagination | 25 default / 50 max, server-side, with total count |
| PDF generation | ≤ 5 s typical quotation; catalog ≤ 30 s (queued with progress) |
| Bulk ops | All queued; progress UI; per-row result reports |
| Concurrency baseline | 20 simultaneous users without degradation (NFR §3), load-tested at 2× before go-live |
| Uptime | 99.5% R1 (99.9% aspirational requires redundant app tier — priced separately; recommend starting at 99.5% and measuring) |
| Backup | Nightly full + continuous PITR; **RPO ≤ 1 h, RTO ≤ 4 h**; cross-region copies; quarterly restore drill documented |
| Audit retention | 24 months hot, 7 years archived |
| Session timeout | Role-based per §2.3 |
| Accessibility | WCAG 2.1 AA on core flows (keyboard nav, contrast, labels — NFR §10) |
| Browsers | Evergreen Chrome/Edge/Firefox/Safari, desktop + mobile web (NFR §11) |
| Logging | Structured app logs, 90 days hot; error/queue/integration dashboards (NFR §14–15) |
| Rate limiting | API + auth endpoints throttled; campaign senders respect provider tiers with backoff |

---

## 11. Compliance

### 11.1 GST (quotations)
- GSTIN format validation (standard 15-char structure with checksum).
- Tax logic: place of supply = customer's registered state → intra-state CGST+SGST, inter-state IGST; per-line rate from product master; round-off per §7.7; reverse-charge flag on documents (default off).
- Quotation PDF must show: supplier GSTIN, customer GSTIN (if present), HSN summary, rate-wise tax breakup, terms. **Invoice generation stays out of scope** (payment documents only) per Scope doc.

### 11.2 WhatsApp/Meta policy
Opt-in records, template categories, 24-h window, quality/tier monitoring, opt-out enforcement (§9.2). Non-compliance risks number blocking — treated as a production incident.

### 11.3 DPDP Act 2023 (India)
- Consent notice at lead-capture forms (purpose + contact for grievance); consent timestamp stored with lead.
- Data minimization: marketing contacts limited to business-purpose fields.
- Retention: business records 7 years; marketing-consent records retained until withdrawn; deletion/anonymization on verified request (Admin workflow, audited).
- Suppression list honored across all channels (G-10/G-09).

---

## 12. Release Plan & Phase Gates

Aligned with the audit's phased plan; each phase has a **gate** — client-verified acceptance criteria — before the next starts.

| Phase | Content | Gate (accepted when…) |
|---|---|---|
| **0 Foundation** | Auth/RBAC, Masters (seeded), Settings, Team Mgmt, infra/CI, WhatsApp onboarding filed | Login + role-scoped menus verified by client; all masters seeded; WhatsApp business verification submitted |
| **1 Sales spine** | Leads, Follow-ups, Customers, Segmentation, basic Notifications, basic Dashboard | Zero un-actioned leads > 24 h on UAT data; follow-up reminders + escalation fire correctly; Won→Customer creation works |
| **2 Quote & catalog** | Products, Quotations, Documents, full PDF pipeline | Quotation (with GST/discount/versioning) created & shared in < 5 min; PDF matches client branding |
| **3 Orders & production** | Orders, workflow templates, payments ledger, extended Dashboard | Order created from approved quote; stage templates enforced; design gate + dispatch rules block invalid transitions |
| **4 Channels** | WhatsApp CRM, Email CRM (D-06 scope), Lead Capture | Inbound WhatsApp threads against correct lead; template sends within policy; web form → lead < 10 s |
| **5 Marketing** | Automation (4 rule families), WhatsApp/Email campaigns, full Notifications | Campaign delivered within tier limits with accurate tracking; opt-out honored; automations fire with correct delays |
| **6 Analytics & hardening** | Reports, full Dashboard, NFR hardening, load test, DR drill | Report figures reconcile with module data; load test passes 2× concurrency; restore drill documented |

Marketing (Phase 5) is the designated **de-scope valve**: it can slip one release without breaking the sales spine. Payment gateway, portals, e-invoice etc. remain future scope per Scope doc §4–5.

---

## 13. Data Migration (outline — detailed plan is a Phase 1 deliverable)

1. **Inventory & mapping workshop** with client (spreadsheets: leads, customers, products, open quotations).
2. **Cleansing rules:** phone normalization, GSTIN validation, category/segment mapping, owner mapping to new users.
3. **Dedup:** exact-phone/email + fuzzy-company; conflicts resolved in a client-reviewed exception sheet, not silently.
4. **Load order:** users → masters → products → customers → leads → open quotations/orders (status snapshot; no in-flight stage history).
5. **Verification:** record-count reconciliation + 20 top-account manual audit + client sign-off; rollback plan (migrated data tagged, wipe-and-reload supported until go-live + 2 weeks).
6. **Known constraint (PRD §15):** legacy data quality is the client's risk item; the CRM will not fabricate missing history.

---

## 14. Test & UAT Strategy (outline)

- **Test pyramid:** unit (rules: GST, numbering, SLA, suppression) → integration (state machines: quotation approvals, order stages, payments) → E2E happy paths per module → load test (2× concurrency) → security (authz matrix tests generated from §8 — every cell asserted).
- **RBAC regression:** automated suite asserting each role's §8 matrix — prevents permission drift.
- **UAT:** per-phase checklists (gate criteria above) executed on staging by client SPOC (PRD assumption: single UAT sign-off contact); defects triaged blocker/major/minor; gate passes with zero blockers, zero majors.
- **Fixtures:** seeded staging dataset (5 users, 50 leads, 10 customers, 8 products, 5 quotations, 3 orders across stages).

---

## 15. Open Decisions Required from Client

| # | Decision | Recommendation |
|---|---|---|
| D-01 | Locate/replace `unique.docx` feature inventory | Obtain before Phase 1 design freeze |
| D-02 | Approve phase plan & gates (§12) vs "one big R1" | Approve phases — reduces risk, gives early value |
| D-03 | Payment schedule defaults (advance %, balance rule) | 50% advance before production, balance before dispatch — confirm |
| D-04 | Discount approval threshold for Sales Manager | Propose > 10% requires approval — confirm |
| D-05 | Quotation validity default & reorder cycle defaults | 15 days validity; reorder = last delivery + customer cycle (default 180 d) |
| D-06 | Inbound email in R1 or deferred (§2.11) | Outbound + reply-capture if provider supports; defer full inbox |
| D-07 | Landing pages: webhook/embed/hosted-form only (no builder) in R1 | Yes — builder is future scope |
| D-08 | Sample-order path in R1? | Recommend: treat as normal order with "sample" flag + simplified template; dedicated flow deferred |
| D-09 | SMS gateway in or out of R1 | Recommend out unless OTP/paid-alert need confirmed |
| D-10 | Uptime target: accept 99.5% R1 (99.9% priced as redundant tier) | Accept 99.5% |
| D-11 | Branding asset pack + GST/T&C/bank details content for PDFs | Needed at Phase 2 start |
| D-12 | Marketing consent wording for web forms (DPDP) | Legal review at Phase 4 start |

---

## 16. Risk Register (top items; PRD §16 adopted plus additions)

| Risk | Impact | Mitigation |
|---|---|---|
| Sales adoption failure | High | Phase-1-first value (daily follow-up list), role-based sessions (§2.3), mobile-friendly production screens, management-driven usage KPIs |
| WhatsApp API approval/quality delays | High | Phase-0 onboarding start; BSP fallback decision by end of Phase 0 |
| Campaign compliance violation (opt-in/quality) | High | Code-enforced policy (§9.2), suppression list, estimator + tier monitoring |
| Legacy data quality | Medium | §13 exception-sheet process; client owns cleansing sign-off |
| Scope creep (esp. "quick" ERP asks) | Medium | Change-request process (Scope §6); phase gates; de-scope valve at Phase 5 |
| Single-provider email/WhatsApp dependency | Medium | Provider-interface abstraction; BSP/provider swap runbook |
| Shop-floor status update neglect | High | Minimal-friction stage buttons, role-scoped UI, dispatch-pending queue discipline in UAT |
| PDF/branding churn | Low | Template-driven PDFs from Settings; client signs template before Phase 2 exit |

---

## 17. Traceability & Change Control

- KPIs ← PRD §6; business rules ← BRD §6; module behavior ← FRD (baseline); quality targets ← NFR (as amended by §10); scope boundary ← Scope doc (as amended by §12); permissions ← Roles doc (as completed by §8).
- Any change to this spec follows the change-request process (Scope §6): documented request → impact on timeline/budget → client sign-off → spec version bump. The spec's version history is its own audit log.

---

*Prepared as a critical architectural review and consolidation of the client's seven draft documents. Next step: client review of §2 (challenges), §8 (permissions), §12 (phases), and §15 (open decisions) — then sign-off converts this document from Draft to the build baseline.*
