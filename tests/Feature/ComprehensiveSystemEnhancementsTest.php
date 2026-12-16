<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Fabric;
use App\Models\Lead;
use App\Models\LeadItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use App\Services\LeadService;
use App\Services\QuotationService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnifiedMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ComprehensiveSystemEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $user;
    protected int $statusId;
    protected int $sourceId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Unique World Pune',
            'slug' => 'unique-world-pune',
            'email' => 'contact@uniqueworld.com',
            'phone' => '9822000000',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $this->seed(RoleSeeder::class);
        $this->seed(MasterDataSeeder::class);
        $this->seed(UnifiedMasterDataSeeder::class);

        $adminRole = Role::where('name', 'super_admin')->first();

        $this->user = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Sanjay Jadhav',
            'email' => 'sanjay@uniqueworld.com',
            'password' => bcrypt('Secret@123'),
            'status' => 'active',
        ]);

        $this->statusId = DB::table('masters_lead_statuses')
            ->where('company_id', $this->company->id)
            ->value('id');

        $this->sourceId = DB::table('masters_lead_sources')
            ->where('company_id', $this->company->id)
            ->value('id');
    }

    public function test_lead_conversion_maps_gstin_address_pincode_and_designation(): void
    {
        $this->actingAs($this->user);

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'lead_code' => 'LD-ENH-001',
            'contact_name' => 'Anand Mahindra',
            'designation' => 'VP Procurement',
            'company_name' => 'Mahindra Logistics Ltd',
            'email' => 'anand@mahindra.com',
            'phone' => '9822112233',
            'address' => 'Chakan MIDC Phase II, Pune',
            'pincode' => '410501',
            'gst_number' => '27AAACM1234A1Z5',
            'status_id' => $this->statusId,
            'source_id' => $this->sourceId,
            'state_code' => '27',
        ]);

        $response = $this->post("/leads/{$lead->id}/convert");

        $response->assertRedirect();
        
        $customer = Customer::where('company_name', 'Mahindra Logistics Ltd')->first();
        $this->assertNotNull($customer);
        $this->assertEquals('27AAACM1234A1Z5', $customer->gstin);
        $this->assertEquals('Chakan MIDC Phase II, Pune', $customer->billing_address);
        $this->assertEquals('Chakan MIDC Phase II, Pune', $customer->shipping_address);
        $this->assertEquals('410501', $customer->pincode);

        // Verify contact person designation mapping
        $contact = $customer->contacts()->first();
        $this->assertNotNull($contact);
        $this->assertEquals('Anand Mahindra', $contact->name);
        $this->assertEquals('VP Procurement', $contact->designation);
    }

    public function test_lead_update_persists_fields_and_syncs_lead_items(): void
    {
        $this->actingAs($this->user);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Corporate Apparel',
            'slug' => 'corporate-apparel-' . uniqid(),
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'lead_code' => 'LD-ENH-002',
            'contact_name' => 'Rahul Sharma',
            'company_name' => 'Tata Technologies',
            'phone' => '9822445566',
            'status_id' => $this->statusId,
            'source_id' => $this->sourceId,
        ]);

        $payload = [
            'contact_name' => 'Rahul N. Sharma',
            'company_name' => 'Tata Technologies Ltd',
            'designation' => 'Head of Corporate Admin',
            'phone' => '9822445566',
            'whatsapp_number' => '9822445566',
            'email' => 'rahul.sharma@tatatech.com',
            'address' => 'Hinjawadi Phase 1, Pune',
            'pincode' => '411057',
            'gst_number' => '27AAATT9876B1Z2',
            'lead_priority' => 'hot',
            'estimated_value' => 150000,
            'requirement_description' => 'Annual Corporate Fest Welcome Kits',
            'items' => [
                [
                    'category_id' => $category->id,
                    'item_name' => '240 GSM Bio-Wash Polo T-Shirt',
                    'quantity' => 200,
                    'target_budget' => 450.00,
                    'specifications' => 'Navy blue with left-chest embroidery',
                ],
                [
                    'category_id' => $category->id,
                    'item_name' => 'Stainless Steel Insulated Sipper Bottle (750ml)',
                    'quantity' => 200,
                    'target_budget' => 300.00,
                    'specifications' => 'Matte black with laser engraving',
                ],
            ],
        ];

        $response = $this->from("/leads/{$lead->id}")->put("/leads/{$lead->id}", $payload);

        $response->assertRedirect("/leads/{$lead->id}");

        $lead->refresh();
        $this->assertEquals('Tata Technologies Ltd', $lead->company_name);
        $this->assertEquals('27AAATT9876B1Z2', $lead->gst_number);
        $this->assertEquals('hot', $lead->lead_priority);
        $this->assertEquals(150000, $lead->estimated_value);

        // Verify lead_items child table sync
        $this->assertCount(2, $lead->items);
        $this->assertDatabaseHas('lead_items', [
            'lead_id' => $lead->id,
            'item_name' => '240 GSM Bio-Wash Polo T-Shirt',
            'quantity' => 200,
            'target_budget' => 450.00,
        ]);
        $this->assertDatabaseHas('lead_items', [
            'lead_id' => $lead->id,
            'item_name' => 'Stainless Steel Insulated Sipper Bottle (750ml)',
            'quantity' => 200,
            'target_budget' => 300.00,
        ]);
    }

    public function test_product_creation_persists_uom_and_fabric_id(): void
    {
        $this->actingAs($this->user);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Apparel Category',
            'slug' => 'apparel-' . uniqid(),
            'is_active' => true,
        ]);

        $fabric = Fabric::create([
            'company_id' => $this->company->id,
            'name' => 'Super Combed Cotton 240 GSM',
            'code' => 'FAB-240-COT',
            'is_active' => true,
        ]);

        $payload = [
            'name' => 'Executive Dri-Fit Corporate Polo',
            'sku' => 'POLO-EXEC-001',
            'category_id' => $category->id,
            'fabric_id' => $fabric->id,
            'uom' => 'PCS',
            'base_cost' => 280.00,
            'selling_price' => 499.00,
            'moq' => 50,
            'hsn_code' => '6105',
            'gst_rate' => 5,
            'is_active' => true,
        ];

        $response = $this->post('/products', $payload);

        $response->assertRedirect('/products');

        $this->assertDatabaseHas('products', [
            'sku' => 'POLO-EXEC-001',
            'fabric_id' => $fabric->id,
            'uom' => 'PCS',
        ]);
    }

    public function test_quotation_creation_persists_commercial_fields_and_item_placement(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST-ENH-01',
            'company_name' => 'Bharat Forge Ltd',
            'contact_person' => 'Sunil Shinde',
            'phone' => '9822001122',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Bags Category',
            'slug' => 'bags-' . uniqid(),
            'is_active' => true,
        ]);

        $product = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $category->id,
            'name' => 'Premium Laptop Backpack',
            'slug' => 'premium-laptop-backpack-' . uniqid(),
            'sku' => 'BAG-LAP-001',
            'selling_price' => 850.00,
            'moq' => 25,
            'hsn_code' => '4202',
            'gst_rate' => 18,
            'is_active' => true,
            'uom' => 'PCS',
        ]);

        $bank = DB::table('masters_bank_accounts')->where('company_id', $this->company->id)->first();
        $mode = DB::table('masters_payment_modes')->where('company_id', $this->company->id)->first();
        $dispatch = DB::table('masters_dispatch_methods')->where('company_id', $this->company->id)->first();
        $position = DB::table('masters_print_positions')->where('company_id', $this->company->id)->first();

        $payload = [
            'customer_id' => $customer->id,
            'bank_account_id' => $bank?->id,
            'payment_mode_id' => $mode?->id,
            'dispatch_method_id' => $dispatch?->id,
            'valid_until' => now()->addDays(15)->toDateString(),
            'terms_and_conditions' => 'Standard corporate commercial terms.',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'customization_option_id' => null,
                    'print_position_id' => $position?->id,
                    'print_position_name' => $position?->name ?? 'Front Center',
                    'product_name_snapshot' => $product->name,
                    'sku_snapshot' => $product->sku,
                    'quantity' => 100,
                    'unit_price' => 850.00,
                    'discount_percent' => 5,
                    'customization_setup_cost' => 0,
                    'customization_unit_cost' => 0,
                    'hsn_code' => $product->hsn_code,
                    'gst_rate' => $product->gst_rate,
                ],
            ],
        ];

        $response = $this->post('/quotations', $payload);

        $response->assertRedirect();

        $quotation = Quotation::where('customer_id', $customer->id)->latest()->first();
        $this->assertNotNull($quotation);
        $this->assertEquals($bank?->id, $quotation->bank_account_id);
        $this->assertEquals($mode?->id, $quotation->payment_mode_id);
        $this->assertEquals($dispatch?->id, $quotation->dispatch_method_id);

        $item = $quotation->items()->first();
        $this->assertNotNull($item);
        $this->assertEquals($position?->id, $item->print_position_id);
        $this->assertEquals($position?->name ?? 'Front Center', $item->print_position_name);
    }

    public function test_quotation_pdf_generation_with_commercial_terms_and_placement(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST-PDF-01',
            'company_name' => 'Thermax Ltd Pune',
            'contact_person' => 'Pooja Patil',
            'phone' => '9822003344',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Drinkware Category',
            'slug' => 'drinkware-' . uniqid(),
            'is_active' => true,
        ]);

        $product = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $category->id,
            'name' => 'Ceramic Coffee Mug 350ml',
            'slug' => 'ceramic-coffee-mug-' . uniqid(),
            'sku' => 'MUG-CER-001',
            'selling_price' => 160.00,
            'moq' => 100,
            'hsn_code' => '6912',
            'gst_rate' => 12,
            'is_active' => true,
        ]);

        $bank = DB::table('masters_bank_accounts')->where('company_id', $this->company->id)->first();
        $position = DB::table('masters_print_positions')->where('company_id', $this->company->id)->first();

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'quotation_number' => 'QT-PDF-TEST-001',
            'customer_id' => $customer->id,
            'subtotal' => 16000,
            'discount_amount' => 0,
            'tax_amount' => 1920,
            'total_amount' => 17920,
            'valid_until' => now()->addDays(15),
            'status' => 'draft',
            'bank_account_id' => $bank?->id,
            'created_by_id' => $this->user->id,
        ]);

        $quotation->items()->create([
            'company_id' => $this->company->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'sku_snapshot' => $product->sku,
            'quantity' => 100,
            'unit_price' => 160,
            'subtotal' => 16000,
            'hsn_code' => $product->hsn_code,
            'gst_rate' => $product->gst_rate,
            'tax_rate' => 12,
            'tax_amount' => 1920,
            'total_amount' => 17920,
            'print_position_id' => $position?->id,
            'print_position_name' => $position?->name ?? 'Front Chest',
        ]);

        $service = app(QuotationService::class);
        $pdf = $service->generatePdf($quotation);
        $pdfOutput = $pdf->output();

        $this->assertNotEmpty($pdfOutput);
        $this->assertStringStartsWith('%PDF-', $pdfOutput);
    }

    public function test_quotation_create_screen_receives_inbound_lead_items(): void
    {
        $this->actingAs($this->user);

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'lead_code' => 'LD-ENH-003',
            'contact_name' => 'Vikram Kirloskar',
            'company_name' => 'Kirloskar Pneumatic Ltd',
            'phone' => '9822998877',
            'status_id' => $this->statusId,
            'source_id' => $this->sourceId,
        ]);

        LeadItem::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'item_name' => 'Executive Metal Pen with Box',
            'quantity' => 500,
            'target_budget' => 120.00,
            'specifications' => 'Laser engraving of Kirloskar logo',
        ]);

        $response = $this->get("/quotations/create?lead_id={$lead->id}");

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Quotations/Create')
            ->has('initialLead.items', 1)
            ->where('initialLead.items.0.item_name', 'Executive Metal Pen with Box')
        );
    }

    public function test_quotation_revision_preserves_commercial_terms_and_print_positions(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CU-REV-001',
            'company_name' => 'Mahindra Logistics Ltd',
            'contact_person' => 'Suresh Nair',
            'phone' => '9822112233',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Bags Category',
            'slug' => 'bags-' . uniqid(),
            'is_active' => true,
        ]);
        $product = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $category->id,
            'sku' => 'UW-REV-01',
            'name' => 'Corporate Backpack',
            'slug' => 'corporate-backpack',
            'hsn_code' => '4202',
            'gst_rate' => 18,
            'base_cost' => 500,
            'selling_price' => 850,
            'moq' => 25,
            'uom' => 'PCS',
            'is_active' => true,
        ]);

        $bank = DB::table('masters_bank_accounts')->where('company_id', $this->company->id)->first();
        $paymentMode = DB::table('masters_payment_modes')->where('company_id', $this->company->id)->first();
        $dispatch = DB::table('masters_dispatch_methods')->where('company_id', $this->company->id)->first();
        $position = DB::table('masters_print_positions')->where('company_id', $this->company->id)->first();

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'quotation_number' => 'QT-REV-TEST-001',
            'version_number' => 1,
            'acceptance_token' => 'rev-token-001',
            'is_igst' => false,
            'customer_id' => $customer->id,
            'bank_account_id' => $bank?->id,
            'payment_mode_id' => $paymentMode?->id,
            'dispatch_method_id' => $dispatch?->id,
            'internal_approval_status' => 'approved',
            'subtotal_amount' => 8500,
            'discount_amount' => 0,
            'tax_amount' => 1530,
            'total_amount' => 10030,
            'valid_until' => now()->addDays(15),
            'created_by_id' => $this->user->id,
        ]);

        $quotation->items()->create([
            'company_id' => $this->company->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'sku_snapshot' => $product->sku,
            'quantity' => 10,
            'unit_price' => 850,
            'hsn_code' => $product->hsn_code,
            'gst_rate' => 18,
            'taxable_amount' => 8500,
            'tax_amount' => 1530,
            'total_amount' => 10030,
            'print_position_id' => $position?->id,
            'print_position_name' => $position?->name ?? 'Front Pocket',
        ]);

        $service = app(QuotationService::class);
        $revision = $service->createRevision($quotation->load('items'));

        $this->assertEquals(2, $revision->version_number);
        $this->assertEquals($bank?->id, $revision->bank_account_id);
        $this->assertEquals($paymentMode?->id, $revision->payment_mode_id);
        $this->assertEquals($dispatch?->id, $revision->dispatch_method_id);
        $this->assertEquals('approved', $revision->internal_approval_status);
        $this->assertEquals($position?->name ?? 'Front Pocket', $revision->items->first()->print_position_name);
    }

    public function test_lead_merge_transfers_lead_items_and_blocks_self_merge(): void
    {
        $this->actingAs($this->user);

        $primaryLead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'lead_code' => 'LD-MERGE-001',
            'contact_name' => 'Primary Buyer',
            'phone' => '9811111111',
            'status_id' => $this->statusId,
            'source_id' => $this->sourceId,
        ]);

        $secondaryLead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'lead_code' => 'LD-MERGE-002',
            'contact_name' => 'Duplicate Buyer',
            'phone' => '9822222222',
            'status_id' => $this->statusId,
            'source_id' => $this->sourceId,
        ]);

        LeadItem::create([
            'company_id' => $this->company->id,
            'lead_id' => $secondaryLead->id,
            'item_name' => 'Ceramic Mug Set',
            'quantity' => 200,
        ]);

        // Self-merge must be rejected by validation
        $selfMergeResponse = $this->post("/leads/{$primaryLead->id}/merge", [
            'secondary_lead_id' => $primaryLead->id,
        ]);
        $selfMergeResponse->assertSessionHasErrors('secondary_lead_id');

        // Valid merge must transfer lead_items
        $mergeResponse = $this->post("/leads/{$primaryLead->id}/merge", [
            'secondary_lead_id' => $secondaryLead->id,
        ]);
        $mergeResponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lead_items', [
            'lead_id' => $primaryLead->id,
            'item_name' => 'Ceramic Mug Set',
        ]);
    }

    public function test_public_quotation_page_displays_placement_and_commercial_modes(): void
    {
        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CU-PUB-001',
            'company_name' => 'Godrej Enterprises',
            'contact_person' => 'Meera Joshi',
            'phone' => '9823001122',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Bags Category',
            'slug' => 'bags-' . uniqid(),
            'is_active' => true,
        ]);
        $product = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $category->id,
            'sku' => 'UW-PUB-01',
            'name' => 'Stainless Flask',
            'slug' => 'stainless-flask',
            'hsn_code' => '9617',
            'gst_rate' => 18,
            'base_cost' => 300,
            'selling_price' => 500,
            'moq' => 50,
            'uom' => 'PCS',
            'is_active' => true,
        ]);

        $paymentMode = DB::table('masters_payment_modes')->where('company_id', $this->company->id)->first();
        $dispatch = DB::table('masters_dispatch_methods')->where('company_id', $this->company->id)->first();

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'quotation_number' => 'QT-PUB-TEST-001',
            'version_number' => 1,
            'acceptance_token' => 'public-token-xyz-999',
            'customer_id' => $customer->id,
            'payment_mode_id' => $paymentMode?->id,
            'dispatch_method_id' => $dispatch?->id,
            'subtotal_amount' => 5000,
            'discount_amount' => 0,
            'tax_amount' => 900,
            'total_amount' => 5900,
            'valid_until' => now()->addDays(10),
            'created_by_id' => $this->user->id,
        ]);

        $quotation->items()->create([
            'company_id' => $this->company->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'sku_snapshot' => $product->sku,
            'quantity' => 10,
            'unit_price' => 500,
            'hsn_code' => $product->hsn_code,
            'gst_rate' => 18,
            'taxable_amount' => 5000,
            'tax_amount' => 900,
            'total_amount' => 5900,
            'print_position_name' => 'Center Laser Engrave',
        ]);

        $response = $this->get('/q/public-token-xyz-999');
        $response->assertStatus(200);
        $response->assertSee('Center Laser Engrave');
        if ($paymentMode) {
            $response->assertSee($paymentMode->name);
        }
        if ($dispatch) {
            $response->assertSee($dispatch->name);
        }
    }
}
