<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\LeadNote;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase1SalesPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected User $user;

    protected int $newStatusId;

    protected int $wonStatusId;

    protected int $sourceId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Unique Mart Mumbai',
            'slug' => 'unique-mart-mumbai',
            'email' => 'sales@uniquemart.com',
            'phone' => '9876543210',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $this->seed(RoleSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $role = Role::where('name', 'super_admin')->first();

        $this->user = User::create([
            'company_id' => $this->company->id,
            'role_id' => $role->id,
            'name' => 'Priya Sharma (Sales)',
            'email' => 'priya@uniquemart.com',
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
    }

    public function test_lead_creation_generates_atomic_code_and_logs_activity(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/leads', [
            'contact_name' => 'Rajesh Mehra',
            'company_name' => 'Infosys Technologies',
            'phone' => '9876500001',
            'email' => 'rajesh@infosys.com',
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'estimated_value' => 500000.00,
        ]);

        $response->assertSessionHas('success');

        $lead = Lead::where('company_id', $this->company->id)->first();
        $this->assertNotNull($lead);
        $this->assertStringStartsWith('LD/', $lead->lead_code);
        $this->assertEquals('Rajesh Mehra', $lead->contact_name);
        $this->assertEquals('Infosys Technologies', $lead->company_name);

        $this->assertDatabaseHas('lead_activities', [
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'activity_type' => 'lead_created',
        ]);
    }

    public function test_lead_status_transition_to_won_auto_converts_to_customer_and_creates_primary_contact(): void
    {
        $this->actingAs($this->user);

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'lead_code' => 'LD/26-27/0001',
            'contact_name' => 'Anil Ambani',
            'company_name' => 'Reliance Power',
            'phone' => '9822000002',
            'email' => 'anil@relpower.com',
            'state_code' => '27',
            'city' => 'Mumbai',
        ]);

        // Create an unlinked quotation for this lead
        $quote = Quotation::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'customer_id' => null,
            'created_by_id' => $this->user->id,
            'quotation_number' => 'QT/26-27/0001',
            'version_number' => 1,
            'acceptance_token' => 'test-token-12345',
            'subtotal_amount' => 10000,
            'total_amount' => 11800,
            'valid_until' => now()->addDays(15),
        ]);

        // Transition status to Won
        $response = $this->post("/leads/{$lead->id}/status", [
            'status_id' => $this->wonStatusId,
        ]);

        $response->assertSessionHas('success');

        $lead->refresh();
        $this->assertNotNull($lead->customer_id);
        $this->assertNotNull($lead->won_at);

        $customer = Customer::find($lead->customer_id);
        $this->assertNotNull($customer);
        $this->assertStringStartsWith('CUST/', $customer->customer_code);
        $this->assertEquals('Reliance Power', $customer->company_name);

        // Verify Primary Contact created
        $this->assertDatabaseHas('customer_contacts', [
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'name' => 'Anil Ambani',
            'phone' => '9822000002',
            'is_primary' => true,
        ]);

        // Verify quotation was re-linked to customer
        $quote->refresh();
        $this->assertEquals($customer->id, $quote->customer_id);
    }

    public function test_lead_merge_reassigns_activities_notes_followups_and_quotations(): void
    {
        $this->actingAs($this->user);

        $lead1 = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'lead_code' => 'LD/26-27/0001',
            'contact_name' => 'Vikram Patel',
            'company_name' => 'Patel Enterprises',
            'phone' => '9820011111',
        ]);

        $lead2 = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'lead_code' => 'LD/26-27/0002',
            'contact_name' => 'V. Patel',
            'company_name' => 'Patel Ent',
            'phone' => '9820011111',
        ]);

        // Attach followup, note, and quotation to lead2
        $followup = LeadFollowup::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead2->id,
            'user_id' => $this->user->id,
            'action_by_name' => $this->user->name,
            'scheduled_at' => now()->addDay(),
            'outcome' => 'pending',
            'notes' => 'Call for product sample review',
        ]);

        $note = LeadNote::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead2->id,
            'user_id' => $this->user->id,
            'action_by_name' => $this->user->name,
            'note' => 'Client requires 200 ceramic mugs',
        ]);

        $quote = Quotation::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead2->id,
            'customer_id' => null,
            'created_by_id' => $this->user->id,
            'quotation_number' => 'QT/26-27/0002',
            'version_number' => 1,
            'acceptance_token' => 'token-quote-2',
            'subtotal_amount' => 5000,
            'total_amount' => 5900,
            'valid_until' => now()->addDays(15),
        ]);

        // Perform merge
        $response = $this->post("/leads/{$lead1->id}/merge", [
            'secondary_lead_id' => $lead2->id,
        ]);

        $response->assertSessionHas('success');

        // Check reassignment
        $followup->refresh();
        $this->assertEquals($lead1->id, $followup->lead_id);

        $note->refresh();
        $this->assertEquals($lead1->id, $note->lead_id);

        $quote->refresh();
        $this->assertEquals($lead1->id, $quote->lead_id);

        // Check lead_merges table
        $this->assertDatabaseHas('lead_merges', [
            'company_id' => $this->company->id,
            'primary_lead_id' => $lead1->id,
            'merged_lead_id' => $lead2->id,
        ]);

        // Check secondary lead was soft-deleted
        $this->assertSoftDeleted('leads', ['id' => $lead2->id]);
    }

    public function test_followup_scheduling_and_telecaller_completion(): void
    {
        $this->actingAs($this->user);

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'lead_code' => 'LD/26-27/0001',
            'contact_name' => 'Sunil Gavaskar',
            'phone' => '9820099999',
        ]);

        // 1. Schedule followup
        $scheduleTime = now()->addDays(2)->toDateTimeString();
        $response = $this->post("/leads/{$lead->id}/followup", [
            'scheduled_at' => $scheduleTime,
            'notes' => 'Discuss Diwali promotional diary catalog',
        ]);

        $response->assertSessionHas('success');

        $followup = LeadFollowup::where('lead_id', $lead->id)->first();
        $this->assertNotNull($followup);
        $this->assertEquals('pending', $followup->outcome);

        $lead->refresh();
        $this->assertNotNull($lead->next_followup_at);

        // 2. Telecaller completes followup with outcome
        $nextDate = now()->addDays(5)->toDateTimeString();
        $completeResponse = $this->post("/followups/{$followup->id}/complete", [
            'outcome' => 'called_connected',
            'notes' => 'Customer confirmed interest, requested custom quotation',
            'next_followup_at' => $nextDate,
        ]);

        $completeResponse->assertSessionHas('success');

        $followup->refresh();
        $this->assertEquals('called_connected', $followup->outcome);
        $this->assertNotNull($followup->completed_at);

        $lead->refresh();
        $this->assertNotNull($lead->last_contacted_at);

        // Verify next pending followup was automatically queued
        $newFollowup = LeadFollowup::where('lead_id', $lead->id)->where('outcome', 'pending')->first();
        $this->assertNotNull($newFollowup);
    }

    public function test_sla_breach_detection_engine_and_artisan_command(): void
    {
        // Create an untouched lead created 4 hours ago
        $oldLead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'lead_code' => 'LD/26-27/0088',
            'contact_name' => 'Untouched Client',
            'phone' => '9999888877',
        ]);

        DB::table('leads')->where('id', $oldLead->id)->update([
            'created_at' => now()->subHours(4),
            'updated_at' => now()->subHours(4),
        ]);

        // Run artisan command
        $this->artisan('leads:check-sla', ['--company' => $this->company->id])
            ->expectsOutputToContain('Flagged 1 lead(s) with breached SLA.')
            ->assertExitCode(0);

        $oldLead->refresh();
        $this->assertNotNull($oldLead->sla_breached_at);

        $this->assertDatabaseHas('lead_activities', [
            'company_id' => $this->company->id,
            'lead_id' => $oldLead->id,
            'activity_type' => 'sla_breached',
        ]);
    }

    public function test_tenant_isolation_on_leads_and_customers(): void
    {
        $otherCompany = Company::create([
            'name' => 'Competitor Mart Pune',
            'slug' => 'competitor-mart-pune',
            'email' => 'competitor@pune.com',
            'phone' => '9111222333',
            'status' => 'active',
        ]);

        $foreignLead = Lead::create([
            'company_id' => $otherCompany->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'lead_code' => 'LD/26-27/9999',
            'contact_name' => 'Foreign Lead',
            'phone' => '9111222334',
        ]);

        $this->actingAs($this->user);

        // Attempting to post status to foreign lead should be 404 (due to TenancyScope)
        $response = $this->post("/leads/{$foreignLead->id}/status", [
            'status_id' => $this->wonStatusId,
        ]);

        $response->assertStatus(404);
    }
}
