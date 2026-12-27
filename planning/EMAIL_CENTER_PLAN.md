# Email Center plan

## Decision and scope

The owner approved the 30 email types and the Admin Email Center and authorized incremental local implementation. Schema changes, production deployment and outbound sends require separate authorization. Approval of a template does not enable automatic sending.

Current local implementation includes version publishing, manual dispatch, selected event rules and email consent. The [storage tables](EMAIL_CENTER_STORAGE_PROPOSAL.md) were previously added to local MySQL. See [operations](../docs/EMAIL_CENTER_OPERATIONS.md) and [micro tasks](EMAIL_CENTER_TASKS.md) for connected flows, remaining variants and release gates. The original design below remains the scope reference; no new automatic rule has been activated.

Build incrementally in the existing Laravel CRM and Vue/Inertia admin. The Next website submits enquiries to the CRM; use the CRM as the single sender. Keep existing manual email, SMTP, template, campaign and sequence workflows working during rollout. Do not send email during development except to a specifically authorized test recipient.

## Verified starting point

- `app/Services/EmailService.php` sends through company SMTP or a default mailer, attaches quotation/catalog PDFs, and logs to `email_logs`. Only quotation PDF messages currently receive the new branded layout.
- `app/Support/EmailHtmlSanitizer.php` and `app/Http/Middleware/InputSanitizationMiddleware.php` preserve a limited set of HTML for email send/template forms. Other inputs still have their own sanitization rules.
- `masters_email_templates` supports editable subject/body/category. The local database inspected had five active categories: lead welcome, quotation, catalog, order confirmation and reorder.
- `resources/js/Components/SendEmailModal.vue` selects templates for leads, customers, quotations and orders. Campaigns and drip sequences have their own editing/sending paths.
- `app/Services/AutomationService.php` implements quote follow-up and reorder checks; local automation switches were off when inspected. Quote follow-up currently queries a customer acceptance value of `pending`, while the migration defines `draft/sent/viewed/accepted/rejected/expired`. Verify actual schema and fix selection before enabling.
- `routes/console.php` schedules CRM automation and marketing commands hourly. Actual scheduler operation on each environment needs confirmation.
- `routes/web.php` and `app/Http/Controllers/Team/UserController.php` use Laravel's password broker for reset/setup; these messages are separate from company SMTP and email history today.
- `website/src/app/api/quote/route.ts` forwards website enquiries to `WebsiteLeadController`. Contact, quick enquiry, bulk quote and quote basket use this route. No separate website mail transport was found. Lead welcome depends on CRM settings.
- Internal notifications currently create in-app records; they do not imply email delivery. No automatic invoice PDF/payment gateway email flow was verified.

## Proposed Admin Email Center

Add an Admin navigation entry and five tabs. Reuse the current settings and masters where possible, with one source of truth rather than copying SMTP passwords or template records.

| Tab | Controls and acceptance |
|---|---|
| Templates | All 30 types, search, category, subject, safe HTML editor, plain-text alternative, allowed variables, preview with synthetic data, draft/publish, version history/restore. Locked security links and system copy for password messages. |
| Branding | Company logo, safe colors, signature, contact/footer fields, mobile-friendly table layout, fallback when logo is unavailable. Preview each template using the active brand version. |
| Automation | Per company and event: off/manual/automatic, audience, delay, quiet hours/time zone, test mode, approval, limits and explicit enable/disable. Default new rules to off. |
| Email History | Filter by type, entity, date and state; show attempts, attachment names, redacted errors and retry eligibility. Separate accepted by SMTP from delivered/bounced where a verified provider event exists. |
| SMTP Settings | Reuse Company Settings configuration; show masked credentials, enforced TLS/SSL mode, connectivity check and explicit test recipient. Never reveal saved secrets. |

Use existing company permission checks as the starting point. Separate viewing, editing/publishing templates, managing SMTP, enabling automation and retrying messages. Only authorized roles can perform each action; company scope applies to all records and previews. New permissions and any schema changes require a reviewed rollout.

## Rendering and delivery design

1. Resolve the company, event type, entity and authorized recipient. Select a published template version and its declared variables; escape inserted values for HTML and validate links. Reject missing required variables.
2. Render a shared branded HTML layout and a plain-text alternative. Preserve safe custom HTML where supported. Use a text brand fallback when logo assets cannot load. Email clients may block images; avoid requiring remote assets.
3. Generate only authorized attachments. Quotations are PDF attachments without a public quote link by default. Invoice/receipt PDFs require verified document generation and accounting fields before use.
4. Record a durable dispatch intent linked to the entity and template version. Proposed: an additive outbox plus existing email logs; compare against extending the existing log before choosing. Enqueue after commit, deduplicate by company/event/entity/recipient/version or an explicit send request ID.
5. Send via the company transport with TLS enforcement. Retry transient failures with bounded backoff. Treat timeouts after SMTP acceptance as ambiguous; require reconciliation before retrying to avoid duplicates. SMTP acceptance is not inbox delivery.
6. Track marketing consent and suppression/unsubscribe per company. Separate mandatory security and transactional messages from marketing preferences. Keep recipients, tokens and message bodies out of routine logs and previews; apply retention and access rules.
7. Keep event emission independent of delivery; failures must not undo a valid business action. Use a dry run and manual approval before enabling any automatic rule.

