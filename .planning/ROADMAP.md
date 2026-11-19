# GSD Project Roadmap: Release 1.0 (Phases 0–6)

- **Project:** Unique Merchandise B2B CRM
- **Status:** Verified post-audit baseline
- **Phases:** 7 Distinct Execution Phases

---

## Phase 0: Platform Foundation, RBAC, Tenancy & Configuration
- **Goal:** Establish a robust multi-tenant foundation, atomic numbering engine, 12 active roles, and system configuration.
- **Deliverables:**
  - Consolidated primary migrations (merging schema gaps into core tables)
  - `sequence_counters` table with atomic row-locked number generation engine
  - Role-based session timeout and brute-force lockout enforcement
  - Masters configurator and Company settings engine
  - PHPUnit 12 compliant test baseline
- **Dependencies:** None
- **Mode:** Tracer-first

---

## Phase 1: Core Sales Pipeline & Telecaller Desk
- **Goal:** Implement the sales acquisition pipeline with automated SLA breach tracking and duplicate lead merging.
- **Deliverables:**
  - Lead intake and Kanban/List pipeline view
  - Fixed route model binding (`/leads/{lead}`)
  - 2-hour SLA tracking engine with automated `sla_breached_at` calculation
  - Telecaller desk interface with quick outcome logging
  - Customer directory with multi-contact accounts and lead conversion
- **Dependencies:** Phase 0
- **Mode:** Tracer-first

---

## Phase 2: Merchandise Catalog & Quotation Engine
- **Goal:** Enable rapid (< 5 min) customized quotation generation with itemized GST and brand-accurate PDFs.
- **Deliverables:**
  - Product catalog with variants (color, size, material) and MOQ
  - Multi-tier bulk pricing volume discount matrix
  - Branding/customization options (Screen Print, Embroidery, Laser, UV)
  - Quotation engine with live CGST+SGST vs IGST calculation
  - Dual approval split (`internal_approval_status` vs `customer_acceptance`)
  - Server-side DomPDF quotation generation and public token sharing link
- **Dependencies:** Phase 0, Phase 1
- **Mode:** Tracer-first

---

## Phase 3: Order Management & Lean Production Workflow
- **Goal:** Seamlessly bridge the sales-to-production gap with a mandatory customer artwork gate and payment ledger.
- **Deliverables:**
  - Quotation-to-order conversion with customer PO attachment
  - Configurable stage templates (`Stock Item` vs `Custom Order`)
  - Mandatory Customer Artwork Approval Gate with proof attachment
  - Lean production tracking (`In Production` &rarr; `Ready for Dispatch`)
  - Dispatch queue with challan generation and courier tracking
  - Payment schedule (Advance % / Balance %) and payment receipt ledger
- **Dependencies:** Phase 2
- **Mode:** Tracer-first

---

## Phase 4: Omnichannel Communication Channels
- **Goal:** Integrate 1:1 WhatsApp messaging and transactional email directly into lead/customer timelines.
- **Deliverables:**
  - Direct Meta WhatsApp Cloud API integration (send/receive 1:1 chat)
  - WhatsApp template management and delivery webhook status callbacks
  - Transactional email provider integration (SES/Postmark) with PDF attachments
  - Inbound lead capture webhooks (website landing pages, IndiaMART)
- **Dependencies:** Phase 1, Phase 2
- **Mode:** Tracer-first

---

## Phase 5: Marketing Automation & Bulk Campaigns
- **Goal:** Automate customer retention, payment nudges, and bulk promotional gifting campaigns.
- **Deliverables:**
  - Rule-based automation engine (Quotation no-response, advance payment reminders, reorder nudges)
  - Bulk WhatsApp marketing campaign builder with Meta rate-limit pacing
  - Bulk email marketing broadcasts with opt-out handling
- **Dependencies:** Phase 4
- **Mode:** Tracer-first

---

## Phase 6: Executive Analytics, Reports & Production Hardening
- **Goal:** Provide comprehensive management visibility, data retention, and production go-live readiness.
- **Deliverables:**
  - Executive KPI dashboard and sales velocity reports
  - Telecaller productivity scorecards and lead source ROI
  - 24-month audit log retention and archival worker
  - Production security hardening, queue worker tuning, and DR backup rehearsal
- **Dependencies:** Phase 0 through Phase 5
- **Mode:** Tracer-first

