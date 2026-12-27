<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UnifiedMasterDataSeeder extends Seeder
{
    /**
     * Seed comprehensive master data across all 8 business pillars.
     */
    public function run(): void
    {
        $companies = Company::all();
        if ($companies->isEmpty()) {
            return;
        }

        foreach ($companies as $company) {
            $companyId = $company->id;

            // 1. Industries Master
            $industries = [
                ['name' => 'School & Education', 'slug' => 'school-education', 'icon' => 'GraduationCap', 'sort_order' => 1],
                ['name' => 'Hospitals & Healthcare', 'slug' => 'hospitals-healthcare', 'icon' => 'Hospital', 'sort_order' => 2],
                ['name' => 'Manufacturing & Factories', 'slug' => 'manufacturing-factories', 'icon' => 'Factory', 'sort_order' => 3],
                ['name' => 'Hotels & Hospitality', 'slug' => 'hotels-hospitality', 'icon' => 'Utensils', 'sort_order' => 4],
                ['name' => 'Corporate Offices & IT', 'slug' => 'corporate-offices-it', 'icon' => 'Building2', 'sort_order' => 5],
                ['name' => 'Government & PSU', 'slug' => 'government-psu', 'icon' => 'Landmark', 'sort_order' => 6],
                ['name' => 'Retail & Showrooms', 'slug' => 'retail-showrooms', 'icon' => 'Store', 'sort_order' => 7],
                ['name' => 'Security Agencies', 'slug' => 'security-agencies', 'icon' => 'Shield', 'sort_order' => 8],
                ['name' => 'Dealers & Resellers', 'slug' => 'dealers-resellers', 'icon' => 'Users', 'sort_order' => 9],
                ['name' => 'Others', 'slug' => 'others', 'icon' => 'HelpCircle', 'sort_order' => 10],
            ];
            foreach ($industries as $ind) {
                DB::table('masters_industries')->updateOrInsert(
                    ['company_id' => $companyId, 'slug' => $ind['slug']],
                    array_merge($ind, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 2. Fabrics Master
            $fabrics = [
                ['name' => '100% Super Combed Cotton', 'gsm' => '180 GSM', 'composition' => '100% Cotton Bio-Washed', 'suitable_for' => 'Round Neck Promotional T-Shirts'],
                ['name' => '100% Super Combed Bio-Wash', 'gsm' => '220 GSM', 'composition' => '100% Combed Cotton', 'suitable_for' => 'Premium Corporate Polo T-Shirts'],
                ['name' => 'Heavyweight Cotton Matty', 'gsm' => '240 GSM', 'composition' => '100% Honeycomb Knit Cotton', 'suitable_for' => 'Executive Collared Polo T-Shirts'],
                ['name' => 'Poly-Cotton Honeycomb (PC 65/35)', 'gsm' => '220 GSM', 'composition' => '65% Cotton 35% Polyester', 'suitable_for' => 'Durable Factory & Industrial Staff Uniforms'],
                ['name' => 'Dri-Fit Interlock Polyester', 'gsm' => '160 GSM', 'composition' => '100% Micro Polyester Quick-Dry', 'suitable_for' => 'Marathon, Sports & Gym Jersey Merchandise'],
                ['name' => 'Oxford Structured Weave', 'gsm' => '160 GSM', 'composition' => '100% Cotton Yarn Dyed', 'suitable_for' => 'Corporate Formal Uniform Shirts'],
                ['name' => 'Poly-Viscose Suiting', 'gsm' => '280 GSM', 'composition' => '65% Polyester 35% Viscose', 'suitable_for' => 'Formal Uniform Trousers, Blazers & Aprons'],
            ];
            foreach ($fabrics as $fab) {
                DB::table('masters_fabrics')->updateOrInsert(
                    ['company_id' => $companyId, 'name' => $fab['name']],
                    array_merge($fab, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 3. Sizes Master
            $sizes = [
                ['category_type' => 'apparel_adult', 'code' => 'XS', 'name' => 'Extra Small (36 Chest)', 'chest_size_inches' => 36.0, 'sort_order' => 1],
                ['category_type' => 'apparel_adult', 'code' => 'S', 'name' => 'Small (38 Chest)', 'chest_size_inches' => 38.0, 'sort_order' => 2],
                ['category_type' => 'apparel_adult', 'code' => 'M', 'name' => 'Medium (40 Chest)', 'chest_size_inches' => 40.0, 'sort_order' => 3],
                ['category_type' => 'apparel_adult', 'code' => 'L', 'name' => 'Large (42 Chest)', 'chest_size_inches' => 42.0, 'sort_order' => 4],
                ['category_type' => 'apparel_adult', 'code' => 'XL', 'name' => 'Extra Large (44 Chest)', 'chest_size_inches' => 44.0, 'sort_order' => 5],
                ['category_type' => 'apparel_adult', 'code' => '2XL', 'name' => 'Double XL (46 Chest)', 'chest_size_inches' => 46.0, 'sort_order' => 6],
                ['category_type' => 'apparel_adult', 'code' => '3XL', 'name' => 'Triple XL (48 Chest)', 'chest_size_inches' => 48.0, 'sort_order' => 7],
                ['category_type' => 'apparel_adult', 'code' => '4XL', 'name' => '4XL (50 Chest)', 'chest_size_inches' => 50.0, 'sort_order' => 8],
                ['category_type' => 'free_size', 'code' => 'FREE', 'name' => 'Standard Free Size', 'chest_size_inches' => null, 'sort_order' => 9],
                ['category_type' => 'apparel_kids', 'code' => 'K-24', 'name' => 'Kids 24 (Age 3-4)', 'chest_size_inches' => 24.0, 'sort_order' => 10],
                ['category_type' => 'apparel_kids', 'code' => 'K-26', 'name' => 'Kids 26 (Age 5-6)', 'chest_size_inches' => 26.0, 'sort_order' => 11],
                ['category_type' => 'apparel_kids', 'code' => 'K-28', 'name' => 'Kids 28 (Age 7-8)', 'chest_size_inches' => 28.0, 'sort_order' => 12],
                ['category_type' => 'apparel_kids', 'code' => 'K-30', 'name' => 'Kids 30 (Age 9-10)', 'chest_size_inches' => 30.0, 'sort_order' => 13],
                ['category_type' => 'apparel_kids', 'code' => 'K-32', 'name' => 'Kids 32 (Age 11-12)', 'chest_size_inches' => 32.0, 'sort_order' => 14],
            ];
            foreach ($sizes as $s) {
                DB::table('masters_sizes')->updateOrInsert(
                    ['company_id' => $companyId, 'category_type' => $s['category_type'], 'code' => $s['code']],
                    array_merge($s, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 4. Colors Master
            $colors = [
                ['name' => 'Navy Blue', 'hex_code' => '#001F3F'],
                ['name' => 'Royal Blue', 'hex_code' => '#0284C7'],
                ['name' => 'Jet Black', 'hex_code' => '#0A0A0A'],
                ['name' => 'Crisp White', 'hex_code' => '#FFFFFF'],
                ['name' => 'Crimson Red', 'hex_code' => '#DC2626'],
                ['name' => 'Charcoal Grey', 'hex_code' => '#334155'],
                ['name' => 'Maroon', 'hex_code' => '#800000'],
                ['name' => 'Forest Green', 'hex_code' => '#16A34A'],
                ['name' => 'Golden Yellow', 'hex_code' => '#F59E0B'],
                ['name' => 'Sky Blue', 'hex_code' => '#38BDF8'],
                ['name' => 'Bottle Green', 'hex_code' => '#064E3B'],
            ];
            foreach ($colors as $c) {
                DB::table('masters_colors')->updateOrInsert(
                    ['company_id' => $companyId, 'name' => $c['name']],
                    array_merge($c, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 5. Units of Measurement (UOM) Master
            $uoms = [
                ['code' => 'PCS', 'name' => 'Pieces', 'is_fractional' => false],
                ['code' => 'SET', 'name' => 'Sets', 'is_fractional' => false],
                ['code' => 'BOX', 'name' => 'Boxes', 'is_fractional' => false],
                ['code' => 'PAIR', 'name' => 'Pairs', 'is_fractional' => false],
                ['code' => 'MTR', 'name' => 'Meters', 'is_fractional' => true],
            ];
            foreach ($uoms as $u) {
                DB::table('masters_uoms')->updateOrInsert(
                    ['company_id' => $companyId, 'code' => $u['code']],
                    array_merge($u, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 6. Print / Customization Positions Master
            $positions = [
                ['applicable_category' => 'apparel', 'code' => 'POS_LEFT_CHEST', 'name' => 'Left Chest (3.5 inch)', 'max_print_width_cm' => 9.0, 'max_print_height_cm' => 9.0, 'sort_order' => 1],
                ['applicable_category' => 'apparel', 'code' => 'POS_RIGHT_CHEST', 'name' => 'Right Chest (3.5 inch)', 'max_print_width_cm' => 9.0, 'max_print_height_cm' => 9.0, 'sort_order' => 2],
                ['applicable_category' => 'apparel', 'code' => 'POS_BACK_CENTER', 'name' => 'Back Center (A4 / A3)', 'max_print_width_cm' => 28.0, 'max_print_height_cm' => 35.0, 'sort_order' => 3],
                ['applicable_category' => 'apparel', 'code' => 'POS_BACK_NECK', 'name' => 'Back Neck (Small 2.5 inch)', 'max_print_width_cm' => 7.0, 'max_print_height_cm' => 5.0, 'sort_order' => 4],
                ['applicable_category' => 'apparel', 'code' => 'POS_LEFT_SLEEVE', 'name' => 'Left Sleeve Badge', 'max_print_width_cm' => 8.0, 'max_print_height_cm' => 8.0, 'sort_order' => 5],
                ['applicable_category' => 'apparel', 'code' => 'POS_RIGHT_SLEEVE', 'name' => 'Right Sleeve Badge', 'max_print_width_cm' => 8.0, 'max_print_height_cm' => 8.0, 'sort_order' => 6],
                ['applicable_category' => 'apparel', 'code' => 'POS_COLLAR_TIP', 'name' => 'Collar Tip Embroidery', 'max_print_width_cm' => 5.0, 'max_print_height_cm' => 3.0, 'sort_order' => 7],
                ['applicable_category' => 'apparel', 'code' => 'POS_CAP_FRONT', 'name' => 'Cap Front Center', 'max_print_width_cm' => 11.0, 'max_print_height_cm' => 6.0, 'sort_order' => 8],
                ['applicable_category' => 'drinkware', 'code' => 'POS_BOTTLE_LASER', 'name' => 'Bottle Front Laser / Screen', 'max_print_width_cm' => 5.0, 'max_print_height_cm' => 12.0, 'sort_order' => 9],
                ['applicable_category' => 'stationery', 'code' => 'POS_DIARY_EMBOSS', 'name' => 'Diary Front Cover Blind Deboss', 'max_print_width_cm' => 10.0, 'max_print_height_cm' => 6.0, 'sort_order' => 10],
            ];
            foreach ($positions as $p) {
                DB::table('masters_print_positions')->updateOrInsert(
                    ['company_id' => $companyId, 'code' => $p['code']],
                    array_merge($p, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 7. Manufacturing Production Stages Master
            $stages = [
                ['stage_code' => 'ARTWORK_APPROVAL', 'name' => '1. Artwork & Mockup Approval', 'sort_order' => 1, 'color_tag' => 'blue', 'is_mandatory' => true],
                ['stage_code' => 'FABRIC_SOURCING', 'name' => '2. Raw Fabric & Blank Sourcing', 'sort_order' => 2, 'color_tag' => 'indigo', 'is_mandatory' => true],
                ['stage_code' => 'CUTTING', 'name' => '3. Pattern & Fabric Cutting', 'sort_order' => 3, 'color_tag' => 'purple', 'is_mandatory' => false],
                ['stage_code' => 'PRINTING', 'name' => '4. Screen Printing / Heat Transfer', 'sort_order' => 4, 'color_tag' => 'amber', 'is_mandatory' => false],
                ['stage_code' => 'EMBROIDERY', 'name' => '5. Computerized Logo Embroidery', 'sort_order' => 5, 'color_tag' => 'rose', 'is_mandatory' => false],
                ['stage_code' => 'STITCHING', 'name' => '6. Stitching & Garment Assembly', 'sort_order' => 6, 'color_tag' => 'cyan', 'is_mandatory' => false],
                ['stage_code' => 'QUALITY_CHECK', 'name' => '7. Quality Inspection (QC) & Trimming', 'sort_order' => 7, 'color_tag' => 'teal', 'is_mandatory' => true],
                ['stage_code' => 'PACKAGING', 'name' => '8. Polybag & Master Carton Packing', 'sort_order' => 8, 'color_tag' => 'emerald', 'is_mandatory' => true],
                ['stage_code' => 'READY_TO_DISPATCH', 'name' => '9. Ready for Logistics Dispatch', 'sort_order' => 9, 'color_tag' => 'emerald', 'is_mandatory' => true],
            ];
            foreach ($stages as $stg) {
                DB::table('masters_production_stages')->updateOrInsert(
                    ['company_id' => $companyId, 'stage_code' => $stg['stage_code']],
                    array_merge($stg, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 8. Sample Lifecycle Statuses Master
            $sampleStatuses = [
                ['name' => 'Sample Requested', 'sort_order' => 1, 'color_tag' => 'slate'],
                ['name' => 'Sample in Preparation', 'sort_order' => 2, 'color_tag' => 'sky'],
                ['name' => 'Sample Dispatched', 'sort_order' => 3, 'color_tag' => 'indigo'],
                ['name' => 'Sample Delivered to Client', 'sort_order' => 4, 'color_tag' => 'amber'],
                ['name' => 'Sample Approved by Client ✓', 'sort_order' => 5, 'color_tag' => 'emerald'],
                ['name' => 'Sample Revision / Redo Required', 'sort_order' => 6, 'color_tag' => 'rose'],
                ['name' => 'Sample Returned to Office', 'sort_order' => 7, 'color_tag' => 'purple'],
            ];
            foreach ($sampleStatuses as $ss) {
                DB::table('masters_sample_statuses')->updateOrInsert(
                    ['company_id' => $companyId, 'name' => $ss['name']],
                    array_merge($ss, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 9. Vendors & Job-Workers Master
            $vendors = [
                [
                    'vendor_code' => 'VND/001',
                    'name' => 'Om Screen Art Printers',
                    'service_type' => 'screen_printing',
                    'contact_person' => 'Ganesh Shinde',
                    'phone' => '9822100001',
                    'email' => 'omscreenart@gmail.com',
                    'gstin' => '27AAAFO1234F1Z1',
                    'city' => 'Pune',
                    'address' => 'Gala 12, MIDC Bhosari, Pune',
                    'payment_terms_days' => 15,
                ],
                [
                    'vendor_code' => 'VND/002',
                    'name' => 'Rajesh Computer Embroidery Works',
                    'service_type' => 'embroidery',
                    'contact_person' => 'Rajesh More',
                    'phone' => '9822100002',
                    'email' => 'rajeshembroidery@gmail.com',
                    'gstin' => '27AAAFR5678F1Z2',
                    'city' => 'Pune',
                    'address' => 'Plot 45, Sector 10, PCMC, Pune',
                    'payment_terms_days' => 15,
                ],
                [
                    'vendor_code' => 'VND/003',
                    'name' => 'Tirupati Cotton Textile Mills',
                    'service_type' => 'fabric_supplier',
                    'contact_person' => 'Sunil Agarwal',
                    'phone' => '9822100003',
                    'email' => 'sales@tirupaticotton.com',
                    'gstin' => '24AAACT9999F1Z3',
                    'city' => 'Surat',
                    'address' => 'Ring Road Textile Market, Surat',
                    'payment_terms_days' => 30,
                ],
                [
                    'vendor_code' => 'VND/004',
                    'name' => 'Maharashtra Corrugated Packaging',
                    'service_type' => 'packaging_supplier',
                    'contact_person' => 'Pramod Kulkarni',
                    'phone' => '9822100004',
                    'email' => 'boxes@mahapack.com',
                    'gstin' => '27AAAFM4444F1Z4',
                    'city' => 'Pune',
                    'address' => 'Chakan MIDC Phase 2, Pune',
                    'payment_terms_days' => 15,
                ],
            ];
            foreach ($vendors as $v) {
                DB::table('masters_vendors')->updateOrInsert(
                    ['company_id' => $companyId, 'vendor_code' => $v['vendor_code']],
                    array_merge($v, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 10. Warehouses Master
            $warehouses = [
                ['name' => 'Main Bhosari Warehouse', 'code' => 'WH-MAIN', 'city' => 'Pune', 'address' => 'Plot 45, MIDC Bhosari, Pune', 'is_default' => true],
                ['name' => 'Corporate Sample Display Room', 'code' => 'WH-SAMPLE', 'city' => 'Pune', 'address' => 'Office Suite 302, Unique World, Pune', 'is_default' => false],
                ['name' => 'Shop Floor WIP Area', 'code' => 'WH-FLOOR', 'city' => 'Pune', 'address' => 'Shop Floor Section B, Bhosari, Pune', 'is_default' => false],
            ];
            foreach ($warehouses as $wh) {
                DB::table('masters_warehouses')->updateOrInsert(
                    ['company_id' => $companyId, 'code' => $wh['code']],
                    array_merge($wh, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 11. Packaging Types Master
            $packaging = [
                ['name' => 'Individual Clear Polybag', 'cost_per_unit' => 2.50],
                ['name' => 'Master Corrugated Carton (50 Pcs)', 'cost_per_unit' => 65.00],
                ['name' => 'Heavy 7-Ply Export Box (100 Pcs)', 'cost_per_unit' => 120.00],
                ['name' => 'Premium Rigid Gift Box with Foam Cutout', 'cost_per_unit' => 85.00],
            ];
            foreach ($packaging as $pkg) {
                DB::table('masters_packaging_types')->updateOrInsert(
                    ['company_id' => $companyId, 'name' => $pkg['name']],
                    array_merge($pkg, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 12. HSN & GST Tax Slabs Master
            $taxSlabs = [
                ['hsn_code' => '6105', 'description' => "Men's Knitted Polo Shirts & Uniforms", 'gst_rate' => 18.00, 'cgst_rate' => 9.00, 'sgst_rate' => 9.00, 'igst_rate' => 18.00],
                ['hsn_code' => '6109', 'description' => "Cotton T-Shirts & Singlets (< ₹1000)", 'gst_rate' => 5.00, 'cgst_rate' => 2.50, 'sgst_rate' => 2.50, 'igst_rate' => 5.00],
                ['hsn_code' => '4202', 'description' => "Promotional Laptop Bags, Backpacks & Duffel Bags", 'gst_rate' => 18.00, 'cgst_rate' => 9.00, 'sgst_rate' => 9.00, 'igst_rate' => 18.00],
                ['hsn_code' => '4820', 'description' => "Executive Corporate Diaries, Planners & Notebooks", 'gst_rate' => 12.00, 'cgst_rate' => 6.00, 'sgst_rate' => 6.00, 'igst_rate' => 12.00],
                ['hsn_code' => '6505', 'description' => "Customized Caps & Promotional Headgear", 'gst_rate' => 12.00, 'cgst_rate' => 6.00, 'sgst_rate' => 6.00, 'igst_rate' => 12.00],
                ['hsn_code' => '9617', 'description' => "Vacuum Insulated Flasks, Bottles & Sippers", 'gst_rate' => 18.00, 'cgst_rate' => 9.00, 'sgst_rate' => 9.00, 'igst_rate' => 18.00],
                ['hsn_code' => '9988', 'description' => "Manufacturing Printing & Embroidery Job-Work Services", 'gst_rate' => 18.00, 'cgst_rate' => 9.00, 'sgst_rate' => 9.00, 'igst_rate' => 18.00],
            ];
            foreach ($taxSlabs as $tx) {
                DB::table('masters_tax_slabs')->updateOrInsert(
                    ['company_id' => $companyId, 'hsn_code' => $tx['hsn_code']],
                    array_merge($tx, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 13. Company Bank Accounts Master
            $bankAccounts = [
                [
                    'account_title' => 'HDFC Bank Current Account (Primary)',
                    'bank_name' => 'HDFC Bank Ltd.',
                    'account_holder_name' => $company->name,
                    'account_number' => '50200012345678',
                    'ifsc_code' => 'HDFC0000123',
                    'branch_name' => 'Bhosari MIDC Industrial Branch, Pune',
                    'upi_id' => 'uniqueworld@hdfcbank',
                    'qr_code_image_path' => null,
                    'is_primary' => true,
                ],
                [
                    'account_title' => 'ICICI Bank Current Account (Secondary)',
                    'bank_name' => 'ICICI Bank Ltd.',
                    'account_holder_name' => $company->name,
                    'account_number' => '001205009876',
                    'ifsc_code' => 'ICIC0000012',
                    'branch_name' => 'Chinchwad Station Branch, Pune',
                    'upi_id' => 'uniqueworld@icici',
                    'qr_code_image_path' => null,
                    'is_primary' => false,
                ],
            ];
            foreach ($bankAccounts as $ba) {
                DB::table('masters_bank_accounts')->updateOrInsert(
                    ['company_id' => $companyId, 'account_number' => $ba['account_number']],
                    array_merge($ba, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 14. WhatsApp Message Templates Master
            $waTemplates = [
                [
                    'code' => 'LEAD_WELCOME',
                    'title' => 'Inbound Lead Welcome & Introduction',
                    'meta_template_name' => 'lead_welcome_intro',
                    'meta_language' => 'en',
                    'meta_category' => 'UTILITY',
                    'template_body' => "Hello {contact_name}, greetings from Unique World! We received your corporate merchandise inquiry for {company_name}. Our merchandising team is reviewing your requirement and will share catalog mockups and pricing shortly.",
                    'available_variables' => json_encode(['{contact_name}', '{company_name}']),
                ],
                [
                    'code' => 'QUOTATION_SENT',
                    'title' => 'Quotation Sent with Online Approval Link',
                    'meta_template_name' => 'quotation_link_share',
                    'meta_language' => 'en',
                    'meta_category' => 'UTILITY',
                    'template_body' => "Dear {contact_name}, we have generated quotation #{quote_code} for {company_name} totaling ₹{grand_total}. You can review the complete specifications and approve online here: {quote_link}. Valid for 15 days.",
                    'available_variables' => json_encode(['{contact_name}', '{quote_code}', '{company_name}', '{grand_total}', '{quote_link}']),
                ],
                [
                    'code' => 'FOLLOWUP_REMINDER',
                    'title' => 'Gentle Follow-up for Active Proposal',
                    'meta_template_name' => 'proposal_followup_reminder',
                    'meta_language' => 'en',
                    'meta_category' => 'UTILITY',
                    'template_body' => "Hi {contact_name}, following up regarding proposal #{quote_code} sent to {company_name}. Please let us know if you need physical fabric samples or quantity adjustments before we finalize production capacity for this month.",
                    'available_variables' => json_encode(['{contact_name}', '{quote_code}', '{company_name}']),
                ],
                [
                    'code' => 'MOCKUP_APPROVAL',
                    'title' => 'Digital Artwork & Logo Mockup Sign-off',
                    'meta_template_name' => 'artwork_mockup_approval',
                    'meta_language' => 'en',
                    'meta_category' => 'UTILITY',
                    'template_body' => "Hello {contact_name}, your branding mockup for order #{order_code} is ready. Please inspect the logo placement, sizing, and colors here: {mockup_link}. Once approved, we will initiate bulk printing.",
                    'available_variables' => json_encode(['{contact_name}', '{order_code}', '{mockup_link}']),
                ],
                [
                    'code' => 'DISPATCH_LR',
                    'title' => 'Order Consignment Dispatched with Tracking',
                    'meta_template_name' => 'order_dispatch_tracking',
                    'meta_language' => 'en',
                    'meta_category' => 'UTILITY',
                    'template_body' => "Dear {contact_name}, your order #{order_code} ({box_count} boxes) has been dispatched via {courier_name}. Tracking / LR Number: {tracking_no}. Estimated delivery in 2-3 business days. Thank you for partnering with Unique World!",
                    'available_variables' => json_encode(['{contact_name}', '{order_code}', '{box_count}', '{courier_name}', '{tracking_no}']),
                ],
            ];
            foreach ($waTemplates as $wt) {
                DB::table('masters_whatsapp_templates')->updateOrInsert(
                    ['company_id' => $companyId, 'code' => $wt['code']],
                    array_merge($wt, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }

            // 15. Terms & Conditions Presets Master
            $terms = [
                [
                    'title' => 'Standard Custom Apparel Terms (T-Shirts & Uniforms)',
                    'terms_content' => "1. 50% Advance with Purchase Order, 50% before dispatch.\n2. Delivery within 10-12 business days from digital artwork & physical sample approval.\n3. Screen printing / Embroidery shade tolerance within +-5%.\n4. Sizing measurement tolerance within industry standard +-0.5 inches.\n5. Quotation valid for 15 days.",
                    'is_default' => true,
                ],
                [
                    'title' => 'Ready Stock Corporate Gifting Terms (Bottles/Diaries/Bags)',
                    'terms_content' => "1. 100% payment before shipment.\n2. Delivery within 3-5 business days upon payment clearance.\n3. Goods once sold can only be replaced in case of verified manufacturing transit defects reported within 48 hours of delivery.\n4. Quotation valid for 7 days.",
                    'is_default' => false,
                ],
                [
                    'title' => 'Institutional & Government Tender Terms',
                    'terms_content' => "1. 30 days credit terms from date of verified physical delivery and inspection certificate.\n2. GST compliant tax invoice, e-way bill, and delivery challan mandatory.\n3. Late delivery penalty of 0.5% per week up to a maximum ceiling of 5%.\n4. Quotation valid for 60 days.",
                    'is_default' => false,
                ],
            ];
            foreach ($terms as $t) {
                DB::table('masters_terms_presets')->updateOrInsert(
                    ['company_id' => $companyId, 'title' => $t['title']],
                    array_merge($t, ['company_id' => $companyId, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()])
                );
            }
        }
    }
}