Proposed storage: versioned template/layout records, automation rules, dispatch intents and marketing preferences/suppressions. First assess existing tables and retention needs. Additive migrations, if needed, must be reviewed and separately approved; no drops or bulk rewriting of existing templates. Keep legacy template IDs and logs readable.

## Template register

Numbers match the approved list. “Existing” describes a current path, not proof of end-to-end delivery. “Proposed” requires new wiring. All automatic modes start off.

| # | Type | Source / intended trigger | Initial mode |
|---|---|---|---|
| 1 | SMTP Test | Admin supplies test recipient | Existing; explicit test only |
| 2 | Employee Account Setup | User creation / password broker | Existing security message; mandatory on successful setup |
| 3 | Password Reset | Self-service or authorized admin reset | Existing security message; expiring token |
| 4 | Lead Welcome | New CRM lead with email | Existing; opt-in automation |
| 5 | Manual Lead/Customer Email | User sends from lead/customer detail | Existing; manual |
| 6 | Product Catalog PDF | Manual email with catalog attachment | Existing; manual |
| 7 | Quotation PDF | Approved, valid quotation | Existing; manual, PDF attachment |
| 8 | Order Confirmation | Order detail email action | Existing template; manual |
| 9 | Quotation Follow-up | Eligible unaccepted quote at 3/7/15 days | Existing rule needs status fix; off |
| 10 | Reorder Reminder | No newer order 90 days after delivery | Existing rule; off |
| 11 | Bulk Marketing Campaign | Authorized campaign audience and schedule | Existing; consent and suppression required |
| 12 | Drip Sequence | Due step for enrolled lead | Existing; consent and stop rules required |
| 13 | Website Enquiry Acknowledgement | Website lead accepted by CRM | Proposed distinct wording or reuse #4; avoid double send |
| 14 | New Website Lead Alert | Website lead assigned to sales | Proposed email; existing in-app alert remains |
| 15 | Lead Follow-up | Sales action or approved follow-up schedule | Proposed dedicated template; manual first |
| 16 | Lead SLA Escalation | Untouched lead at 1/3/7/15 days | Existing in-app escalation; proposed email |
| 17 | Quotation Accepted | Verified customer acceptance | Proposed customer and sales messages |
| 18 | Quotation Rejected / Expiring | Rejection or approaching expiry | Proposed separate variants; expiry reminder opt-in |
| 19 | Artwork Approval Request | Authorized proof ready for review | Proposed; secure access mechanism needs review |
| 20 | Artwork Approved / Revision Requested | Recorded proof decision | Proposed customer/team variants |
| 21 | Production Update | Approved production milestone | Proposed; avoid every internal stage |
| 22 | Ready for Dispatch | Order enters ready state | Proposed customer message |
| 23 | Dispatch & Tracking | Recorded dispatch and verified tracking data | Proposed customer message |
| 24 | Delivery Confirmation | Delivery recorded | Proposed customer message |
| 25 | Invoice PDF | Approved invoice document | Proposed; invoice generation and numbering need confirmation |
| 26 | Payment Request / Payment Link | Approved amount due and verified payment URL | Proposed; no payment gateway integration assumed |
| 27 | Payment Received / Receipt | Recorded payment and authorized receipt | Proposed; receipt PDF needs verification |
| 28 | Outstanding Payment Reminder | Verified overdue balance | Proposed; stop when paid or cancelled |
| 29 | Order Cancellation | Authorized cancellation with public reason | Proposed; customer/team variants |
| 30 | Feedback / Repeat Order | Delivered order follow-up | Proposed feedback; reuse #10 for 90-day reorder |

## Changes after the Admin center

