
# Master Project Plan: Unique Merchandise B2B CRM

- **Owner:** Principal Architect / Tech Lead
- **Last Updated:** 17 November 2026
- **Current Phase:** Phase 0 (Discovery & Modernization Audit Completed)
- **Delivery Target:** Release 1.0 (Phases 0 through 6)


## 1. High-Level Delivery Strategy


The project follows an **Incremental Modernization Strategy**:

1. Stabilize and harden the existing Phase 0 & Phase 1 baseline (resolve route binding, atomic sequence generation, PHPUnit 12 compliance, and schema consolidation).
2. Complete Phase 2 (Quotation PDF generation, revisions, dual approvals).
3. Implement Phase 3 (Orders, Artwork Approval Gate, Dispatch, Payments Ledger) to complete the revenue-generating sales spine.
4. Integrate Phase 4 (Direct WhatsApp Cloud API & Transactional Email).
5. Build Phase 5 (Marketing Automation & Bulk Broadcasts).
6. Deliver Phase 6 (Executive Analytics, Audit Retention, and Production Go-Live Hardening).


---


## 2. Release Gates

      | Gate | Checkpoint | Exit Criteria | Status |
      |---|---|---|---|
      | **Gate 0** | **Discovery & Audit** | Codebase audited, tech debt and bugs registered, architecture agreed | **COMPLETE** |
      | **Gate 1** | **Foundation & Sales Pipeline** | Consolidated migrations, atomic sequence engine, SLA monitor, all Phase 0/1 tests passing | Scheduled |
      | **Gate 2** | **Quotation Engine** | Quotation PDF generation, dual approval split, live GST verification | Scheduled |
      | **Gate 3** | **Order & Production Spine** | Order lifecycle, artwork approval gate, dispatch challans, payments ledger | Scheduled |
      | **Gate 4** | **Communication Channels** | WhatsApp Cloud API 1:1 messaging, email dispatch, webhooks | Scheduled |
      | **Gate 5** | **Automation & Campaigns** | Automated nudges, bulk campaign scheduler | Scheduled |
      | **Gate 6** | **Go-Live Readiness** | End-to-end UAT sign-off, backup/restore rehearsal, load testing, production deploy | Scheduled |
