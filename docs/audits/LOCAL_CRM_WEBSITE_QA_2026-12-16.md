# Local CRM and website QA — 2026-12-16

## Goal and scope

Audit the local CRM and website before launch, including quotation communication, website enquiries, responsive layout and security. This was testing only. No application code, dependencies, deployment settings or production data were changed.

The browser ran against an isolated local copy with synthetic SQLite fixtures. A separate, guarded check used the configured loopback MySQL database inside a transaction and rolled it back. No real email or WhatsApp message was sent. External browser requests were blocked.

**Release recommendation: hold launch until the priority 1 findings are resolved and retested.** Passing automated tests do not cover every case below.

## Findings

| Priority | Finding | Evidence and next action |
| --- | --- | --- |
| P1 | A quotation awaiting internal approval can be accepted by a customer. | A local public acceptance returned 200 after redirect and stored `accepted` while internal approval remained `pending`. [Controller](../../app/Http/Controllers/PublicQuotationController.php#L43) checks rejection only. Require the intended approval state before accepting; test pending, approved, rejected and expired quotes. |
| P1 | WhatsApp webhook requests hit CSRF protection. | A local POST to `/webhooks/whatsapp` returned 419 and added no message. [Route](../../routes/web.php#L326) excludes the older middleware class; the installed framework uses PreventRequestForgery. Correct the exemption for this endpoint and verify a signed callback. |
| P1, conditional | Webhook signature and tenant checks are insufficient if the controller is reached. | A direct controller check with an unknown phone ID and no signature returned 200 and inserted one synthetic inbound message; the transaction was rolled back. This check bypassed middleware. [Controller](../../app/Http/Controllers/WhatsappController.php#L93) verifies signatures only for a configured secret and can search across companies for unknown IDs. Reject unknown IDs and missing/invalid signatures; scope status updates and inbound matches to the verified company. Retest after fixing the 419. |
| P1, requested capability | Quotation list has no direct Send Email or Send WhatsApp action. | Chrome showed only View 360° in the row. [List](../../resources/js/Pages/Quotations/Index.vue#L101); the [detail page](../../resources/js/Pages/Quotations/Show.vue#L42) has Send Email and a click-to-chat WhatsApp link. Add permission-aware list actions, recipient confirmation, PDF attachment and delivery status. |
| P1, requested capability | Automated quotation delivery through WhatsApp Cloud API is not demonstrated. | The detail link opens `wa.me`; [the Cloud service](../../app/Services/WhatsappCloudService.php#L69) sends a text payload even when a template name is supplied. Support the required approved template and document workflow, record accepted/delivered/failed separately, and verify with an authorized test recipient before launch. No real Meta send was attempted. |
| P2 | Email HTML formatting is removed. | Sending a formatted body from the quotation modal with a PDF produced a local sent log and attachment, but no strong tag remained. [Input middleware](../../app/Http/Middleware/InputSanitizationMiddleware.php#L23) strips tags despite the [modal](../../resources/js/Components/SendEmailModal.vue#L49) advertising HTML. Use a safe allowlist for HTML fields and test formatting and script rejection. |
| P2 | Quotation WhatsApp text can contain an unresolved placeholder. | The link preview contained a literal company-name token. [Renderer](../../resources/js/Pages/Quotations/Show.vue#L424) replaces only contact, quote code and link. Render all supported variables and prevent sharing when required tokens remain. |
| P2 | GST labels assume a fixed 18% rate. | The [list](../../resources/js/Pages/Quotations/Index.vue#L85) and [detail](../../resources/js/Pages/Quotations/Show.vue#L235) display fixed rates even though item rates are configurable. Show the actual rate or a neutral tax type for mixed rates. |
| P2 | Quotation creation overflows a narrow viewport. | At 390 px, the page was wider than the viewport; form header and selector elements extended to about 479–530 px. [Form](../../resources/js/Pages/Quotations/Create.vue#L65). Allow wrapping and check the form at 390 px and smaller. |
| P2 | Website lint cannot run in this checkout. | `npm run lint` exited 1 because ESLint is not installed; Next also reports `next lint` deprecated. Configure lint tooling in a separately approved change. |
| P2, environment dependent | Offline website production build fails on Google font downloads. | With external traffic blocked, `npm run build` failed fetching Figtree and JetBrains Mono from [layout](../../website/src/app/layout.tsx#L3). This does not establish failure on a network-enabled build host. Verify the deployment build or use locally hosted fonts. |
| P2 | WhatsApp activity can say sent when delivery was not sent. | [Cloud service](../../app/Services/WhatsappCloudService.php#L89) logs a sent activity even when unconfigured or failed. Record the actual status and test failure and retry paths. |

## Checks and results

| Check | Result |
| --- | --- |
| Laravel `DB_DATABASE=:memory: php vendor/bin/phpunit --no-coverage` with local SQLite configuration | 141 passed, 1,123 assertions. |
| CRM `npm run build` | Passed in the isolated copy after including the repository's PostCSS and Tailwind configuration. The initial test copy omitted PostCSS configuration; its broken CSS was a test setup issue. |
| Local CSS check in Chrome | CRM login and website homepage both loaded stylesheets and had computed heading and background styles after the test setup was corrected. |
| Website `npm test -- --run` | 12 passed across 3 files. |
| Website `npm run typecheck` | Passed. |
| Website `npm run lint` / `npm run build` | Failed as described above. |
| Chrome page smoke at 1440×900 and 390×844 | 84 page/viewport combinations: 80 HTTP 200, four HTTP 404 for the unimplemented bare `/industries` and `/occasions` paths; no JavaScript page errors captured. These routes have dynamic slug pages; no broken navigation to the bare paths was established. |
| Website quote form → CRM | Submitted a synthetic enquiry in Chrome; HTTP 201, thank-you page displayed, one local lead created. |
| CRM customer → quotation | Created a synthetic quotation through the Chrome form and reached its detail page. |
| Quotation email with PDF | Chrome submission created a local email log with a PDF attachment. The mail transport was local; actual delivery was not tested. |
| MySQL local transaction | Created synthetic company, user, customer, product and quotation; checked seven CRM GETs (200), total 118 for base 100 plus 18% GST, and email with PDF using fake mail. Rolled back; a follow-up count found zero QA transaction companies. MySQL auto-increment counters may advance even after rollback. |
| Webhook / public acceptance | Local HTTP and direct controller checks produced the findings above. |

The smoke run blocked external requests, so image failures and external font fallback in that run cannot establish production asset failures. The local scripts and logs were kept in `/tmp/unique-qa-lPOGQb` for review; temporary files may be removed by the OS.

## Files inspected and changed

Inspected the quotation, email and WhatsApp controllers and services, request middleware, route definitions, quotation Vue pages, website quote form and API route, website configuration, and existing test suites. Relevant source links are listed with each finding.

Changed only this report in the repository. Test fixtures and build output were created in the isolated temporary copy.

## Release checks to add or repeat

1. Block release while any P1 issue remains open. Verify approved, pending, rejected and expired quotations, including repeated acceptance.
2. Test each role against permitted and forbidden records in two companies. Verify webhook signatures, unknown phone IDs, tenant isolation and duplicate callbacks.
3. Exercise quotation creation, PDF totals, email and WhatsApp from both list and detail. Check failed delivery, missing contact details, retries and duplicate sends.
4. Test website enquiry with and without products and attachments through CRM, and verify the lead's source, quantities and assigned company.
5. Review desktop and mobile layouts, keyboard navigation, validation, error states and asset loading using production builds.
6. Before launch, separately authorize a controlled SMTP/Meta delivery check and verify status callbacks. Local fake transports cannot establish delivery.

## Limits and next task

This was not an exhaustive manual test of every role, device, integration, load condition or production configuration. Real SMTP, Meta delivery, deployment and external payment flows were not exercised. No claim of 100% correctness is possible from this run.

Next: approve a bounded fix for quotation approval and webhook verification first, then retest before adding the list actions and Cloud API quotation delivery.

## P1 implementation update

Local code now checks approval and validity before acceptance or sharing, verifies signed company-scoped webhook callbacks, and provides permission-aware email and WhatsApp quotation actions. The WhatsApp PDF flow requires an approved Meta document template and a public HTTPS CRM URL. See [user flows](../USER_FLOWS.md) and [security checks](../SECURITY.md).

Local regression tests, a Chrome flow and a rolled-back MySQL transaction were run with fake external delivery. Real Meta delivery remains unverified.
