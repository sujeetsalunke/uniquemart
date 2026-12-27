# Email Center micro tasks

Plan: [EMAIL_CENTER_PLAN.md](EMAIL_CENTER_PLAN.md). Local foundation, initial Admin views and additive storage are implemented. IDs T01–T30 match the approved template register. Estimates are rough person-days, not commitments. Complete each task with evidence and update [PROGRESS.md](PROGRESS.md). Production sends and schema changes require separate approval.

## Phase 0 — decisions and baseline

Owner: engineering + business owner. Estimate: 2–3 days, medium confidence.

- [ ] **EC-001** Record the 30 event types, recipients, triggers and manual/automatic defaults from the plan; owner reviews ambiguous events.
- [x] **EC-002** Inspect local schema, existing templates, permissions and SMTP config names without recording secrets; record current compatibility constraints.
- [x] **EC-003** Verify quote acceptance states against actual schema; reproduce the follow-up selection issue with isolated fixtures.
- [ ] **EC-004** Document the invoice/receipt source, numbering and tax requirements; mark unsupported PDF generation as blocked.
- [ ] **EC-005** Agree payment URL origin validation and whether any existing payment URL is approved; gateway integration stays outside this work.
- [ ] **EC-006** Agree consent capture, unsubscribe, suppression, quiet hours, retention and internal alert recipients.
- [x] **EC-007** Capture baseline of manual mail, password reset, campaign, drip and website enquiry using local fakes; no real sends.
- [x] **EC-008** Review additive storage and permission options, rollback and migration scope with owner; obtain required approval before changes.

## Phase 1 — shared rendering and transport

Depends on EC-001–008. Owner: backend. Estimate: 4–7 days, medium confidence.

- [x] **EC-101** Define a typed template registry with type, audience, permitted variables, required fields and attachment policy; reject unknown types.
- [x] **EC-102** Extract a shared email layout from `resources/views/emails/quotation.blade.php` with company branding and a text fallback.
- [x] **EC-103** Implement safe template interpolation: escape HTML values, validate permitted URLs and fail visibly for missing required variables.
- [x] **EC-104** Extend HTML sanitation for approved email fields and inline styles; reject scripts, unsafe links and cross-tenant template references.
- [x] **EC-105** Render HTML and plain-text alternatives from the same content; check punctuation and non-ASCII text.
- [x] **EC-106** Preserve safe complete custom HTML and existing manual email bodies; test compatibility with quotation and catalog PDFs.
- [x] **EC-107** Enforce configured SMTP TLS/SSL using the transport options actually supported by the installed mailer; reject insecure authenticated connections.
- [x] **EC-108** Prevent false success from log/array fallback in production; report misconfiguration without exposing credentials.
- [x] **EC-109** Add an explicit secure SMTP health check and separately authorized test send; redact errors and mask credentials.
- [x] **EC-110** Adapt password setup/reset through the correct company transport while keeping broker tokens expiring and single use; test invalid tokens.
- [x] **EC-111** Add focused tests for template rendering, HTML injection, TLS failure, safe attachments and cross-company access.

## Phase 2 — persistence and dispatch

Depends on EC-008, EC-101–111. Owner: backend. Estimate: 4–7 days, low confidence until storage review.

- [x] **EC-201** Choose whether to extend `email_logs` or add a dispatch outbox; document consistency and retention trade-offs.
- [x] **EC-202** After approval, add only reviewed additive schema for template versions, brand settings, rules and dispatch state; verify rollback without drops.
- [x] **EC-203** Add company-scoped models, validation and audit attribution for proposed records; test tenant isolation.
- [x] **EC-204** Store a template version snapshot and entity reference on each dispatch; do not store password reset tokens or credentials in logs.
- [x] **EC-205** Add idempotency keys for business events and distinct explicit request IDs for manual resends; test concurrent duplicates.
- [x] **EC-206** Enqueue after transaction commit; prevent rolled-back events from sending and keep business actions independent of mail failures.
- [x] **EC-207** Add bounded retry with backoff for transient failures; route ambiguous SMTP acceptance to review instead of automatic resend.
- [x] **EC-208** Record queued, sending, SMTP accepted, failed, suppressed and ambiguous states; only show delivered/bounced with verified provider evidence.
- [x] **EC-209** Add tenant-scoped consent and suppression records with unsubscribe handling for marketing; protect mandatory security messages.
- [x] **EC-210** Add tests for rollback, duplicate events, worker restart, redaction and suppression.

