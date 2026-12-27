# WhatsApp Development & Testing Rules

## 1. Development Rules
1. **Meta Naming & Format Compliance:**
   - `meta_template_name` MUST strictly match `/^[a-z0-9_]+$/` (lowercase alphanumeric and underscores only).
   - `meta_language` MUST strictly match `/^[a-z]{2,3}(_[A-Z]{2})?$/` (e.g., `en`, `en_US`, `hi`).
   - `meta_category` MUST be one of `UTILITY`, `MARKETING`, `AUTHENTICATION`.
2. **Ordered Parameter Discipline:**
   - Meta Cloud API rejects template payloads if parameter count does not match `{{1}}..{{N}}` in the approved template body, or if any parameter string is empty/null.
   - Always coerce/fallback missing parameter values to a non-empty safe string (e.g., `'Customer'`, `'N/A'`) before calling `Http::post`.
3. **Graceful Fallback (Never Break CRM Flows):**
   - If `wa_enabled = 0` or `wa_access_token` is missing, `WhatsappCloudService` MUST log `WhatsappMessage` with `status = 'pending'` and never crash Lead creation, Campaign runs, or Drip execution.
   - If a CRM template's `meta_status !== 'approved'`, do not dispatch it as a Meta `template`; fall back cleanly to `sendTextMessage`.
4. **Security & Secrets:**
   - Never log `wa_access_token` or `wa_app_secret` in `WhatsappMessage`, `LeadActivity`, or Laravel logs.
   - All webhook endpoints (`/webhooks/whatsapp`) MUST enforce `X-Hub-Signature-256` HMAC verification when `wa_app_secret` is configured and single-tenant `phone_number_id` lookup.
5. **100% English in Code & UI:**
   - All migrations, model attributes, validation messages, Vue labels, and tests MUST be 100% English.

## 2. Testing Rules
1. **Zero Real Meta API Calls in Tests:**
   - Every PHPUnit test MUST use `Http::fake(...)` and assert the exact outbound JSON payload (`messaging_product`, `to`, `type: 'template'`, `template.name`, `template.language.code`, `template.components`).
2. **Mandatory Coverage Cases:**
   - Happy path: `sendTemplateMessage` with `{{1}}..{{N}}` parameters sets `status = 'sent'` and `wa_message_id`.
   - Failure path: Meta `400/401` error sets `status = 'failed'` and truncates `error_message` safely.
   - Unconfigured path: `wa_enabled = 0` sets `status = 'pending'`.
   - Validation path: invalid `meta_template_name` (uppercase/spaces) returns `422`.
   - RBAC & Tenant Isolation: unauthorized role returns `403`; cross-company `lead_id` returns `404`.
3. **Live Chrome Verification Before Done:**
   - Rebuild Vite (`npm run build`), open `/masters` -> `WhatsApp Templates` and `/leads/{id}` in live Chrome, test 3-way validation + reload persistence, and clean up temporary QA data afterward.
