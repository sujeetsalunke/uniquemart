<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CustomizationOption;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EndToEndSalesToQuotationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected User $salesRep;

    protected User $salesManager;

    protected int $newStatusId;

    protected int $wonStatusId;

    protected int $sourceId;

    protected ProductCategory $category;

    protected CustomizationOption $embroidery;

    protected Product $poloProduct;

    protected ProductVariant $poloVariantL;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Phase 0: Company Setup & Masters
        $this->company = Company::create([
            'name' => 'Unique Gifting & Merchandising Pvt Ltd',
            'slug' => 'unique-gifting',
            'email' => 'sales@uniquegifting.com',
            'phone' => '9820098200',
            'gstin' => '27ABCDE1234F1Z5',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $this->seed(RoleSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $salesRole = Role::where('name', 'sales_executive')->first() ?? Role::where('name', 'super_admin')->first();
        $adminRole = Role::where('name', 'super_admin')->first();

        $this->salesRep = User::create([
            'company_id' => $this->company->id,
            'role_id' => $salesRole->id,
            'name' => 'Akash Patil (Sales Exec)',
            'email' => 'akash@uniquegifting.com',
            'password' => bcrypt('Secret@123'),
            'status' => 'active',
        ]);

        $this->salesManager = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Vikram Deshmukh (Sales Head)',
            'email' => 'vikram@uniquegifting.com',
            'password' => bcrypt('Secret@123'),
            'status' => 'active',
        ]);

        $this->newStatusId = DB::table('masters_lead_statuses')
            ->where('company_id', $this->company->id)
            ->where('is_won', false)
            ->where('is_lost', false)
            ->value('id');

        $this->wonStatusId = DB::table('masters_lead_statuses')
            ->where('company_id', $this->company->id)
            ->where('is_won', true)
            ->value('id');

        $this->sourceId = DB::table('masters_lead_sources')
            ->where('company_id', $this->company->id)
            ->value('id');

        // Phase 2: Catalog Setup
        $this->category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Corporate Apparel',
            'slug' => 'corporate-apparel',
            'is_active' => true,
        ]);

        $this->embroidery = CustomizationOption::create([
            'company_id' => $this->company->id,
            'name' => 'Chest Embroidery Logo',
            'type' => 'embroidery',
            'setup_cost' => 500.00,
            'unit_cost' => 40.00,
            'is_active' => true,
        ]);

        $this->poloProduct = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $this->category->id,
            'name' => 'Premium Bio-Washed Polo (240 GSM)',
            'slug' => 'premium-polo-240-gsm',
            'sku' => 'TSH-POLO-E2E',
            'hsn_code' => '6105',
            'gst_rate' => 18.00,
            'base_cost' => 180.00,
            'selling_price' => 350.00,
            'moq' => 50,
            'is_active' => true,
        ]);

        $this->poloVariantL = ProductVariant::create([
            'company_id' => $this->company->id,
            'product_id' => $this->poloProduct->id,
            'variant_sku' => 'TSH-POLO-E2E-NAVY-L',
            'size' => 'L',
            'color' => 'Navy Blue',
            'material' => '100% Combed Cotton',
            'price_modifier' => 0.00,
            'stock_quantity' => 500,
            'is_active' => true,
        ]);
    }

    public function test_complete_end_to_end_sales_to_quotation_and_conversion_journey(): void
    {
        // -------------------------------------------------------------
        // STEP 1: Inbound Lead Creation & Atomic Sequence Generation
        // -------------------------------------------------------------
        $this->actingAs($this->salesRep);

        $leadResponse = $this->post('/leads', [
            'contact_name' => 'Rohit Sharma',
            'company_name' => 'TechCorp Solutions Pvt Ltd',
            'email' => 'rohit.sharma@techcorp.in',
            'phone' => '9876543210',
            'requirement_summary' => 'Requirement for 100 Navy Blue Polo T-Shirts with embroidered company logo.',
            'estimated_value' => 45000,
            'status_id' => $this->newStatusId,
            'source_id' => $this->sourceId,
            'assigned_to_id' => $this->salesRep->id,
        ]);

        $leadResponse->assertRedirect();

        $lead = Lead::where('email', 'rohit.sharma@techcorp.in')->first();
        $this->assertNotNull($lead, 'Lead record was not created.');
        $this->assertStringStartsWith('LD/', $lead->lead_code, 'Lead atomic sequence counter was not generated.');
        $this->assertEquals('TechCorp Solutions Pvt Ltd', $lead->company_name);
        $this->assertEquals($this->company->id, $lead->company_id);

        // Verify initial activity log
        $this->assertDatabaseHas('lead_activities', [
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'activity_type' => 'lead_created',
        ]);

        // -------------------------------------------------------------
        // STEP 2: Follow-up Scheduling and Call Completion
        // -------------------------------------------------------------
        $followupResponse = $this->post("/leads/{$lead->id}/followup", [
            'scheduled_at' => now()->addHours(2)->toDateTimeString(),
            'notes' => 'Call client to verify embroidery artwork specs and sizes.',
        ]);
        $followupResponse->assertRedirect();

        $followup = LeadFollowup::where('lead_id', $lead->id)->where('outcome', 'pending')->first();
        $this->assertNotNull($followup, 'Follow-up was not scheduled.');

        // Complete follow-up call
        $completeResponse = $this->post("/followups/{$followup->id}/complete", [
            'outcome' => 'called_connected',
            'notes' => 'Client verified artwork in vector EPS format. Ready for proposal quotation.',
            'next_followup_at' => now()->addDays(2)->toDateTimeString(),
        ]);
        $completeResponse->assertRedirect();

        $followup->refresh();
        $this->assertEquals('called_connected', $followup->outcome);
        $this->assertNotNull($followup->completed_at);

        $lead->refresh();
        $this->assertNotNull($lead->last_contacted_at);

        // -------------------------------------------------------------
        // STEP 3: Generate Custom Quotation with Variant & Customization
        // -------------------------------------------------------------
        // 100 qty * 350 = 35,000 subtotal. Discount 15% (exceeds 10% threshold)
        $quotationPayload = [
            'lead_id' => $lead->id,
            'customer_id' => null,
            'valid_until' => now()->addDays(14)->toDateString(),
            'notes' => 'Bulk supply of 100 Bio-Washed Navy Blue Polo T-shirts with Chest Embroidery.',
            'terms_and_conditions' => '50% advance along with Purchase Order. Delivery within 7-10 working days.',
            'items' => [
                [
                    'product_id' => $this->poloProduct->id,
                    'variant_id' => $this->poloVariantL->id,
                    'customization_option_id' => $this->embroidery->id,
                    'product_name_snapshot' => $this->poloProduct->name,
                    'sku_snapshot' => $this->poloProduct->sku,
                    'quantity' => 100,
                    'unit_price' => 350.00,
                    'discount_percent' => 15.00, // 15% discount triggers internal approval
                    'customization_setup_cost' => 500.00, // one-time setup
                    'customization_unit_cost' => 40.00, // 40 per unit
                    'hsn_code' => '6105',
                    'gst_rate' => 18.00,
                ],
            ],
        ];

        $quotationStoreResponse = $this->post('/quotations', $quotationPayload);
        $quotationStoreResponse->assertRedirect();

        $quotation = Quotation::where('lead_id', $lead->id)->latest()->first();
        $this->assertNotNull($quotation, 'Quotation was not created for lead.');
        $this->assertStringStartsWith('QT/', $quotation->quotation_number, 'Quotation sequence number was not generated.');
        $this->assertNotNull($quotation->acceptance_token, 'Public viewing token was not generated.');

        // High discount (> 10%) should trigger pending internal approval
        $this->assertEquals('pending', $quotation->internal_approval_status, 'Quotation with 15% discount should require internal approval.');
        $this->assertFalse((bool) $quotation->is_igst, 'Intra-state Maharashtra shipping should not be IGST.');

        $firstItem = $quotation->items->first();
        $this->assertEquals(0.00, (float) $firstItem->igst_amount, 'Intra-state shipping item should have 0 IGST.');
        $this->assertGreaterThan(0.00, (float) $firstItem->cgst_amount, 'Intra-state shipping item must have CGST.');
        $this->assertGreaterThan(0.00, (float) $firstItem->sgst_amount, 'Intra-state shipping item must have SGST.');

        // -------------------------------------------------------------
        // STEP 4: Sales Manager Approves High Discount
        // -------------------------------------------------------------
        $this->actingAs($this->salesManager);

        $approveResponse = $this->post("/quotations/{$quotation->id}/approve-discount");
        $approveResponse->assertRedirect();

        $quotation->refresh();
        $this->assertEquals('approved', $quotation->internal_approval_status);
        $this->assertEquals($this->salesManager->id, $quotation->discount_approved_by_id);

        // -------------------------------------------------------------
        // STEP 5: Public Client Portal Access via /q/{token}
        // -------------------------------------------------------------
        // Access public quote link without any authenticated session
        $this->app['auth']->forgetGuards();

        $publicViewResponse = $this->get("/q/{$quotation->acceptance_token}");
        $publicViewResponse->assertStatus(200);
        $publicViewResponse->assertSee($quotation->quotation_number);
        $publicViewResponse->assertSee('TechCorp Solutions Pvt Ltd');

        $quotation->refresh();
        $this->assertNotNull($quotation->viewed_at, 'viewed_at timestamp was not updated when client visited public quote.');

        // -------------------------------------------------------------
        // STEP 6: Client Accepts Proposal Online
        // -------------------------------------------------------------
        $acceptResponse = $this->post("/q/{$quotation->acceptance_token}/accept", [
            'signatory_name' => 'Rohit Sharma (Procurement Head)',
        ]);
        $acceptResponse->assertRedirect();

        $quotation->refresh();
        $this->assertEquals('accepted', $quotation->customer_acceptance);
        $this->assertNotNull($quotation->accepted_at);

        // -------------------------------------------------------------
        // STEP 7: Official Branded PDF Stream & Download
        // -------------------------------------------------------------
        $pdfStreamResponse = $this->get("/q/{$quotation->acceptance_token}/pdf");
        $pdfStreamResponse->assertStatus(200);
        $this->assertEquals('application/pdf', $pdfStreamResponse->headers->get('content-type'));

        // -------------------------------------------------------------
        // STEP 8: Lead Status Transitions to 'Won' -> Customer Conversion
        // -------------------------------------------------------------
        $this->actingAs($this->salesRep);

        $wonResponse = $this->post("/leads/{$lead->id}/status", [
            'status_id' => $this->wonStatusId,
        ]);
        $wonResponse->assertRedirect();

        $lead->refresh();
        $this->assertNotNull($lead->won_at, 'Lead won_at timestamp was not recorded.');
        $this->assertNotNull($lead->customer_id, 'Lead was not converted to customer.');

        // Verify Customer record creation
        $customer = $lead->customer;
        $this->assertNotNull($customer, 'Converted Customer relationship is missing.');
        $this->assertStringStartsWith('CUST/', $customer->customer_code, 'Customer atomic code was not generated.');
        $this->assertEquals('TechCorp Solutions Pvt Ltd', $customer->company_name);
        $this->assertEquals($this->company->id, $customer->company_id);

        // Verify primary contact creation
        $this->assertDatabaseHas('customer_contacts', [
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'name' => 'Rohit Sharma',
            'email' => 'rohit.sharma@techcorp.in',
            'is_primary' => true,
        ]);

        // Verify Quotation has been re-linked to newly converted customer
        $quotation->refresh();
        $this->assertEquals($customer->id, $quotation->customer_id, 'Quotation was not re-linked to converted customer.');

        // Verify Lead Activity Log shows conversion
        $this->assertDatabaseHas('lead_activities', [
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'activity_type' => 'status_changed',
        ]);
    }
}