Local progress: manual and selected event dispatch use versioned templates, deduplication and preflight backoff. Marketing email requires double opt-in and signed unsubscribe. Ambiguous or stuck sends require provider review.

## Phase 3 — Admin Email Center

Depends on Phase 1 and approved Phase 2 design. Owner: backend + frontend. Estimate: 5–9 days, medium confidence.

- [x] **EC-301** Add the Admin sidebar entry in `resources/js/Components/AppSidebar.vue` with permission checks.
- [x] **EC-302** Add routes and a thin controller for the five tabs in `routes/web.php`; deny other companies and unauthorized roles.
- [x] **EC-303** Add permission definitions for view, edit/publish, automation, SMTP and retry; keep current email permissions compatible.
- [x] **EC-304** Build Templates tab: search/filter 30 types, edit subject/body and show allowed variables with validation.
- [x] **EC-305** Add draft/publish, version history and restore to Templates; preserve legacy template IDs and audit changes.
- [x] **EC-306** Add desktop/mobile preview with synthetic values; block unsafe HTML and show missing variables.
- [x] **EC-307** Add explicit Send Test with recipient confirmation, TEST label and logged test status; never reuse a real customer implicitly.
- [x] **EC-308** Build Branding tab for logo, colors, signature and footer; validate assets, colors and fallback text.
- [x] **EC-309** Build Automation tab with event, mode, audience, delay, time zone and limits; new rules default off.
- [ ] **EC-310** Add dry-run and explicit activation controls; show eligible counts without exposing unnecessary personal data.
- [x] **EC-311** Build Email History with filters, entity links, attempts, redacted errors and clear SMTP accepted versus delivered labels.
- [x] **EC-312** Add permission-checked retry for eligible failures, with confirmation and duplicate protection. Limited to queued or preflight failed dispatches.
- [x] **EC-313** Build SMTP Settings by reusing `SettingController` and Company Settings values; display masked secrets and enforced TLS status.
- [x] **EC-314** Add marketing consent/suppression controls and unsubscribe status; test that suppressed recipients cannot be sent campaigns.
- [x] **EC-315** Test tab navigation, responsive layout, keyboard access, validation and role boundaries in Chrome.

## Phase 4 — template content

Depends on registry, renderer and Admin preview. Owner: content + engineering. Estimate: 3–6 days, medium confidence. Each task includes subject, safe HTML, text alternative, required variables, preview and a synthetic render test. Publishing does not activate delivery.

