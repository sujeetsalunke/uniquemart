# ERP Audit: Database Table Inventory

Audit दिनांक: 2026-12-05 (Asia/Kolkata), RBAC retest update

phpMyAdmin structure view मध्ये 74 InnoDB tables दिसले. खाली 73 application/runtime tables migrations मध्ये सापडले आहेत; `migrations` हा Laravel migration tracker मिळून 74 होतात. खालील हेतू table names, migrations, models व repository docs वरून मांडले आहेत. हा column-by-column live schema dump किंवा data-integrity report नाही.

## Foundation, security व runtime

| Table | उपयोग | Audit नोंद |
|---|---|---|
| `companies` | Tenant/company master | Core operational rows साठी company scope. |
| `users` | Login accounts | `company_id`, role संबंध migration मध्ये. |
| `employees` | Employee/profile व reporting hierarchy | Team/targets सोबत संबंध. |
| `roles` | System roles | Role definitions. |
| `permissions` | Module/action/scope rules | 21 modules × 5 actions (105 rules per role). Matrix shows seeded counts: super_admin 105, admin 102, telecaller 18. Admin leads.view Company→Own→Company save/restore persisted after reload. |
| `login_attempts` | Login audit/security tracking | Exact retention/lockout behavior unverified. |
| `audits` | Activity/audit events | UI मधील audit history. |
| `settings` | Company/system configuration | Company settings UI. |
| `sequence_counters` | Numbering sequences | Document number generation; concurrency test suite शिवाय load test नाही. |
| `migrations` | Laravel applied-migration ledger | Framework table; application data नाही. |
| `cache` | Cache storage | Framework runtime. |
| `cache_locks` | Cache lock storage | Framework runtime. |
| `jobs` | Queued jobs | Framework runtime; scheduler/worker execution unverified. |
| `job_batches` | Batch job metadata | Framework runtime. |
| `failed_jobs` | Failed queue jobs | Framework runtime. |
| `password_reset_tokens` | Password reset tokens | Auth support. |

## Leads, customers व CRM

| Table | उपयोग | Audit नोंद |
|---|---|---|
| `leads` | Inquiry/lead master | Pipeline व company scope. |
| `lead_items` | Lead वरील requested products/quantities | Product inquiry details. |
| `lead_followups` | Scheduled/completed calls | Telecaller queue व outcome. |
| `lead_notes` | Internal lead notes | User/activity attribution. |
| `lead_activities` | Lead timeline/activity log | Audit context. |
| `lead_merges` | Duplicate lead merge history | Merge flow browser मध्ये submit केला नाही. |
| `lead_attachments` | Lead files | User/lead संबंध migrations मध्ये. |
| `customers` | Corporate account master | GST/contact/address optional असल्याने data completeness risk. |
| `customer_contacts` | Customer secondary contacts | Multi-contact accounts. |
| `customer_documents` | Customer documents | Upload/user/account संबंध migrations मध्ये. |
| `segments` | CRM/customer segment values | Customer/marketing segmentation. |
| `employee_targets` | Per-user performance targets | Calls/quotes/revenue targets. |

## Product catalog, pricing व quotations

| Table | उपयोग | Audit नोंद |
|---|---|---|
| `product_categories` | Hierarchical catalog categories | Parent-child tree. |
| `products` | Product master | SKU, MOQ, GST/HSN व catalog fields. |
| `product_variants` | Color/size variants | Product संबंध. |
| `product_bulk_pricing` | Quantity-tier pricing | Bulk discount tiers. |
| `product_media` | Product images/spec media | Product file metadata. |
| `customization_options` | Branding/printing rate cards | Setup fee व per-unit costs. |
| `quotations` | Quote header/status/version/totals | Lead/customer/order संबंध. |
| `quotation_items` | Quote line items/tax snapshots | Product/variant/customization references. |

## Unified company masters

| Table | उपयोग |
|---|---|
| `masters_bank_accounts` | Quotation/payment bank accounts |
| `masters_colors` | Color options |
| `masters_dispatch_methods` | Courier/dispatch methods |
| `masters_document_types` | Document categories |
| `masters_email_templates` | Email templates |
| `masters_fabrics` | Fabric options |
| `masters_industries` | Industry choices |
| `masters_lead_sources` | Lead acquisition channels |
| `masters_lead_statuses` | Pipeline stages |
| `masters_lost_reasons` | Lost lead reasons |
| `masters_packaging_types` | Packaging options |
| `masters_payment_modes` | Payment methods |
| `masters_print_positions` | Branding placement choices |
| `masters_production_stages` | Production workflow stages |
| `masters_sample_statuses` | Sample workflow statuses |
| `masters_sizes` | Size choices |
| `masters_tax_slabs` | GST/tax rates |
| `masters_terms_presets` | Commercial terms |
| `masters_uoms` | Units of measure |
| `masters_vendors` | Outsourced production vendors |
| `masters_warehouses` | Warehouse locations |
| `masters_whatsapp_templates` | WhatsApp templates and variable names |

## Orders, production, dispatch व payments

| Table | उपयोग | Audit नोंद |
|---|---|---|
| `orders` | Confirmed order header, totals, status, delivery data | Browser मध्ये delivery address नसलेला row दिसला; dispatch validation gap BUG-AUD-001. |
| `order_items` | Order line items/snapshots | Product/variant/financial snapshot. |
| `order_artwork_proofs` | Artwork versions व client approvals | Order/user relationship. |
| `order_production_stages` | Per-order production stages/vendor | Stage status, vendor and target. |
| `order_dispatches` | Delivery challans, courier/tracking, delivery | Missing destination currently blocks नाही. |
| `order_payments` | Receipts/payment ledger | Automated test suite मध्ये receipt math/voiding coverage आहे. |

## Communications, notifications व marketing automation

| Table | उपयोग | Audit नोंद |
|---|---|---|
| `email_logs` | Email attempt/status history | Live SMTP/send unverified. |
| `whatsapp_messages` | WhatsApp messages/webhook records | Live Cloud API/send unverified. |
| `user_notifications` | In-app notification records | UI notification center. |
| `automation_logs` | Automated workflow logs | Scheduler/worker execution unverified. |
| `marketing_segments` | Saved marketing audiences | UI मध्ये 0 configured. |
| `marketing_campaigns` | Bulk campaign headers | UI मध्ये 0 campaigns. |
| `marketing_campaign_recipients` | Campaign recipient/send results | External delivery unverified. |
| `drip_sequences` | Multi-step nurture sequence header | UI मध्ये configured नाही. |
| `drip_sequence_steps` | Sequence step definitions | Delay/content configuration. |
| `drip_enrollments` | Lead enrollment/progress | Automation execution unverified. |

## DB design summary

- Migration files मध्ये core entities साठी foreign keys, company scoping, indexes आणि sequence uniqueness दिसते.
- `orders`/`quotation_items` मध्ये historical line-item snapshots ठेवले आहेत; catalog बदलल्यावर जुने quote/order रेकॉर्ड संदर्भ देऊ शकतात.
- Live MySQL वर प्रत्येक table चे actual columns, nullability, indexes, FK enforcement, orphan rows, duplicate data किंवा query plan तपासलेले नाहीत. त्यासाठी स्वतंत्र disposable schema किंवा सुरक्षित read-only schema export आवश्यक आहे.
- Functionality/flow/DB design चे module-wise scores [`ERP_AUDIT.md`](ERP_AUDIT.md) मध्ये आहेत.
