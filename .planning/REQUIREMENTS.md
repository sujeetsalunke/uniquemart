# Requirements Matrix: 21 Modules (Release 1.0)

- **Source Reference:** `docs/4_Functional_Requirements_FRD.docx`, `docs/8_Implementation_Ready_CRM_Specification.md`
- **Status:** Scoped & Binding

---

## Phase 0: Foundation & System Administration

### REQ-001: Authentication & Access Control
- **Description:** User login via email/password, bcrypt hashing, 15-minute brute-force lockout after 5 failed attempts, role-based session idle timeouts (30 min for Admin/Accountant; 8 hours sliding window for sales/production).
- **Acceptance:** Unauthenticated requests redirect to `/login`; lockout recorded in `login_attempts`.

### REQ-002: Master Data Configurator
- **Description:** CRUD management for pipeline dropdowns: Lead Sources, Lead Statuses (with `is_won` and `is_lost`), Lost Reasons, Payment Modes, Dispatch Methods, Document Types.
- **Acceptance:** Masters are tenant-scoped by `company_id` and prevent deletion if referenced.

### REQ-003: System Settings Engine
- **Description:** Key-value configuration for Company Profile, GSTIN, registered state code, logo, Indian financial year, business hours calendar, and numbering prefixes.
- **Acceptance:** Settings cached in Redis/file, accessible globally via helper.

### REQ-004: Team Management & RBAC Hierarchy
- **Description:** User creation, employee profile extension, reporting manager hierarchy, and 4-tier permission matrix (`none`, `own`, `team`, `company`).
- **Acceptance:** Telecallers restricted to own leads (or shared if toggle enabled); Sales Managers see team leads; Admins see company-wide records.

---

## Phase 1: Core Sales Pipeline

### REQ-005: Lead Management
- **Description:** Centralized lead capture, atomic lead code (`LD/{FY}/{SEQ}`), status progression, priority scoring, duplicate detection (phone/email), and lead merging.
- **Acceptance:** No duplicate codes generated under concurrent load; duplicate merge reassigns activities and quotations.

### REQ-006: SLA Tracking & Escalation Engine
- **Description:** Response SLA calculated as `< 2 business hours` from lead creation. Computes and sets `sla_breached_at` if untouched.
- **Acceptance:** Dashboard highlights breached leads; exception sweeps trigger alerts.

### REQ-007: Follow-up Management & Telecaller Desk
- **Description:** Scheduled interactions queue, telecaller desk interface, quick outcome logging (`called_connected`, `called_no_answer`, `quote_requested`, `postponed`), call history timeline.
- **Acceptance:** Follow-ups update lead's `last_contacted_at` and `next_followup_at`.

### REQ-008: Customer Management & Segmentation
- **Description:** Corporate accounts directory, multi-contact management, GST validation, industry sector segmentation tags, automatic creation upon Lead "Won".
- **Acceptance:** Won lead converts to customer preserving lead history and assigning atomic customer code.

### REQ-009: Basic In-App Notifications
- **Description:** Notification bell in top header alerting users of assigned leads, upcoming follow-ups, and SLA breach warnings.
- **Acceptance:** Database notifications rendered in real-time or poll-based (60s).

---

## Phase 2: Merchandise Catalog & Quotation Engine

### REQ-010: Product Catalog & Variants
- **Description:** Category hierarchy, base merchandise products with SKU, HSN code, GST rate, base cost, selling price, MOQ, color/size/material variants, and media attachments.
- **Acceptance:** Products and variants enforce unique SKUs per tenant company.

### REQ-011: Bulk Pricing & Customization Options
- **Description:** Quantity-tier volume discount matrix (e.g. 50-99 @ 0%, 100-499 @ 10%) and branding options (Screen Printing, Embroidery, Laser Engraving) with setup and unit costs.
- **Acceptance:** Pricing calculator automatically applies tiered discounts and setup fees.

