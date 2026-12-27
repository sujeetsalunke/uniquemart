<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Lead;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LeadManagementB2BTest extends TestCase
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

        $role = Role::where('name', 'super_admin')->first();

        $this->user = User::create([
            'company_id' => $this->company->id,
            'role_id' => $role->id,
            'name' => 'Amit Kulkarni',
            'email' => 'amit@uniqueworld.com',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);

        $this->statusId = DB::table('masters_lead_statuses')
            ->where('company_id', $this->company->id)
            ->value('id');

        $this->sourceId = DB::table('masters_lead_sources')
            ->where('company_id', $this->company->id)
            ->value('id');
    }

    public function test_can_create_lead_with_all_b2b_merchandise_fields(): void
    {
        $this->actingAs($this->user);

        $payload = [
            'contact_name' => 'Rajesh Sharma',
            'designation' => 'Senior Procurement Manager',
            'company_name' => 'Cummins India Ltd',
            'phone' => '9822012345',
            'alternate_phone' => '020-25412345',
            'whatsapp_number' => '9822012345',
            'email' => 'rajesh.sharma@cummins.com',
            'gst_number' => '27AABCU9603R1ZX',
            'address' => 'Plot 45, MIDC Bhosari',
            'city' => 'Pune',
            'state_code' => '27',
            'pincode' => '411026',
            'industry' => 'Factory',
            'product_category_inquiry' => 'Corporate T-Shirts',
            'moq' => 250,
            'requirement_description' => '220 GSM bio-wash navy blue polo t-shirts with corporate logo embroidery.',
            'estimated_value' => 87500.00,
            'lead_priority' => 'hot',
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'is_existing_customer' => true,
        ];

        $response = $this->post('/leads', $payload);
        $response->assertSessionHas('success');

        $lead = Lead::where('company_id', $this->company->id)->where('contact_name', 'Rajesh Sharma')->first();
        $this->assertNotNull($lead);
        $this->assertEquals('Senior Procurement Manager', $lead->designation);
        $this->assertEquals('Cummins India Ltd', $lead->company_name);
        $this->assertEquals('Factory', $lead->industry);
        $this->assertEquals('Corporate T-Shirts', $lead->product_category_inquiry);
        $this->assertEquals(250, $lead->moq);
        $this->assertEquals('hot', $lead->lead_priority);
        $this->assertEquals('urgent', $lead->priority);
        $this->assertTrue($lead->is_existing_customer);
        $this->assertEquals('27AABCU9603R1ZX', $lead->gst_number);
    }

    public function test_whatsapp_number_defaults_to_primary_phone_if_empty(): void
    {
        $this->actingAs($this->user);

        $payload = [
            'contact_name' => 'Sanjay Jadhav',
            'phone' => '9888877777',
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
        ];

        $response = $this->post('/leads', $payload);
        $response->assertSessionHas('success');

        $lead = Lead::where('company_id', $this->company->id)->where('contact_name', 'Sanjay Jadhav')->first();
        $this->assertNotNull($lead);
        $this->assertEquals('9888877777', $lead->whatsapp_number);
    }

    public function test_quotation_create_route_returns_initial_lead_bridge(): void
    {
        $this->actingAs($this->user);

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'lead_code' => 'LD/26-27/0099',
            'contact_name' => 'Vikas Patel',
            'company_name' => 'Patel Engineering',
            'phone' => '9822334455',
            'product_category_inquiry' => 'Safety Jackets',
            'moq' => 100,
            'requirement_description' => 'High visibility neon orange reflective jackets with screen print.',
            'state_code' => '27',
        ]);

        $response = $this->get('/quotations/create?lead_id=' . $lead->id);
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Quotations/Create')
            ->has('initialLead')
            ->where('initialLead.id', $lead->id)
            ->where('initialLead.lead_code', 'LD/26-27/0099')
            ->where('initialLead.product_category_inquiry', 'Safety Jackets')
        );
    }

    public function test_lead_priority_validation_rejects_invalid_values(): void
    {
        $this->actingAs($this->user);

        $payload = [
            'contact_name' => 'Invalid Priority Test',
            'phone' => '9999999999',
            'lead_priority' => 'ultra_urgent', // Not in hot,warm,cold
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
        ];

        $response = $this->post('/leads', $payload);
        $response->assertSessionHasErrors('lead_priority');
    }

    public function test_lead_show_includes_quotations_and_quick_status_update_and_soft_delete(): void
    {
        $this->actingAs($this->user);

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'lead_code' => 'LD/26-27/0150',
            'contact_name' => 'Prakash Deshmukh',
            'company_name' => 'Deshmukh Textiles',
            'phone' => '9822001100',
        ]);

        \App\Models\Quotation::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'created_by_id' => $this->user->id,
            'quotation_number' => 'QT/26-27/0150',
            'version_number' => 1,
            'acceptance_token' => 'tok-lm-0150',
            'is_igst' => false,
            'customer_acceptance' => 'sent',
            'subtotal_amount' => 15000,
            'tax_amount' => 2700,
            'total_amount' => 17700,
            'valid_until' => now()->addDays(15),
        ]);

        // Show page passes quotation_number and total_amount
        $this->get("/leads/{$lead->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Leads/Show')
                ->where('lead.quotations.0.quotation_number', 'QT/26-27/0150')
                ->where('lead.quotations.0.total_amount', fn ($amount) => is_numeric($amount) && (float) $amount === 17700.0)
            );

        // Quick status transition works
        $nextStatusId = DB::table('masters_lead_statuses')
            ->where('company_id', $this->company->id)
            ->where('id', '!=', $this->statusId)
            ->value('id');

        $this->post("/leads/{$lead->id}/status", [
            'status_id' => $nextStatusId,
        ])->assertSessionHasNoErrors();

        $this->assertEquals($nextStatusId, $lead->fresh()->status_id);

        // Soft delete works for unlinked lead
        $this->delete("/leads/{$lead->id}")->assertRedirect('/leads');
        $this->assertSoftDeleted('leads', ['id' => $lead->id]);
    }
}
