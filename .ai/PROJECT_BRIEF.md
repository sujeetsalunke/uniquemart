# Project Brief: B2B Customized Products & Corporate Gifting CRM

- **Document Version:** 1.0
- **Status:** Verified from Project Documentation & Repository Audit
- **Primary Source of Truth:** `docs/8_Implementation_Ready_CRM_Specification.md`, `docs/1_Project_Vision_PRD.docx` through `docs/7_User_Roles_and_Permissions.docx`
- **Confidence:** `VERIFIED`

---

## 1. Executive Summary & Vision

The system is a purpose-built, web-based B2B CRM engineered specifically for an Indian customized-merchandise and corporate gifting manufacturing enterprise. 

Unlike generic B2B CRMs, this platform bridges the operational disconnect between sales pipeline tracking, customized product variant pricing with multi-tier bulk discounts and GST calculations, customer artwork/design-proof approval gating, and production-stage tracking through dispatch and payment ledger reconciliations.

The spine of the business workflow is:
```
Lead → Follow-up → Quotation → Order → [In Production → Ready for Dispatch] → Dispatched → Delivered → Payment → Reorder
```

---

## 2. Core Business Problems Solved (from BRD §2)

1. **Lead Leakage:** Leads previously received via WhatsApp, phone calls, IndiaMART, and website forms were tracked haphazardly in spreadsheets and personal notebooks.
2. **Follow-up Inconsistency:** Follow-up cadence depended entirely on telecaller memory, causing high drop-offs.
3. **Slow Quotation Turnaround:** Manual quotation assembly in Excel/Word took 30–60 minutes per quote. The platform targets quotation generation in **under 5 minutes**.
4. **Sales-to-Production Communication Gap:** Lack of visibility on artwork approval, production status, and dispatch readiness resulted in missed delivery deadlines and client disputes.
5. **No Lead Source ROI:** Inability to measure which marketing channels and campaigns produce profitable corporate gifting orders.

---

## 3. Binding Business Success KPIs (from PRD §6)

| KPI | Target | Evidence / Verification Method |
|---|---|---|
| **First Response to New Lead** | < 2 business hours | Automated SLA breach calculation (`sla_breached_at`) |
| **Lead → Quotation Conversion** | ≥ 40% | Conversion analytics pipeline |
| **Quotation → Order Conversion** | ≥ 25% | Quotation customer acceptance tracking |
| **Follow-up On-time Completion** | ≥ 90% | Follow-up outcome logging against `scheduled_at` |
| **Quotation Generation Time** | < 5 minutes | Product catalog + bulk pricing + GST snapshot engine |
| **Zero Un-actioned Leads > 24h** | 0 exceptions | Automated exception monitor & dashboard alerts |

---

## 4. Scope Boundaries (Release 1.0)

### 4.1 In Scope (21 Modules)
1. Authentication & Security (Login lockout, session controls, profile security)
2. Dashboard (Role-specific live KPIs, SLA breaches, pipeline status)
3. Lead Management (Kanban/List, SLA tracking, duplicate detection, conversion)
4. Follow-up Management (Telecaller desk, scheduling, outcomes, call history)
5. Customer Management (Company accounts, multiple contacts, merge capability)
6. Product Management (Catalog, variants: color/size/material, bulk tiers, MOQ)
7. Quotation Management (Itemized GST, customizations, revisions, PDF generation)
8. Order Management (PO reference, artwork approval gate, stage templates)
9. WhatsApp CRM (Direct Meta WhatsApp Cloud API 1:1 chat)
10. Email CRM (Transactional email integration via SES/Postmark)
11. Marketing Automation (Payment reminders, quotation nudges, reorder rules)
12. WhatsApp Marketing (Bulk campaigns with Meta-approved templates)
13. Email Marketing (Bulk marketing broadcasts, deliverability tracking)
14. Lead Capture (Public webhooks, landing page forms)
15. Customer Segmentation (Tags, industry sectors, purchase tiers)
16. Document Management (Polymorphic attachments: GST certs, visiting cards, proofs)
17. Notifications Engine (Database & email alerts, SLA escalation warnings)
18. Reports & Analytics (Lead conversion, rep performance, sales velocity)
19. Team Management (Users, employees, reporting hierarchy)
20. Master Data Configurator (Lead sources, statuses, lost reasons, payment modes)
21. System Settings (Company profile, GST/tax rules, working hours, numbering sequences)

### 4.2 Explicitly Out of Scope (Release 1.0)
- Full Accounting / General Ledger (GL) & Balance Sheet
- Payroll and HRMS
- Warehouse Inventory Management & Shop-floor MRP machine scheduling
- E-Way Bill & E-Invoice automated portal generation
- Payment Gateway checkout integration (R1 uses payment schedules and manual bank payment reference ledger)
- Customer / Vendor self-service portal
- Native iOS / Android apps (R1 is responsive web app)
- AI lead scoring / voice agents

---

## 5. Target User Roles (12 Active Roles)

1. **Super Admin / Business Owner:** Full system visibility, settings, masters, user management.
2. **Sales Manager:** Team-wide pipeline management, discount threshold approvals.
3. **Sales Executive / Telecaller:** Lead intake, follow-ups, quotation creation, conversion.
4. **Accountant:** Payment ledger recording, GST reporting, advance/balance verification.
5. **Production Manager:** Order tracking, stage updates, production scheduling.
6. **Designer:** Artwork/proof creation, uploading customer design proof evidence.
7. **Dispatch Executive:** Packaging verification, dispatch challan generation, courier tracking.
8. **Marketing Executive:** Campaign template authoring, broadcast dispatch, lead source monitoring.
9. **Viewer / Auditor:** Read-only access to records and reports.

