# Micro-Level Tasks: Meta WhatsApp Template Integration (1 Task = 1 Atomic Point)

**Plan:** [WHATSAPP_TEMPLATES_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/whatsapp/WHATSAPP_TEMPLATES_PLAN.md)
**Rules:** [WHATSAPP_DEV_AND_TESTING_RULES.md](file:///Users/sujeetsalunke/Sites/unique/planning/whatsapp/WHATSAPP_DEV_AND_TESTING_RULES.md)

---

## Phase 1: Database Schema, Model & Seeder
- [x] **WA-001**: Create migration adding `meta_template_name` (nullable string 128), `meta_language` (string 16 default `'en'`), `meta_category` (string 32 default `'UTILITY'`), and `meta_status` (string 32 default `'pending'`) to `masters_whatsapp_templates`.
- [x] **WA-002**: Run `php artisan migrate` and verify new columns exist in MySQL `unique_crm`.
- [x] **WA-003**: Update `app/Models/WhatsappTemplate.php` `$fillable` and `$casts` to include all 4 Meta fields.
- [x] **WA-004**: Update `database/seeders/UnifiedMasterDataSeeder.php` so the 5 seeded CRM templates include `meta_template_name`, `meta_language`, and `meta_category`.
- [x] **WA-005**: Run `php artisan db:seed --class=UnifiedMasterDataSeeder` and verify all 5 rows in MySQL have their Meta template mappings.

## Phase 2: `WhatsappCloudService` Template Dispatch Engine
- [x] **WA-006**: Add `sendTemplateMessage(int $companyId, string $toPhone, string $templateName, string $languageCode, array $bodyParams = [], array $context = []): WhatsappMessage` to `app/Services/WhatsappCloudService.php`.
- [x] **WA-007**: Ensure `sendTemplateMessage` logs outbound `WhatsappMessage` with `message_type = 'template'`, `template_name`, rendered `body`, and `status = 'pending'|'sent'|'failed'`.
- [x] **WA-008**: Ensure `sendTemplateMessage` formats Meta Graph API `components` with `type: 'body'` and `parameters` (`[['type' => 'text', 'text' => ...]]`) only when `$bodyParams` is non-empty.
- [x] **WA-009**: Add `buildTemplateParameters(WhatsappTemplate $template, array $variables): array` to map `available_variables` in exact `{{1}}..{{N}}` order with non-empty safe string fallbacks.
- [x] **WA-010**: Add `resolveTemplateForCode(int $companyId, string $code): ?WhatsappTemplate` returning the active template only when `meta_template_name` is non-empty and `meta_status === 'approved'`.
- [x] **WA-011**: Add human-readable Meta error mapping in `dispatchMessage` (e.g. `#131047` -> `"24h window expired: use an approved Meta Template"`).
- [x] **WA-012**: Preserve existing `sendTextMessage` and `sendQuotationTemplate` behavior with zero regression.

## Phase 3: Controllers & Automation Services Wiring
- [x] **WA-013**: Update `app/Http/Controllers/MasterDataController.php` validation (`meta_template_name` regex `/^[a-z0-9_]+$/`, `meta_language` regex `/^[a-z]{2,3}(_[A-Z]{2})?$/`, `meta_category` `in:UTILITY,MARKETING,AUTHENTICATION`, `meta_status` `in:pending,approved,rejected`) for `whatsapp_templates` store/update.
- [x] **WA-014**: Update `app/Http/Controllers/MarketingCampaignController.php` `index()` query to select `meta_template_name`, `meta_language`, `meta_category`, and `meta_status`.
- [x] **WA-015**: Update `app/Http/Controllers/WhatsappController.php` `send()` to accept optional `template_code` and `template_params` and route via `sendTemplateMessage` when an approved Meta template is linked, falling back to `sendTextMessage` otherwise.
- [x] **WA-016**: Update `app/Services/LeadService.php` inbound welcome dispatch to use `LEAD_WELCOME` via `sendTemplateMessage` when approved, falling back to `sendTextMessage` if `pending`.
- [x] **WA-017**: Update `app/Services/CampaignService.php` WhatsApp dispatch loop to load the campaign's `WhatsappTemplate` (`whatsapp_template_id`) and dispatch via `sendTemplateMessage` when approved, falling back to `sendTextMessage` otherwise.
- [x] **WA-018**: Update `app/Services/DripSequenceService.php` WhatsApp step execution to use mapped Meta template when approved, falling back to `sendTextMessage` otherwise.

## Phase 4: CRM UI (Masters, Chat Panel, Followups & Marketing)
- [x] **WA-019**: Update `resources/js/Pages/Masters/Index.vue` WhatsApp Templates table to display `Meta Template Name`, `Category`, `Language`, and `Meta Status` badge (`Pending` / `Approved` / `Rejected`).
- [x] **WA-020**: Update `resources/js/Pages/Masters/Index.vue` Add/Edit WhatsApp Template modal with inputs for `meta_template_name`, `meta_language`, `meta_category`, and `meta_status`.
- [x] **WA-021**: Update `resources/js/Components/WhatsappChatPanel.vue` to send `template_code` + `template_params` and display a `Meta Approved Template` vs `24h Session Text` badge when a template is selected.
- [x] **WA-024**: Run `npm run build` (Laravel Vite) and verify 0 build errors.

## Phase 5: Automated & Live Verification + Cleanup
- [x] **WA-025**–**WA-033**: `tests/Feature/WhatsappTemplateIntegrationTest.php` + full `php artisan test` (**218/218 PASS**, 1826 assertions).
- [x] **WA-034**: Devanagari scan (`0` files).
- [x] **WA-035**: Verified live Chrome UI on `/masters` -> `WhatsApp Templates` (3-way validation + reload persistence PASS).
- [x] **WA-036**: Verified live Chrome UI on `/leads/1` `WhatsappChatPanel` (`Meta Template: qa_wa_test` badge + message send + reload persistence PASS, `0` console errors).
- [x] **WA-037**: Cleaned up temporary QA records (`masters_whatsapp_templates = 5`, `qa_templates = 0`, `qa_messages = 0`).
- [ ] **WA-038**: Update `planning/TASKS.md` and `planning/PROGRESS.md` with completed WhatsApp Template Integration summary.
