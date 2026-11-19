# Project: Unique Merchandise B2B CRM

- **Target:** Release 1.0 Enterprise Production Deployment
- **Client:** B2B Customized Products & Corporate Gifting Enterprise
- **Stack:** Laravel 11.x (PHP 8.3), Inertia.js v3, Vue 3.5, Tailwind CSS v4, MySQL 8.0, Redis

---

## 1. Project Overview & Spine

The system provides a high-velocity, customized B2B merchandise CRM designed to eliminate manual spreadsheet tracking, automate quotation generation with dynamic bulk volume tiers and GST, enforce customer artwork sign-off, and track order production through dispatch and payment ledgering.

The spine of the business workflow:
```
Lead → Follow-up → Quotation → Order → [In Production → Ready for Dispatch] → Dispatched → Delivered → Payment → Reorder
```

---

## 2. Core Business Problems Solved

1. **Lead Leakage:** Centralized lead capture preventing leads from being lost in personal phones and spreadsheets.
2. **Follow-up SLA:** Automated 2-hour SLA tracking and reminders to ensure zero un-actioned leads > 24h.
3. **Quotation Turnaround:** Reduced from 30–60 minutes down to **under 5 minutes** via automated bulk pricing and GST snapshot calculations.
4. **Artwork Dispute Elimination:** Mandatory customer artwork approval gate preventing expensive misprints.
5. **Payment Visibility:** Order payment schedules (Advance % / Balance %) and payment receipt ledger providing receivable clarity without heavy GL accounting.

---

## 3. Scope Boundaries (Release 1.0)

### 3.1 In Scope (21 Modules)
- Phase 0: Authentication, Master Data Configurator, Settings Engine, Team Management
- Phase 1: Lead Management, Follow-up Management, Customer Management, Customer Segmentation, Basic Notifications
- Phase 2: Product Catalog & Variants, Customization Options, Quotation Engine, Document Management
- Phase 3: Order Management, Lean Production Tracking, Dispatch & Logistics, Payments Ledger
- Phase 4: WhatsApp Cloud API CRM, Email CRM, Lead Capture Webhooks
- Phase 5: Marketing Automation Rules, WhatsApp Marketing, Email Marketing
- Phase 6: Executive Analytics, Reports, Audit Logging Retention & System Hardening

### 3.2 Out of Scope
- Full Accounting / Balance Sheet / General Ledger
- Warehouse Inventory Management & Shop-floor MRP machine scheduling
- E-Way Bill & E-Invoice automated portal generation
- Payment Gateway checkout integration
- Customer / Vendor self-service portal
- Native iOS / Android apps

---

## 4. Key Architectural Decisions (Locked)

- **ADR-001:** Single monolithic Laravel 11 + Inertia.js + Vue 3 architecture.
- **ADR-002:** Direct Meta WhatsApp Cloud API integration behind clean interface.
- **ADR-003:** Logical multi-tenancy (`company_id`) on all business records from Day 1.
- **ADR-004:** Dual quotation approval split (`internal_approval_status` vs `customer_acceptance`).
- **ADR-005:** Lean production stage templates with mandatory Customer Artwork Approval Gate.
- **ADR-006:** Atomic sequence numbering via `sequence_counters` table with row locking.

