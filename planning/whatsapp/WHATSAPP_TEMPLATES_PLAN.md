# Plan: Meta WhatsApp Cloud API Template Integration

## Approach
Extend `masters_whatsapp_templates` and `WhatsappCloudService` so CRM business-initiated messages (Lead Welcome, Follow-up Reminder, Mockup Approval, Dispatch Tracking, Drip Sequences, and Campaigns) dispatch Meta-approved templates (`type: "template"`) with ordered `{{1}}..{{N}}` body parameters instead of failing with Meta `#131047` outside the 24-hour customer service window, while preserving `sendTextMessage` for active 24-hour conversations and Click-to-Chat fallback when Cloud API is disabled.

## Scope
- **In:**
  - Migration adding Meta template metadata columns (`meta_template_name`, `meta_language`, `meta_category`, `meta_status`) to `masters_whatsapp_templates`.
  - Seeder updates mapping all 5 CRM templates (`LEAD_WELCOME`, `QUOTATION_SENT`, `FOLLOWUP_REMINDER`, `MOCKUP_APPROVAL`, `DISPATCH_LR`) + `quotation_pdf_share` (document template).
  - `WhatsappCloudService::sendTemplateMessage(...)` supporting ordered body parameters (`{{1}}..{{N}}`) + graceful error/pending logging.
  - Wiring `LeadService`, `WhatsappController::send`, `CampaignService`, and `DripSequenceService` to dispatch via `sendTemplateMessage` when a Meta template is linked and active.
  - Updating Masters UI (`Masters/Index.vue`) and `WhatsappChatPanel.vue` so admins can map `meta_template_name`, `meta_language`, and `meta_status`.
  - Comprehensive PHPUnit feature tests (`Http::fake`) + live CRM UI verification.
- **Out:**
  - No changes to the public Next.js `website/` (already uses Click-to-Chat `wa.me` links and passes `whatsapp_number` to `/api/public/website-leads`).
  - No live Meta Graph API calls during automated tests (must use `Http::fake`).

## Affected Files
1. `database/migrations/2026_12_27_000001_add_meta_fields_to_masters_whatsapp_templates.php` (New)
2. `database/seeders/UnifiedMasterDataSeeder.php` (Update 5 template rows with Meta names/languages)
3. `app/Models/WhatsappTemplate.php` (Fillable + casts)
4. `app/Http/Controllers/MasterDataController.php` (Validation & save for `meta_template_name`, `meta_language`, `meta_category`, `meta_status`)
5. `app/Services/WhatsappCloudService.php` (Add `sendTemplateMessage`, parameter builder, and 24h/template helper)
6. `app/Http/Controllers/WhatsappController.php` (Accept optional `template_code` / `template_params` in `send()`)
7. `app/Services/LeadService.php` (Use `LEAD_WELCOME` Meta template when mapped)
8. `app/Services/CampaignService.php` (Use mapped Meta template for WhatsApp campaigns)
9. `app/Services/DripSequenceService.php` (Use mapped Meta template for WhatsApp drip steps)
10. `resources/js/Pages/Masters/Index.vue` (Meta template name/language/category/status fields in WhatsApp Templates modal & table)
11. `resources/js/Components/WhatsappChatPanel.vue` (Pass `template_code` + show Meta template badge when selecting a template)
12. `tests/Feature/WhatsappTemplateIntegrationTest.php` (New feature test suite)

## Meta Business Manager Templates to Create (6 Total)

| # | CRM Code | Meta Template Name (`^[a-z0-9_]+$`) | Meta Category | Language | Header | Body Variables (`{{1}}..{{N}}`) |
|---|---|---|---|---|---|---|
| 1 | *(Quotation PDF)* | `quotation_pdf_share` | `UTILITY` | `en` | `Document (PDF)` | `{{1}}` = Quotation Number (`QT/26-27/0001`) |
| 2 | `LEAD_WELCOME` | `lead_welcome_intro` | `UTILITY` | `en` | `None` | `{{1}}` = Contact Name, `{{2}}` = Company Name |
| 3 | `QUOTATION_SENT` | `quotation_link_share` | `UTILITY` | `en` | `None` | `{{1}}` = Contact Name, `{{2}}` = Quote Code, `{{3}}` = Company Name, `{{4}}` = Grand Total, `{{5}}` = Quote Link |
| 4 | `FOLLOWUP_REMINDER` | `proposal_followup_reminder` | `UTILITY` | `en` | `None` | `{{1}}` = Contact Name, `{{2}}` = Quote Code, `{{3}}` = Company Name |
| 5 | `MOCKUP_APPROVAL` | `artwork_mockup_approval` | `UTILITY` | `en` | `None` | `{{1}}` = Contact Name, `{{2}}` = Order Code, `{{3}}` = Mockup Link |
| 6 | `DISPATCH_LR` | `order_dispatch_tracking` | `UTILITY` | `en` | `None` | `{{1}}` = Contact Name, `{{2}}` = Order Code, `{{3}}` = Box Count, `{{4}}` = Courier Name, `{{5}}` = Tracking No |
