# Email Center operations

## Templates and access

Open **Admin → Email Center**. Templates use synthetic previews, drafts, publication and restore by copying an earlier version. Publication does not enable automatic sending. System security templates cannot be edited. The company SMTP transport sends setup and reset links through the password broker without storing tokens in email history.

Viewing the center requires company settings and email view access. Editing, publishing, automation, dispatch retry and SMTP controls also require their respective company permissions and settings update access. Existing roles without the new permission rows inherit the previous company settings and email view access; explicit rows override this fallback. Review permissions before rollout.

## Manual messages

Quotation email uses the published template when selected and attaches the quotation PDF. The worker rechecks company access, approval, validity, the quotation fingerprint and recipient suppression. It rejects public quotation links. Lead and customer forms can use published manual, catalog and follow-up templates where applicable; confirmed orders can use the order confirmation template. Reopen the form if the source changes. Existing legacy template paths remain available.

Campaigns and drip steps can copy a published template into their own editor. The copy is editable and does not follow later template changes. Marketing email requires verified consent and an HTTPS unsubscribe link. A website visitor must opt in and then confirm through the signed email link. An unsubscribe POST suppresses future marketing email. Admin cannot grant marketing consent directly. Existing addresses are not assumed to have consent.

Website opt-in checks SMTP before starting the 24-hour request limit. A failed connection can be retried by submitting again. If sending has already started and its outcome is uncertain, the limit remains in place to avoid duplicate messages.

## Automatic rules

New rules start off. Publish a template, choose a supported event, run a dry run with an authorized sample record and context, set a daily limit, and explicitly confirm activation. A dry run sends nothing. Rules support delay and quiet hours in the selected time zone. Reminder scans run every five minutes and do not backfill milestones from before the rule was saved. Saving a rule takes ownership of the corresponding legacy email flow; legacy WhatsApp and in-app notifications retain their own settings.

Connected events include lead and website messages, lead reminders and staff escalation, quotation follow-up and decisions, order status, artwork decisions, production updates, dispatch, payment received and reorder/feedback. Production updates require an explicitly approved company stage master ID in `customer_production_stage_ids`; tracking requires an approved HTTPS host. Both lists start empty. Staff alerts go to the authorized lead owner. Payment received is a text confirmation, without a receipt PDF.

Invoice and receipt PDFs, payment links and overdue payment reminders remain disabled until approved sources and requirements exist. Artwork review requests remain disabled until a secure review mechanism is approved. The email templates can be previewed without enabling delivery.

## History and recovery

Filter dispatch history by state, type, date or record. Company authorized record pages link to their history. Addresses are masked. `accepted` means the transport accepted the message; it does not prove inbox delivery. `suppressed` means a rule, record, access or recipient preference blocked it. Preflight connection failures can retry after 1 and 5 minutes, up to three attempts; TLS and authentication failures are not retried automatically. A failed preflight or queued dispatch can be requeued by an authorized administrator before the attempt limit.

`ambiguous` or a stuck `sending` record may already have reached the provider. Review provider logs before any further action; normal retry is blocked. No delivery or bounce status is inferred without provider evidence.

## Queue, rollout and rollback

Run the Laravel scheduler and a queue worker under the deployment supervisor. `email-center:dispatch-due` runs every minute; `email-center:scan-due` every five minutes. With a sync queue, work runs after commit in the request. Verify the configured queue, HTTPS application URL, SMTP TLS and approved tracking hosts in staging. Keep automatic rules off until a business owner approves each activation. Use a separately approved test recipient for external delivery checks.

For rollback, turn off new rules, stop the new workers and reconcile queued or uncertain dispatches before restoring the previous release. Retain additive tables and history. SMTP accepted messages cannot be recalled. Production deployment, migrations and live sends require separate approval. Plan preference migration before rotating the application key because address hashes depend on it.