### REQ-012: Quotation Builder & Revisions
- **Description:** Interactive quote builder, snapshotting quoted prices/HSN/GST. Automatic intra-state (CGST+SGST) vs inter-state (IGST) tax logic. Dual approval split (`internal_approval_status` vs `customer_acceptance`). Version cloning on revision.
- **Acceptance:** Brand-accurate downloadable PDF generated in < 5 seconds; public acceptance token link functional.

### REQ-013: Document Management
- **Description:** Polymorphic file attachment engine supporting GST certs, visiting cards, purchase orders, artwork mockups, and challans with 25 MB limit and presigned secure downloads.
- **Acceptance:** File MIME types verified; access restricted by parent entity permissions.

---

## Phase 3: Order Management & Production Workflow

### REQ-014: Order Conversion & Stage Templates
- **Description:** Convert approved quotation to order, attach customer PO number. Select stage template (`Stock Item` vs `Custom Order`).
- **Acceptance:** Orders inherit quotation item snapshots and lock pricing.

### REQ-015: Customer Artwork Approval Gate
- **Description:** Mandatory customer proof sign-off for custom branded orders. Designer uploads proof; client confirms via WhatsApp/Email.
- **Acceptance:** Hard gate prevents order from transitioning to "In Production" without recorded customer approval evidence.

### REQ-016: Production Stage Tracking
- **Description:** Lean status updates: `In Production` &rarr; `Ready for Dispatch`. Captures timestamp, operator name, and production notes.
- **Acceptance:** Production manager dashboard displays live active batches.

### REQ-017: Dispatch Logistics & Challan Printing
- **Description:** Dispatch queue, packing verification, delivery challan PDF generation, courier partner assignment, and tracking number logging.
- **Acceptance:** Dispatch event triggers automated customer notification with tracking details.

### REQ-018: Payment Schedule & Ledger
- **Description:** Order-level payment terms (e.g. 50% advance, 50% before dispatch) and payment receipt ledger (amount, date, mode, reference).
- **Acceptance:** Derived outstanding balance calculated accurately; blocks dispatch if pending payment balance exceeds company policy.

---

## Phase 4: Communication Channels

### REQ-019: Direct Meta WhatsApp Cloud API CRM
- **Description:** Direct integration with Meta Cloud API for 1:1 two-way chat on lead/customer timeline, approved template notifications, and webhook status callbacks.
- **Acceptance:** Messages sent through queue; inbound customer replies appended to timeline.

### REQ-020: Transactional Email CRM
- **Description:** Email sending via SES/Postmark with deliverability tracking (sent, delivered, opened, bounced) and quotation PDF attachment.
- **Acceptance:** Email history preserved in customer timeline.

### REQ-021: Lead Capture Webhooks
- **Description:** Public webhook endpoints for landing pages and IndiaMART lead sync with rate-limiting and duplicate detection.
- **Acceptance:** Inbound payloads parsed and injected into lead pipeline instantly.

---

## Phase 5: Marketing Automation & Bulk Campaigns

### REQ-022: Rule-Based Marketing Automation
- **Description:** Automated triggers for quotation no-response follow-up (Day 3/Day 7), advance payment reminders, and corporate gifting anniversary/reorder nudges.
- **Acceptance:** Rules evaluate daily via scheduled sweep worker without human intervention.

### REQ-023: WhatsApp & Email Bulk Campaigns
- **Description:** Filtered recipient lists, Meta-approved bulk WhatsApp broadcasts with throttle pacing, and email marketing newsletters.
- **Acceptance:** Rate limiter prevents API bans; opt-outs honored immediately.

---

## Phase 6: Executive Analytics, Reports & Hardening

### REQ-024: Executive Reports & Analytics Dashboard
- **Description:** Sales funnel conversion analytics, telecaller call productivity scorecards, lead source ROI, stage velocity reports, and exportable CSV/Excel reports.
- **Acceptance:** Aggregated queries optimized with composite indexes; load time < 2s.

### REQ-025: Audit Logging Retention & System Hardening
- **Description:** 24-month database retention policy for `audits` table, automated backup verification, disaster recovery drills, and security hardening.
- **Acceptance:** Production readiness checklist passes 100%.

