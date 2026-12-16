
# End-to-End User Flows

## Sending a quotation

From the quotation list or detail, a user with the corresponding permissions can open Send Email or Send WhatsApp. Internal approval and validity are checked on the server. Email opens a modal with the quotation PDF selected.

WhatsApp asks the user to confirm customer consent and sends the PDF through the configured Meta document template. In Company Settings, set the approved template name and language. The template must have a document header and one positional body parameter containing the quotation number. The CRM's configured public HTTPS URL must make the quotation PDF accessible to Meta. Set the Meta App Secret and webhook verify token for delivery callbacks. API acceptance is not proof of delivery.

## Current audit note — 2026-12-05

Chrome confirmed that the Admin and Telecaller dashboards and representative read-only pages load. Form submission and full lead-to-delivery persistence were not run against the populated MySQL DB. A missing delivery-address dispatch guard and unresolved WhatsApp template token were found; details and evidence are in [`docs/audits/BUGS.md`](audits/BUGS.md). Full write workflows remain unverified pending a disposable test database.

- **Context:** Core Operational Journeys in Unique Merchandise B2B CRM
- **Primary Source:** `docs/8_Implementation_Ready_CRM_Specification.md §1`


---


## 1. Flow 1: Lead Capture & Conversion

```mermaid
sequenceDiagram
    autonumber
    actor LeadSource as Inbound (IndiaMART / WhatsApp / Web)
    actor Telecaller as Telecaller
    participant App as CRM Engine
    participant DB as Database
    actor Customer as B2B Client

    LeadSource->>App: Inbound Lead Data Submitted
    App->>DB: Check Duplicate (Phone/Email)
    alt Duplicate Found
        App->>Telecaller: Alert Duplicate & Trigger Merge Screen
    else New Lead
        App->>DB: Assign Atomic Code LD/26-27/0001
        App->>DB: Set SLA target (NOW + 2 Business Hours)
        App->>Telecaller: Telecaller Desk Notification
    end

    Telecaller->>Customer: Call / Message Customer
    Telecaller->>App: Log Follow-up Outcome (Called Connected)
    alt Lead Won
        Telecaller->>App: Mark Status "Won"
        App->>DB: Auto-convert to Customer Record (CUST/26-27/0001)
    else Quotation Requested
        Telecaller->>App: Initiate Quotation
    end
```

---

## 2. Flow 2: Quotation Generation & Approval Gate

```mermaid
sequenceDiagram
    autonumber
    actor SalesRep as Sales Executive
    participant App as CRM Quotation Builder
    actor SalesMgr as Sales Manager
    actor Client as Corporate Customer

    SalesRep->>App: Select Customer/Lead & Products
    SalesRep->>App: Select Variant (Color/Size) + Branding (Screen Print/Embroidery)
    App->>App: Compute MOQ & Volume Discount Tier
    App->>App: Compute GST (CGST+SGST if Maharashtra; IGST if outside)

    alt Discount > Threshold (e.g. > 15%)
        App->>SalesMgr: Request Discount Approval
        SalesMgr->>App: Approve / Reject Discount
    end

    App->>App: Generate PDF Quotation
    App->>Client: Send Quotation PDF via WhatsApp / Email with Acceptance Link
    Client->>App: Client Accepts Quotation (records token, IP, timestamp)
    App->>SalesRep: Alert: Quotation Accepted! Ready for Order Conversion.
```

---

## 3. Flow 3: Order Lifecycle, Artwork Gate & Dispatch

```mermaid
sequenceDiagram
    autonumber
    actor SalesRep as Sales Executive
    actor Designer as Graphic Designer
    actor Client as Corporate Client
    actor ProdMgr as Production Manager
    actor Dispatch as Dispatch Team
    participant CRM as CRM System

    SalesRep->>CRM: Convert Approved Quotation to Order (Attach PO Ref)
    CRM->>CRM: Select Stage Template (Stock Item vs Custom Order)

    opt Custom Order
        Designer->>CRM: Upload Design Proof / Artwork Mockup
        CRM->>Client: Send Artwork Proof for Approval (WhatsApp/Email)
        Client->>CRM: Confirm Artwork Approval
        CRM->>CRM: Lock Artwork Approval Gate (Hard Gate)
    end

    ProdMgr->>CRM: Move to "In Production"
    ProdMgr->>CRM: Mark "Ready for Dispatch"
    CRM->>Dispatch: Queue in Dispatch Pending List
    Dispatch->>CRM: Verify Packed Qty & Upload Dispatch Challan
    Dispatch->>CRM: Enter Courier / Tracking Number
    CRM->>Client: Automated WhatsApp: Order Dispatched with Tracking Link!
```