| Area | Files to inspect/change | Work |
|---|---|---|
| Shared email | `app/Services/EmailService.php`, `app/Support/EmailHtmlSanitizer.php`, `resources/views/emails/quotation.blade.php` | Extract shared renderer, safe variables, plain text, transport, audit and attachment policy. Preserve existing callers until migrated. |
| Admin | `resources/js/Components/AppSidebar.vue`, `config/permissions.php`, `routes/web.php`, `app/Http/Controllers/SettingController.php`, `resources/js/Pages/Settings/Company.vue`, `resources/js/Pages/Masters/Index.vue` | Add navigation and permission checks, template/brand/rule/history screens, connect existing SMTP settings. New controllers/models are proposals. |
| Leads and customers | `app/Services/LeadService.php`, `app/Http/Controllers/LeadController.php`, `app/Http/Controllers/CustomerController.php`, `resources/js/Pages/Leads/Show.vue`, `resources/js/Pages/Customers/Show.vue` | Welcome, manual email, catalog and follow-up; pass correct variables, preserve ownership. |
| Website | `website/src/app/api/quote/route.ts`, `app/Http/Controllers/Api/WebsiteLeadController.php`, `app/Services/LeadService.php`, `website/src/components/ContactForm.tsx`, `QuickEnquiryModal.tsx`, `BulkQuoteInlineForm.tsx`, `website/src/app/quote-basket/page.tsx` | Trigger acknowledgement and sales alert only after successful lead creation; keep website response contract. No SMTP credentials in Next. |
| Quotations | `app/Http/Controllers/QuotationController.php`, `app/Http/Controllers/PublicQuotationController.php`, `app/Services/QuotationService.php`, `resources/js/Pages/Quotations/Index.vue`, `Show.vue` in the same folder | PDF attachment, approval/expiry checks, accepted/rejected events and follow-up scheduling. Avoid public quote links by default. |
| Orders | `app/Services/OrderService.php`, `app/Http/Controllers/OrderArtworkController.php`, `OrderProductionController.php`, `OrderDispatchController.php`, `OrderPaymentController.php`, `resources/js/Pages/Orders/Show.vue` | Confirmation, artwork decisions, milestones, dispatch, delivery, cancellation and payment events; gate invoice/receipt on document support. |
| Automation | `app/Services/AutomationService.php`, `CampaignService.php`, `DripSequenceService.php`, `routes/console.php`, `app/Console/Commands/RunCrmAutomationsCommand.php`, `RunMarketingCommand.php` | Rule evaluation, schedule, deduplication, consent, retries, stop conditions and dry runs. Do not enable existing rules implicitly. |
| Auth | `routes/web.php`, `app/Http/Controllers/Team/UserController.php`, `app/Models/User.php` | Adapt broker notification safely; preserve token expiry and links, prevent account enumeration, avoid storing tokens in general logs. |
| Verification | `tests/Feature`, `website/tests`, `docs/USER_FLOWS.md`, `docs/SECURITY.md`, `planning/PROGRESS.md` | Add isolated tests, update operational guides and record evidence after implementation. |

## Delivery stages and rollback

1. Review event/permission matrix and data model; confirm invoice, payment link, consent and approval requirements. Establish baseline tests.
2. Implement shared rendering and secure transport with existing paths behind a company feature flag. Test with fake SMTP and synthetic data.
3. Deliver Admin tabs in small increments. Preview and test sending require explicit actions; keep automation off.
4. Migrate manual workflows, then website lead intake, then approved business events one module at a time.
5. Add scheduled rules and marketing controls after consent, idempotency and failure tests. Run dry mode before any approved activation.
6. Pilot one company with authorized test recipients, verify logs and disable legacy duplicate paths only after parity. Review production release separately.

Rollback: turn off new automation and dispatch feature flags, stop new workers for the new queue, retain queued intents for review, restore prior renderer/navigation. Keep additive tables and logs; never drop or rewrite data as a rollback. External emails cannot be recalled. Document handling of in-flight and ambiguous sends before switching back.

## Verification and open decisions

- Measure: 30 template previews render without missing variables; all manual flows send once to a local SMTP sink; all event tests assert correct recipient, attachment and company isolation.
- Test invalid/expired tokens, blocked HTML/links, role boundaries, spoofed company IDs, TLS failure, SMTP timeout after DATA, duplicate events, worker restart, retry limits and suppression.
- Browser checks: desktop/mobile tabs, preview, validation, permissions and accessible error states. Website tests cover successful/failed enquiry and no duplicate acknowledgement.
- Confirm whether #13 uses #4 or separate copy, who receives internal alerts, and which rules can be enabled. Define proof access and which production milestones are customer-facing.
- Confirm invoice/receipt legal fields, numbering, source of truth and document generator. Payment gateway integration is outside current scope; only a validated existing payment URL may be included if approved.
- Decide marketing consent source, unsubscribe mechanism and retention period before marketing activation. Verify live scheduler and SMTP separately before release.

Detailed work: [EMAIL_CENTER_TASKS.md](EMAIL_CENTER_TASKS.md).

