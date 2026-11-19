
# Project Roadmap: Phases 0 to 6


- **Version:** 1.0 (Post-Audit Modernization Roadmap)
- **Status:** Proposed for Approval


## Roadmap Overview

```
Phase 0: Foundation, RBAC, Tenancy & Configuration
    │
    ▼
Phase 1: Core Sales Pipeline (Leads, SLA Tracking, Follow-ups, Customers)
    │
    ▼
Phase 2: Product Catalog & Quotations Engine (GST, Customizations, PDFs)
    │
    ▼
Phase 3: Order Management & Production Workflow (Artwork Gate, Dispatch, Payments)
    │
    ▼
Phase 4: Communication Channels (Meta WhatsApp Cloud API, Email, Webhooks)
    │
    ▼
Phase 5: Marketing Automation & Bulk Campaigns (Payment Nudges, Campaigns)
    │
    ▼
Phase 6: Executive Analytics, Reports & Production Hardening
```

---

## Detailed Phase Breakdown

### Phase 0: Platform Foundation & Administration

- **Scope:** Tenancy enforcement, 12 active roles, RBAC matrix, atomic sequence generator, login brute-force lockout, system settings, master data configurator.
- **Deliverable:** Secure multi-tenant foundation shell with authenticated user management and configurable masters.
- **Exit Criteria:** `Phase0Test` fully green on PHPUnit 12, sequence engine test passing under concurrent loops.

### Phase 1: Core Sales Pipeline

- **Scope:** Inbound lead capture, duplicate detection & merge, 2-hour SLA tracking with breach calculation, telecaller desk with follow-up outcomes, auto-conversion to Customer upon 'Won'.
- **Deliverable:** Working pipeline replacing spreadsheets with zero un-actioned leads > 24h.
- **Exit Criteria:** Route model binding fixed, lead conversion and follow-up outcome tests passing.

### Phase 2: Product Catalog & Quotations Engine

- **Scope:** Merchandise categories, products with variants (color/size/material), bulk volume discount tiers, branding/customization options, itemized quotations with live GST (CGST+SGST vs IGST), dual approval split, DomPDF generation.
- **Deliverable:** Quotations generated in < 5 minutes with downloadable brand-accurate PDFs.
- **Exit Criteria:** `Phase2Test` passing, PDF generation verified.

### Phase 3: Order Management & Lean Production Workflow

- **Scope:** Quotation-to-order conversion, PO reference, stage templates (Stock Item vs Custom Order), mandatory Customer Artwork Approval Gate, lean production tracking (In Production &rarr; Ready for Dispatch), dispatch challans with courier tracking, payments schedule & receipt ledger (Advance / Balance).
- **Deliverable:** Full order lifecycle tracking with zero unapproved artwork reprints and complete receivable visibility.
- **Exit Criteria:** Order state machine tests passing, customer proof gate verified.

### Phase 4: Communication Channels

- **Scope:** Direct Meta WhatsApp Cloud API integration (1:1 chat, template sending), transactional email gateway (SES/Postmark), inbound lead capture webhooks (IndiaMART, website landing pages).
- **Deliverable:** Omnichannel messaging directly inside customer and lead timelines.
- **Exit Criteria:** Webhook idempotency and message queue retries tested.

### Phase 5: Marketing Automation & Bulk Campaigns

- **Scope:** Rule-based event automation (payment due reminders, quotation follow-up nudges, reorder triggers), bulk WhatsApp marketing campaigns with Meta template checks, bulk email marketing with rate pacing.
- **Deliverable:** Automated retention and repeat-order pipeline.
- **Exit Criteria:** Campaign throttle limits and queue processing verified under load.

### Phase 6: Executive Analytics, Reports & Hardening

- **Scope:** Management KPI dashboard, conversion funnels, sales rep velocity scorecards, lead source ROI, immutable audit log retention policy, performance profiling, backup/restore verification.
- **Deliverable:** Comprehensive business intelligence and audited production go-live readiness.
- **Exit Criteria:** Full end-to-end UAT checklist signed off, RPO/RTO verified.