- [ ] **T01** SMTP Test: TEST label, target environment and no customer data.
- [ ] **T02** Employee Account Setup: expiring broker link, no password in the message or logs.
- [ ] **T03** Password Reset: expiry guidance and safe broker link; no reusable token in preview.
- [ ] **T04** Lead Welcome: contact name, lead reference and team contact.
- [ ] **T05** Manual Lead/Customer Email: editable subject and body with safe default signature.
- [ ] **T06** Product Catalog PDF: catalog attachment notice and permitted catalog attachment.
- [ ] **T07** Quotation PDF: quote reference, amount and PDF; no public quotation link by default.
- [ ] **T08** Order Confirmation: order reference, totals and approved next steps.
- [ ] **T09** Quotation Follow-up: 3/7/15 day variants, stop after acceptance, rejection or expiry.
- [ ] **T10** Reorder Reminder: 90-day context and opt-in follow-up wording.
- [ ] **T11** Bulk Marketing Campaign: consent-aware content, unsubscribe and campaign reference.
- [ ] **T12** Drip Sequence: step-specific subject/body, stop condition and permitted variables.
- [ ] **T13** Website Enquiry Acknowledgement: enquiry reference and next steps; avoid duplicate #4.
- [ ] **T14** New Website Lead Alert: internal assignee, lead reference and authorized CRM link.
- [ ] **T15** Lead Follow-up: sales-editable reminder and contact reference.
- [ ] **T16** Lead SLA Escalation: internal owner/manager variants for each milestone.
- [ ] **T17** Quotation Accepted: customer receipt and sales notification variants.
- [ ] **T18** Quotation Rejected / Expiring: separate copy for each event and audience.
- [ ] **T19** Artwork Approval Request: proof version and approved secure review mechanism.
- [ ] **T20** Artwork Approved / Revision Requested: separate customer and team variants.
- [ ] **T21** Production Update: selected customer-facing milestone and order reference.
- [ ] **T22** Ready for Dispatch: order reference and next steps.
- [ ] **T23** Dispatch & Tracking: validated carrier/tracking details when available.
- [ ] **T24** Delivery Confirmation: order reference and support contact.
- [ ] **T25** Invoice PDF: legal fields and attachment only after document generation is approved.
- [ ] **T26** Payment Request / Payment Link: approved balance and validated payment URL only.
- [ ] **T27** Payment Received / Receipt: payment reference, amount and verified receipt if available.
- [ ] **T28** Outstanding Payment Reminder: due date and balance; stop after payment/cancellation.
- [ ] **T29** Order Cancellation: approved customer-facing reason and reference.
- [ ] **T30** Feedback / Repeat Order: separate feedback copy; coordinate with #10 to avoid duplicates.

## Phase 5 — wire existing modules after Admin is ready

Depends on EC-301–315 and relevant templates. Owner: backend + frontend. Estimate: 6–12 days, low confidence. Each event must be tenant scoped and disabled for automatic sending until explicitly enabled.

- [ ] **EC-501** Update `LeadService` and lead/customer detail modals for #4/#5/#6/#15; preserve manual editing and one welcome per lead.
- [ ] **EC-502** Update `WebsiteLeadController` after successful lead creation for #13/#14; reuse #4 when configured and deduplicate retries.
- [ ] **EC-503** Keep `website/src/app/api/quote/route.ts` response contract and website forms intact; verify success, failure and repeat submission.
- [x] **EC-504** Update quotation list/detail email modals for #7 with preview and PDF attachment; enforce approval and validity on the server.
- [ ] **EC-505** Hook verified quotation acceptance/rejection and expiry handling for #17/#18; avoid sending on invalid or repeated callbacks.
- [ ] **EC-506** Correct follow-up eligibility in `AutomationService` and test #9 at 3/7/15 days with no sends after terminal states.
- [ ] **EC-507** Connect order confirmation #8 and cancellation #29 in `OrderService`/`OrderController`; preserve manual confirmation mode.
- [ ] **EC-508** Connect artwork request/decision #19/#20 in `OrderArtworkController`; authorize proof access and version links.
- [ ] **EC-509** Connect selected production and ready milestones #21/#22 in `OrderProductionController` and order status transitions.
- [ ] **EC-510** Connect dispatch/delivery #23/#24 in `OrderDispatchController` and order status transitions; validate tracking links.
- [ ] **EC-511** Verify invoice source and PDF generation before enabling #25; block unsupported or incomplete documents.
- [ ] **EC-512** Connect approved payment request and receipt #26/#27 in `OrderPaymentController`/`OrderService`; validate amounts and links.
- [ ] **EC-513** Add overdue balance rule #28 using recorded payments and due dates; suppress paid/cancelled orders.
- [ ] **EC-514** Adapt reorder/feedback #10/#30 to delivery dates and newer orders; deduplicate and honor preferences.
- [x] **EC-515** Adapt `CampaignService` and `DripSequenceService` for #11/#12, consent and stop rules; avoid duplicate welcome/follow-up messages.
- [ ] **EC-516** Add opt-in email alongside existing in-app SLA alerts #16; route only to authorized staff.
- [x] **EC-517** Update lead, customer, quotation and order history panels to link to the scoped Email History record.

