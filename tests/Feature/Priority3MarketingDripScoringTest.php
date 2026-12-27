<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\DripEnrollment;
use App\Models\DripSequence;
use App\Models\DripSequenceStep;
use App\Models\EmailRecipientPreference;
use App\Models\Lead;
use App\Models\MarketingCampaign;
use App\Models\Role;
use App\Models\User;
use App\Services\DripSequenceService;
use App\Services\LeadScoringService;
use App\Services\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Priority3MarketingDripScoringTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $admin;
    protected User $telecaller;
    protected int $sourceId;
    protected int $newStatusId;
    protected int $wonStatusId;

    private function consent(string $email): void
    {
        config(['app.url' => 'https://crm.example.test']);
        EmailRecipientPreference::create([
            'company_id' => $this->company->id, 'recipient_hash' => EmailRecipientPreference::hashAddress($email),
            'channel' => 'email', 'purpose' => 'marketing', 'state' => 'consented',
            'source' => 'verified_test_fixture', 'recorded_at' => now(),
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Unique World Test',
            'slug' => 'unique-world-test',
            'trade_name' => 'Unique World',
            'email' => 'sales@uniqueworld.test',
            'phone' => '9876543210',
            'state_code' => '27',
        ]);

        $adminRole = Role::create(['company_id' => $this->company->id, 'name' => 'admin', 'display_name' => 'Admin']);
        $teleRole = Role::create(['company_id' => $this->company->id, 'name' => 'telecaller', 'display_name' => 'Telecaller']);

        $this->admin = User::create([
            'company_id' => $this->company->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin User',
            'email' => 'admin@uniqueworld.test',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);

        $this->telecaller = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Tele User',
            'email' => 'tele@uniqueworld.test',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);

        $this->sourceId = DB::table('masters_lead_sources')->insertGetId([
            'company_id' => $this->company->id,
            'name' => 'Website',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->newStatusId = DB::table('masters_lead_statuses')->insertGetId([
            'company_id' => $this->company->id,
            'name' => 'New Inquiry',
            'sort_order' => 1,
            'is_won' => false,
            'is_lost' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->wonStatusId = DB::table('masters_lead_statuses')->insertGetId([
            'company_id' => $this->company->id,
            'name' => 'Order Won',
            'sort_order' => 5,
            'is_won' => true,
            'is_lost' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_automated_lead_scoring_calculates_score_grade_and_breakdown(): void
    {
        $highValueLead = Lead::create([
            'company_id' => $this->company->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'owner_id' => $this->admin->id,
            'lead_code' => 'LD-SCORE-1',
            'contact_name' => 'Priya Mehta',
            'company_name' => 'Mega IT Corp',
            'phone' => '9811111111',
            'email' => 'priya@megait.test',
            'industry' => 'Corporate Office',
            'gst_number' => '27AABCM1234F1Z5',
            'moq' => 1000,            // 25 pts
            'estimated_value' => 550000, // 25 pts
        ]);

        $scored = app(LeadScoringService::class)->scoreLead($highValueLead);

        // 25 (MOQ) + 25 (Budget) + 20 (Corporate Office + GST) = 70 => hot
        $this->assertEquals(70, $scored->lead_score);
        $this->assertEquals('hot', $scored->lead_grade);
        $this->assertEquals(25, $scored->score_breakdown['moq']['score']);

        $resp = $this->actingAs($this->admin)->post("/leads/{$highValueLead->id}/recalculate-score");
        $resp->assertRedirect();
    }

    public function test_audience_segmentation_and_bulk_email_campaign_launch_and_analytics(): void
    {
        Mail::fake();
        $this->consent('principal@vidya.test');

        Lead::create([
            'company_id' => $this->company->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'owner_id' => $this->admin->id,
            'lead_code' => 'LD-MKT-1',
            'contact_name' => 'School Lead',
            'company_name' => 'Vidya School',
            'phone' => '9822222221',
            'email' => 'principal@vidya.test',
            'industry' => 'School',
            'city' => 'Pune',
            'lead_priority' => 'hot',
            'lead_score' => 80,
        ]);

        Lead::create([
            'company_id' => $this->company->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'owner_id' => $this->admin->id,
            'lead_code' => 'LD-MKT-2',
            'contact_name' => 'Factory Lead',
            'company_name' => 'Steel Works',
            'phone' => '9822222222',
            'email' => 'ops@steel.test',
            'industry' => 'Factory',
            'city' => 'Mumbai',
            'lead_priority' => 'cold',
            'lead_score' => 20,
        ]);

        // Preview School segment
        $prev = $this->actingAs($this->admin)->postJson('/marketing/campaigns/preview', [
            'target_type' => 'leads',
            'channel' => 'email',
            'filters' => ['industry' => 'School', 'min_score' => 50],
        ]);
        $prev->assertStatus(200);
        $prev->assertJson(['total_matched' => 1, 'reachable_count' => 1]);

        // Save segment
        $this->actingAs($this->admin)->post('/marketing/segments', [
            'name' => 'High-Score Schools',
            'target_type' => 'leads',
            'filters_json' => ['industry' => 'School', 'min_score' => 50],
        ])->assertRedirect();

        $this->assertDatabaseHas('marketing_segments', ['name' => 'High-Score Schools', 'cached_count' => 1]);

        // Launch campaign immediately
        $resp = $this->actingAs($this->admin)->post('/marketing/campaigns', [
            'name' => 'School Uniforms Campaign',
            'channel' => 'email',
            'target_type' => 'leads',
            'filters_json' => ['industry' => 'School'],
            'subject' => '{{campaign_name}} for {{company_name}}',
            'message_body' => '<p>Hello {{customer_name}}</p><p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
            'send_mode' => 'now',
        ]);
        $resp->assertRedirect();

        $campaign = MarketingCampaign::first();
        $this->assertNotNull($campaign);
        $this->assertEquals('completed', $campaign->status);
        $this->assertEquals(1, $campaign->sent_count);
        $this->assertDatabaseHas('marketing_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'destination' => 'principal@vidya.test',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('email_logs', ['subject' => 'School Uniforms Campaign for Unique World Test', 'status' => 'sent']);
        $this->assertStringNotContainsString('signature=', \App\Models\EmailLog::latest('id')->firstOrFail()->body_html);

        $this->actingAs($this->admin)->get("/marketing/campaigns/{$campaign->id}")->assertStatus(200);
    }

    public function test_drip_sequence_auto_enrolls_executes_steps_and_stops_on_won(): void
    {
        Mail::fake();
        $this->consent('drip@dripco.test');

        $seq = DripSequence::create([
            'company_id' => $this->company->id,
            'name' => 'New Lead 2-Step Drip',
            'trigger_type' => 'new_lead',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        DripSequenceStep::create([
            'sequence_id' => $seq->id,
            'step_order' => 1,
            'delay_days' => 0,
            'channel' => 'email',
            'subject' => '{{step_name}} for {{customer_name}}',
            'message_body' => '<p>Thanks for contacting {{company_name}}</p><p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
        ]);

        DripSequenceStep::create([
            'sequence_id' => $seq->id,
            'step_order' => 2,
            'delay_days' => 3,
            'channel' => 'internal_task',
            'message_body' => 'Call lead to confirm sample interest',
        ]);

        $leadService = app(LeadService::class);
        $lead = $leadService->createLead([
            'company_id' => $this->company->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->newStatusId,
            'owner_id' => $this->admin->id,
            'contact_name' => 'Drip Client',
            'company_name' => 'Drip Co',
            'email' => 'drip@dripco.test',
            'phone' => '9833333333',
        ]);

        // Auto-enrolled on createLead
        $this->assertDatabaseHas('drip_enrollments', [
            'sequence_id' => $seq->id,
            'lead_id' => $lead->id,
            'status' => 'active',
        ]);

        // Execute Step 1 (Day 0)
        $executed = app(DripSequenceService::class)->processDueEnrollments($this->company->id);
        $this->assertEquals(1, $executed);
        $this->assertDatabaseHas('email_logs', ['subject' => 'New Lead 2-Step Drip for Drip Client', 'status' => 'sent']);

        $enrollment = DripEnrollment::where('lead_id', $lead->id)->first();
        $this->assertEquals(1, $enrollment->current_step_order);
        $this->assertEquals('active', $enrollment->status);

        // Mark lead Won -> must stop active drip enrollment automatically!
        $leadService->updateStatus($lead, $this->wonStatusId);

        $enrollment->refresh();
        $this->assertEquals('stopped_converted', $enrollment->status);
    }

    public function test_telecaller_is_blocked_from_marketing_routes(): void
    {
        $this->actingAs($this->telecaller)->get('/marketing/campaigns')->assertStatus(403);
        $this->actingAs($this->telecaller)->get('/marketing/sequences')->assertStatus(403);
    }
}
