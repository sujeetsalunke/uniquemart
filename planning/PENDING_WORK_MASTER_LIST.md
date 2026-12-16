# Pending Work Master List (Compared Against SRS v1.0 & Store Docs)

**Reference Documents:**
- `Final UNIQUE WORLD CRM Vertion - 1.docx` (SRS v1.0)
- `UNIQUE WORLD STORE.docx` (CRM, WhatsApp, Email, Marketing & Lead Capture)

---

## Priority 1 — Core CRM Functional Gaps (Immediate Business Value)

### 1. Lead Management Extras
- [x] **Lead Attachments:** Upload & manage documents/images (visiting cards, requirement PDFs, reference photos) on `/leads/{id}`.
- [x] **Lead Assignment & Transfer UI:** Assign Executive dropdown & Transfer Lead modal (with `transfer_reason` + activity log) on `/leads` and `/leads/{id}`.
- [x] **Advanced Lead Filters & Direct Export:** Filter `/leads` by Source, Executive, Status, Priority, Industry, Product Category, City, and Date Range + 1-click **Export Leads CSV**.

### 2. Customer 360° Detail Page & Document Vault
- [x] **Customer 360° View (`/customers/{id}`):** Dedicated customer profile page showing Primary/Additional Contacts, Previous Orders, Quotations, Lead History, Notes, and Payment Summary.
- [x] **Customer Document Management:** Upload & store GST Certificates, Visiting Cards, and Customer Agreements.

### 3. Product Catalog PDF & Sharing
- [x] **Catalog PDF Generator (`GET /products/catalog/pdf`):** Branded DomPDF product catalog (grouped by category, with images, SKU, MOQ, selling price, variants, and branding options).
- [x] **1-Click Catalog PDF Download:** Download branded Catalog PDF directly from `/products`.

### 4. Role-Specific Dashboards & Employee Targets
- [x] **Role-Specific Dashboards:**
  - Role-aware `/dashboard` scoping (`telecaller` sees own pipeline & calls; `admin`/`sales_manager` sees company pipeline + operations snapshot).
- [x] **Employee Targets & Leaderboard:** Configure Daily/Monthly Targets (`Daily Calls`, `Interested Leads`, `Quotations`) via `/team/users/{id}/targets` and display **Monthly Team Leaderboard** on `/dashboard`.

### 5. Authentication Completion
- [x] **Forgot Password Email Flow:** Complete `POST /forgot-password` & `/reset-password/{token}` flow (`ForgotPassword.vue` + `ResetPassword.vue`).
- [ ] **OTP Login (Optional):** Email/Mobile OTP verification login flow.

---

## Priority 2 — Channels, Email CRM & Automation (`Phase 4 & Phase 5`)

### 6. Email CRM & Document Sharing
- [x] **SMTP Email Sending:** Send Quotation PDF, Catalog PDF, and Order Confirmation directly via Email from `/quotations/{id}` and `/leads/{id}`.
- [x] **Email Templates & History:** Reusable Email Templates master + per-lead/customer Email History log.

### 7. Automated Reminders, SLA Escalations & Reorder Loops
- [x] **Lead Automation:** New Lead Created → Auto-Assign Executive (Round-Robin) → Auto Welcome WhatsApp/Email.
- [x] **Follow-up Escalation Scheduler:** Automated `1 Day`, `3 Day`, `7 Day`, `15 Day` no-action reminders/escalations.
- [x] **Quotation Follow-up Automation:** Automated `3 Day`, `7 Day`, `15 Day` reminders after quotation is sent.
- [x] **90-Day Customer Reorder Automation:** Automated WhatsApp/Email reorder reminder 90 days after last delivered order.
- [x] **Notification Bell Additions:** Add `New Lead Assigned` and `Order Assigned` real-time notification items.

### 8. WhatsApp Cloud API (2-Way Messaging)
- [x] **Direct WhatsApp Cloud API Integration:** Replace manual `wa.me` click-to-chat with API message dispatch, delivery/read webhooks, and 2-way Conversation History inside `/leads/{id}`.

---

## Priority 3 — Lead Capture & Marketing Automation (`Store Doc`)

### 9. Website Lead Capture & Form Builder
- [ ] **Inbound Webhook / API:** Public endpoint for IndiaMART, JustDial, Facebook/Instagram Lead Ads, and Website forms to auto-create Leads.
- [ ] **Embeddable Form Builder:** Create custom website/landing-page inquiry forms that auto-create Leads in CRM.

### 10. Bulk Marketing, Segmentation & Lead Scoring
- [x] **Bulk WhatsApp & Email Campaigns:** Audience segmentation, campaign creation, template selection, scheduling, and campaign analytics.
- [x] **Drip / Lead Nurturing Sequences:** Multi-step automated follow-up sequences.
- [x] **Automated Lead Scoring:** Score leads automatically based on MOQ, budget, industry, and engagement.