## Phase 6 — verification and release gates

Depends on relevant phase completion. Owner: QA + owner. Estimate: 4–7 days, medium confidence.

- [x] **EC-601** Test all 30 template previews with synthetic values and missing/unsafe variables.
- [x] **EC-602** Test manual send and PDF MIME in a local SMTP sink; assert attachment, HTML, text and log match.
- [x] **EC-603** Test tenant isolation, role permissions, secret masking, safe HTML, URL validation and token redaction.
- [x] **EC-604** Test every connected event twice, cancellation/stop conditions, disabled rules, quiet hours and suppression.
- [x] **EC-605** Test connection failures, TLS refusal, transient errors, ambiguous acceptance and bounded retry.
- [x] **EC-606** Run isolated PHPUnit suite and frontend build; use a disposable database for writes.
- [x] **EC-607** Run Chrome desktop/mobile checks for all Email Center tabs, CRM email and quotation WhatsApp modals, and website enquiry paths.
- [ ] **EC-608** Perform read-only local MySQL checks and, only with authorization, transaction-scoped synthetic tests; verify no leftover records.
- [ ] **EC-609** Document actual scheduler/worker configuration, alerting and rollback in operational guides; verify in staging.
- [ ] **EC-610** Obtain explicit approval for a test recipient and pilot company before any external send; verify inbox and logs.
- [ ] **EC-611** Review production deployment and migration plan separately; enable each automatic rule only after owner approval.
- [x] **EC-612** Update `docs/USER_FLOWS.md`, `docs/SECURITY.md`, `planning/TASKS.md` and `planning/PROGRESS.md` with verified outcomes.

## Completion rule

A checked item requires its acceptance evidence. Keep unsupported invoice/payment features blocked, and keep automatic sending off until explicitly approved. No production deployment, credential change or data migration is included in this checklist's initial approval.

## Current evidence and remaining work

- Local code supports selected lead, quotation, order, artwork decision, production, dispatch, payment confirmation and marketing email flows. Production stages and tracking hosts require an approved allowlist. No automatic rule is enabled by this work in the main database.
- Templates and business variants remain incomplete for T09, T16–T21, T23 and T27–T30. In particular, staff variants and distinct rejection/expiry copy need business review. Artwork review links, invoice/receipt PDFs, payment links and overdue reminders remain disabled pending approved sources. The owner explicitly requested the financial PDF and payment link blocks.
- EC-310 checks one eligible sample rather than estimating a full audience. EC-315 checks keyboard activation and Admin/Viewer access; it is not an exhaustive accessibility audit. EC-608–611 require the stated environment or owner approvals; staging, provider delivery and production rollout remain unverified.
- EC-602 now covers quotation and catalog MIME over loopback SMTP, including PDF content, HTML log equality and the text alternative. No external delivery is implied.
- EC-205/210: Isolated MySQL checks used eight concurrent event and manual workers and twelve concurrent quotation workers. Each produced one dispatch and one log. A worker was terminated at a simulated send boundary; restarting left it in `sending` without resending. The regression test also blocks retry for `sending`. Provider reconciliation remains manual.
- EC-604: Each connected event exercises duplicate triggers and disabled-rule suppression. Source changes before processing, rescheduled follow-ups, expired or rejected quotes, cancelled orders, reorder and marketing unsubscribe are covered; quiet hours and daily limits are tested separately.
- EC-315/607: Chrome checked all five tabs, keyboard activation, preview validation, Viewer denial, quotation list and history links, CRM dialogs and four website enquiry paths at desktop and 375px. Website font requests used a local substitute in the isolated environment.
- Local tests and build results: [PROGRESS.md](PROGRESS.md). [Storage](EMAIL_CENTER_STORAGE_PROPOSAL.md) was previously applied to local MySQL; this step made no schema or main database changes.

