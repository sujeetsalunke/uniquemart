
# System Architecture: B2B Merchandise CRM

## Current audit note — 2026-12-05

The current application is a Laravel 13 / PHP 8.3 server-rendered Inertia and Vue application. Read-only UI inspection found CRM, catalog, quotation, order/fulfillment, administration, campaign, report and audit-log screens. See [`docs/audits/ERP_AUDIT.md`](audits/ERP_AUDIT.md) for evidence and ratings. This audit does not approve the proposed architecture changes below.

- **Status:** Architecture Audit & Modernization Proposal
- **Last Reviewed:** 17 November 2026
- **Primary Spec:** `docs/8_Implementation_Ready_CRM_Specification.md`
- **Related Decisions:** `docs/DECISIONS.md`



## 1. System Boundaries & Context

The CRM serves as the core operational nervous system for an Indian customized merchandise & corporate gifting enterprise. It coordinates customer acquisition, custom quote pricing, design approval, lean production scheduling, dispatch logistics, and payment receipts.

```mermaid
flowchart TD
    subgraph External_Actors ["External Actors"]
        Customer["Corporate Customer<br/>(WhatsApp / Email / Quote Link)"]
        LeadSources["Lead Sources<br/>(IndiaMART / Webhook / Ads)"]
    end

    subgraph Internal_Actors ["Internal Enterprise Users (12 Roles)"]
        Telecaller["Telecaller / Sales Rep"]
        SalesMgr["Sales Manager"]
        Designer["Graphic Designer"]
        ProdMgr["Production Manager"]
        Dispatch["Dispatch Team"]
        Accountant["Accountant"]
        Admin["Super Admin / Owner"]
    end

    subgraph Application_Boundary ["Unique Merchandise B2B CRM (Laravel 11 + Inertia + Vue 3)"]
        AuthLayer["Auth & Session Controller<br/>(Sanctum / Role RBAC)"]
        TenancyLayer["Tenant Isolation Engine<br/>(TenancyScope company_id)"]

        subgraph Core_Engines ["Core Business Engines"]
            LeadEngine["Leads & SLA Tracking Engine"]
            QuoteEngine["Quotation & Bulk Pricing Engine"]
            OrderEngine["Order & Stage Workflow Engine"]
            CommEngine["Messaging & Queue Engine"]
            LedgerEngine["Payment Schedule & Ledger"]
        end
    end

    subgraph Data_Storage ["Data & File Storage"]
        MySQL[("MySQL 8.0 Primary DB")]
        Redis[("Redis Cache & Queues")]
        LocalS3[("Object Storage / Local Disk<br/>(Artwork & Documents)")]
    end

    subgraph ThirdParty_Integrations ["External Gateways"]
        WhatsAppAPI["Meta WhatsApp Cloud API"]
        EmailGateway["Transactional Email (SES / Postmark)"]
    end

    LeadSources -->|Webhook / API| LeadEngine
    Customer <-->|1:1 Messaging & Links| WhatsAppAPI
    WhatsAppAPI <--> CommEngine
    EmailGateway <--> CommEngine

    Internal_Actors --> AuthLayer
    AuthLayer --> TenancyLayer
    TenancyLayer --> Core_Engines
    Core_Engines --> MySQL
    Core_Engines --> Redis
    Core_Engines --> LocalS3
```

---

## 2. Current Architecture (As-Is State)

The current implementation consists of a single monolithic Laravel 11 application with Inertia.js serving Vue 3 Single Page Application screens.

```mermaid
flowchart LR
    Browser["Vue 3 SPA<br/>(Inertia.js + Tailwind v4)"]
    WebRoutes["Laravel Router<br/>(routes/web.php)"]
    Middlewares["Security Headers &<br/>Input Sanitization"]
    Controllers["HTTP Controllers<br/>(14 Controllers)"]
    Services["Domain Services<br/>(Lead, Quote, Product, Customer)"]
    Eloquent["Eloquent Models (25)<br/>+ TenancyScope Global Scope"]
    DB[("MySQL 8.0 / SQLite")]

    Browser <-->|JSON / Inertia Visits| WebRoutes
    WebRoutes --> Middlewares
    Middlewares --> Controllers
    Controllers --> Services
    Services --> Eloquent
    Eloquent <--> DB
```

### Verified As-Is Components:

- **Routes:** 39 endpoints configured in `routes/web.php`.
- **Controllers:** 14 Controllers in `app/Http/Controllers/`.
- **Services:** `LeadService`, `QuotationService`, `CustomerService`, `ProductService`, `PermissionService`.
- **Models:** 25 Models in `app/Models/` with `TenancyScope` trait.

---

## 3. Proposed Modernized Architecture (To-Be State)

  The proposed architecture resolves all current technical debt and adds the missing business modules (Orders, Production, Channels, Automation, and Reports) in an incremental, non-breaking manner.


