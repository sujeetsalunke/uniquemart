# Email Center storage proposal

## Decision requested

The owner approved the additive changes on the main local MySQL database. Six migrations were tested on a separate MySQL server and applied to local `unique_crm` on 16 December 2026. Production application still requires separate approval. No existing records were rewritten.

## Options

1. Store versions and rules in `settings`: fewer tables, but concurrent edits, history and dispatch deduplication become difficult to enforce.
2. Add version, rule, dispatch and preference tables: database uniqueness protects concurrent operations and provides a reviewable history. **Recommended.** Branding continues to use the existing company settings.
3. Extend `email_logs`: simpler reporting, but mixes historical logs with queue state and requires changes to an existing table. Defer this option.

## Proposed additive tables

Every table has a bigint primary key, `company_id`, timestamps and a company index. All lookups and mutations must check the authenticated company. User IDs below are nullable when an action is performed by the system.

| Table | Fields and constraints |
|---|---|
| `email_center_templates` | `template_key` varchar(64), nullable `legacy_template_id`, nullable `published_version_id`; unique `(company_id, template_key)`. A published version must belong to the same template and company. |
| `email_center_versions` | `template_id`, unsigned `version_number`, `subject` varchar(255), `body_html` text, `state` draft/published/archived, nullable `created_by`, `published_by`, `published_at`; unique `(template_id, version_number)`. Published versions are immutable. |
| `email_automation_rules` | `event_key` varchar(64), `mode` off/manual/automatic, delay minutes, timezone, optional quiet hours, daily limit, nullable `updated_by`; unique `(company_id, event_key)`. New rules default to off. |
| `email_dispatches` | `idempotency_key` varchar(128), event key, entity type/id, template version ID, recipient, subject and HTML snapshot, attachment references, state queued/sending/accepted/failed/suppressed/ambiguous, attempts, next attempt time, accepted time, redacted error code; unique `(company_id, idempotency_key)`, index `(state, next_attempt_at)`. Security messages and tokens are excluded. |
| `email_recipient_preferences` | normalized recipient hash, channel, purpose, consent/suppression state, source and recorded time, nullable actor; unique `(company_id, recipient_hash, channel, purpose)`. Define consent capture and retention before activation. |

Use foreign keys where existing schema types match; validate company ownership of every reference in the application. Create the template/version relationship before adding the nullable published-version foreign key. Keep existing template IDs and email logs readable. Do not bulk copy old templates: offer an explicit reviewed import into a draft.

## Dispatch and permissions

- Commit the business change and dispatch intent together; queue after commit. Repeated events reuse the same key. An explicit manual resend gets a new request ID.
- Retry bounded transient failures. Mark uncertain SMTP acceptance as ambiguous for review; never automatically resend it.
- Use company scoped permissions for viewing, publishing, automation, SMTP and retry. Start with existing settings/email permissions; adding separate role permissions needs a reviewed grant plan.
- Reset and setup links stay in the password broker flow. Never store tokens in dispatch snapshots or logs. Marketing requires verified consent and an unsubscribe path.
- Invoice, receipt, payment URL and artwork access rules remain blocked until their sources and approvals are defined.

## Rollout and rollback

1. Design approved for local MySQL.
2. Schema creation, uniqueness, tenant references and safe defaults were checked on disposable SQLite and MySQL. Manual quotation dispatch, deduplication, suppression and bounded manual requeue now have application tests. Automatic retry and crash reconciliation remain pending.
3. Six migrations were applied to local `unique_crm`; the five new tables were empty. Review the operational plan before any production application.
4. Keep all automation off initially. Publish templates explicitly and pilot one company and recipient only after approval.
5. Roll back application routing and disable new workers/rules. Retain additive tables and dispatch evidence for reconciliation; do not drop or rewrite records. Migration `down` methods refuse automatic removal. Email already accepted by SMTP cannot be recalled.

Estimated implementation: 4–7 engineering days for storage and dispatch, low confidence until MySQL concurrency and retention requirements are reviewed.
