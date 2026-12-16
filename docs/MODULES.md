
# Module Specifications & Delivery Breakdown (21 Modules)

## Current audit note — 2026-12-05

This module catalog predates several implemented modules and should be reconciled before it is used for current status. Admin and Telecaller navigation included CRM, catalog, quotations, orders/fulfillment, administration, campaigns/drips, reports and audit logs. Verified status and module ratings are in [`docs/audits/ERP_AUDIT.md`](audits/ERP_AUDIT.md); absent configuration is marked separately from missing functionality.

- **Source Reference:** `docs/4_Functional_Requirements_FRD.docx`, `docs/8_Implementation_Ready_CRM_Specification.md`
- **Delivery Framework:** Release 1.0 (Phases 0–6)

---

## 1. Complete Module Catalog

| #      | Module Name                 | Phase   | Key Actors             | Core Responsibility                                    | Current State     |
| ------ | --------------------------- | ------- | ---------------------- | ------------------------------------------------------ | ----------------- |
| **01** | **Authentication & Access** | Phase 0 | All Users              | Login, password policy, lockout, RBAC scopes           | Verified Partial  |
| **02** | **Masters Configurator**    | Phase 0 | Super Admin            | Lookup values (sources, statuses, lost reasons, units) | Verified Partial  |
| **03** | **Settings Engine**         | Phase 0 | Super Admin            | Company profile, GSTIN, business hours, sequences      | Verified Partial  |
| **04** | **Team Management**         | Phase 0 | Super Admin, Sales Mgr | User directory, employee hierarchy, role assignment    | Verified Partial  |
| **05** | **Lead Management**         | Phase 1 | Telecaller, Sales Mgr  | Intake, SLA breaches, status pipeline, duplicate merge | Verified Partial  |
| **06** | **Follow-up Management**    | Phase 1 | Telecaller, Sales Mgr  | Telecaller desk, call outcomes, scheduled alerts       | Verified Partial  |
| **07** | **Customer Management**     | Phase 1 | Telecaller, Sales Rep  | B2B accounts, multi-contact management, merge          | Verified Partial  |
| **08** | **Customer Segmentation**   | Phase 1 | Sales Mgr, Marketing   | Grouping customers by sector, volume tier              | Verified Partial  |
| **09** | **Basic Notifications**     | Phase 1 | All Users              | In-app notification bell, SLA escalation warnings      | Stubbed           |
| **10** | **Product Management**      | Phase 2 | Super Admin, Sales Rep | Product catalog, variants, bulk tiers, customizations  | Verified Working  |
| **11** | **Quotation Management**    | Phase 2 | Sales Rep, Sales Mgr   | Itemized quote builder, live GST, revisions, PDF       | Verified Partial  |
| **12** | **Document Management**     | Phase 2 | All Users              | Polymorphic file uploads (Visiting card, GST, artwork) | Partially Stubbed |
| **13** | **Order Management**        | Phase 3 | Sales Rep, Prod Mgr    | PO conversion, order pipeline, stage templates         | Not Implemented   |
| **14** | **Production Tracking**     | Phase 3 | Production Manager     | Design approval gate, lean production stages           | Not Implemented   |
| **15** | **Dispatch & Logistics**    | Phase 3 | Dispatch Team          | Packing check, challan printing, courier tracking      | Not Implemented   |
| **16** | **Payment Ledger**          | Phase 3 | Accountant             | Advance/Balance schedule, payment receipt entries      | Not Implemented   |
| **17** | **WhatsApp CRM**            | Phase 4 | Telecaller, Sales Rep  | Meta Cloud API direct 1:1 chat, template sending       | Not Implemented   |
| **18** | **Email CRM**               | Phase 4 | Telecaller, Sales Rep  | Outbound email, threaded replies, tracking             | Not Implemented   |
| **19** | **Lead Capture Webhooks**   | Phase 4 | Marketing, System      | Webhook receiver for website forms, IndiaMART          | Not Implemented   |
| **20** | **Marketing Automation**    | Phase 5 | Marketing Executive    | Rule-based payment nudges, reorder triggers            | Not Implemented   |
| **21** | **Reports & Analytics**     | Phase 6 | Business Owner, Mgr    | Conversion ratios, sales velocity, rep scorecards      | Not Implemented   |

---

## 2. Phase-to-Module Dependency Map

```
Phase 0: Foundation (Auth, Masters, Settings, Team)
  │
  ▼
Phase 1: Core Sales Pipeline (Leads, Follow-ups, Customers, Segmentation)
  │
  ├───────────────────────────────────┐
  ▼                                   ▼
Phase 2: Product & Quotations       Phase 4: Communication Channels
(Catalog, Variants, Quotes, Docs)   (WhatsApp Cloud API, Email, Webhooks)
  │                                   │
  ▼                                   ▼
Phase 3: Orders & Production        Phase 5: Marketing & Automation
(Orders, Design Gate, Dispatch,     (Rule Engines, Payment Nudges,
 Payments Ledger)                    Bulk Broadcast Campaigns)
  │                                   │
  └─────────────────┬─────────────────┘
                    ▼
Phase 6: Executive Analytics, Reports & Hardening
```