```mermaid
flowchart TD
    subgraph UI_Layer ["Modernized UI (Inertia v3 + Vue 3.5)"]
        DashboardUI["Executive & Telecaller Dashboard"]
        PipelineUI["Kanban & List Pipeline (Leads & Orders)"]
        QuoteBuilderUI["Dynamic Quote Builder with Live GST"]
        DispatchUI["Dispatch Queue & Delivery Tracking"]
    end

    subgraph App_Core ["Application Core (Laravel 11)"]
        SeqEngine["Atomic Sequence Generator<br/>(Row-Locked Numbering Engine)"]
        SLAWorker["SLA Monitoring Job<br/>(Scheduled Business-Hours Sweeps)"]
        ApprovalSplit["Dual Approval Gate<br/>(Discount Approval vs Customer Acceptance)"]
        OrderLifecycle["Order State Machine<br/>(Stage Templates + Customer Proof Gate)"]
        PaymentSchedule["Payment Schedule & Ledger Calculator"]
    end

    subgraph Communication_Layer ["Communication & Async Processing"]
        QueueWorkers["Laravel Horizon / Dedicated Queues"]
        WhatsAppHandler["Direct Meta Cloud API Adapter"]
        EmailHandler["Transactional Email Adapter"]
    end

    subgraph Persistence ["Persistence & Archival"]
        PrimaryDB[("MySQL 8.0 (InnoDB, Normalized, Indexed)")]
        AuditStore[("Audit Logs (Partitioned / Retained)")]
        FileStore[("Encrypted Media & Document Store")]
    end

    UI_Layer --> App_Core
    App_Core --> SeqEngine
    App_Core --> SLAWorker
    App_Core --> ApprovalSplit
    App_Core --> OrderLifecycle
    App_Core --> PaymentSchedule
    App_Core --> QueueWorkers
    QueueWorkers --> WhatsAppHandler
    QueueWorkers --> EmailHandler
    App_Core --> PrimaryDB
    App_Core --> AuditStore
    App_Core --> FileStore
```

---

## 4. Key Data Flows

### 4.1 Lead Intake to Order Conversion Flow

```
1. Lead Created (Manual, IndiaMART, or Webhook)
   ├── Atomic Code Assigned: LD/{FY}/{SEQ}
   ├── SLA Target Set: created_at + 2 Business Hours
   └── Activity Logged: lead_created
2. Telecaller Follow-up Scheduled & Logged
   ├── Outcome updated: quote_requested
   └── If Won: Auto-converts to Customer record
3. Quotation Generated
   ├── Line items with Variant, MOQ, Bulk Tier, Customization setup/unit costs
   ├── State-code comparison: Intra-state (CGST+SGST) vs Inter-state (IGST)
   ├── Discount approval requested if discount > threshold
   └── Customer acceptance recorded with evidence (Token / Screenshot)
4. Order Converted
   ├── Stage template selected (Stock Item vs Custom Order)
   ├── Custom order: Design proof uploaded & Customer Approval Gated
   ├── Lean Production: In Production → Ready for Dispatch
   ├── Dispatch challan generated with courier tracking
   └── Payments ledger recorded (Advance % + Balance %)
```

---

## 5. Technology Inventory & Proposed Modernization

| Component           | Current Implementation  | Target / Modernized Implementation                                   | Rationale                                                           |
| ------------------- | ----------------------- | -------------------------------------------------------------------- | ------------------------------------------------------------------- |
| **Backend**         | Laravel 11 on PHP 8.3   | Laravel 11 on PHP 8.3                                                | Retain; excellent velocity and ecosystem stability                  |
| **Frontend**        | Inertia.js v3 + Vue 3.5 | Inertia.js v3 + Vue 3.5                                              | Retain; fast SPA UX without REST boilerplate                        |
| **Styling**         | Tailwind CSS v4         | Tailwind CSS v4                                                      | Retain; fast compilation, modern CSS theme                          |
| **Numbering**       | `count() + 1` query     | Atomic Sequence Engine (`sequence_counters` table with `FOR UPDATE`) | Eliminates concurrency race conditions and unique collision crashes |
| **SLA Tracking**    | Computed on the fly     | Hybrid: Stored `sla_breached_at` + 5-min scheduled sweep worker      | Required for historical rep-performance metrics                     |
| **PDF Generation**  | DomPDF                  | DomPDF (R1) / Gotenberg Docker fallback                              | Reliable server-side PDF generation for quotes and challans         |
| **Background Jobs** | `sync` queue            | Redis + Horizon worker                                               | Essential for rate-limited WhatsApp and email dispatch              |
| **RBAC**            | Custom Role/Permission  | Hardened Custom 4-Scope RBAC (`none`, `own`, `team`, `company`)      | Matches business hierarchy; purge unused Spatie packages            |
