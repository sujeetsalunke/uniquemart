<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LeadImportTest extends TestCase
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
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);

        $this->statusId = DB::table('masters_lead_statuses')
            ->where('company_id', $this->company->id)
            ->orderBy('sort_order')
            ->value('id');

        $this->sourceId = DB::table('masters_lead_sources')
            ->where('company_id', $this->company->id)
            ->value('id');
    }

    public function test_user_can_download_lead_import_csv_template(): void
    {
        $response = $this->actingAs($this->user)->get('/leads/import/template');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $response->getContent();
        $this->assertStringContainsString('contact_name,phone,company_name', $content);
        $this->assertStringContainsString('Rahul Deshmukh', $content);
    }

    public function test_preview_validates_rows_and_detects_in_db_and_in_file_duplicates(): void
    {
        Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'lead_code' => 'LD-2627-0001',
            'contact_name' => 'Existing Client',
            'phone' => '9822011111',
            'email' => 'existing@client.in',
        ]);

        // Use flexible header aliases ("Name", "Mobile", "Company") and +91 format
        $csv = implode("\n", [
            'Name,Mobile,Company,Email,MOQ,Budget',
            'Rohan Patil,9822022222,Patil Enterprises,rohan@patil.in,100,45000',
            'Duplicate DB,+91 98220 11111,Client Corp,other@client.in,50,10000',
            'Duplicate In File,9822022222,Patil Clone,rohan2@patil.in,20,5000',
            ',9822033333,Missing Name Co,bad-email,10,1000',
        ]);

        $file = UploadedFile::fake()->createWithContent('leads.csv', $csv);

        $response = $this->actingAs($this->user)->postJson('/leads/import/preview', [
            'file' => $file,
        ]);

        $response->assertOk();
        $response->assertJsonPath('summary.total', 4);
        $response->assertJsonPath('summary.ready', 1);
        $response->assertJsonPath('summary.duplicates', 2);
        $response->assertJsonPath('summary.errors', 1);
        $response->assertJsonPath('rows.0.status', 'ready');
        $response->assertJsonPath('rows.1.status', 'duplicate');
        $response->assertJsonPath('rows.2.status', 'duplicate');
        $response->assertJsonPath('rows.3.status', 'error');
    }

    public function test_import_creates_leads_and_respects_skip_and_update_modes(): void
    {
        $existing = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'lead_code' => 'LD-2627-0001',
            'contact_name' => 'Existing Lead',
            'company_name' => 'Old Co',
            'phone' => '9822011111',
            'city' => 'Mumbai',
        ]);

        $csv = implode("\n", [
            'contact_name,phone,company_name,email,city,moq,estimated_value,lead_priority',
            'New Buyer,9822099999,Fresh Corp,buyer@fresh.in,Pune,150,75000,hot',
            'Existing Lead,9822011111,Updated Corp,updated@oldco.in,Nashik,200,90000,warm',
        ]);

        // 1. Import with duplicate_action = skip
        $skipFile = UploadedFile::fake()->createWithContent('import_skip.csv', $csv);
        $skipResponse = $this->actingAs($this->user)->postJson('/leads/import', [
            'file' => $skipFile,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'duplicate_action' => 'skip',
        ]);

        $skipResponse->assertOk();
        $skipResponse->assertJsonPath('summary.imported', 1);
        $skipResponse->assertJsonPath('summary.skipped', 1);
        $skipResponse->assertJsonPath('summary.updated', 0);

        $createdLead = Lead::where('company_id', $this->company->id)
            ->where('phone', '9822099999')
            ->first();
        $this->assertNotNull($createdLead);
        $this->assertStringStartsWith('LD/', $createdLead->lead_code);
        $this->assertSame('urgent', $createdLead->priority);
        $this->assertDatabaseHas('lead_activities', [
            'lead_id' => $createdLead->id,
            'activity_type' => 'lead_created',
        ]);

        // Existing lead should remain unchanged after skip
        $existing->refresh();
        $this->assertSame('Old Co', $existing->company_name);

        // 2. Import with duplicate_action = update
        $updateCsv = implode("\n", [
            'contact_name,phone,company_name,city',
            'Existing Lead,9822011111,Updated Corp,Nashik',
        ]);
        $updateFile = UploadedFile::fake()->createWithContent('import_update.csv', $updateCsv);
        $updateResponse = $this->actingAs($this->user)->postJson('/leads/import', [
            'file' => $updateFile,
            'source_id' => $this->sourceId,
            'status_id' => $this->statusId,
            'duplicate_action' => 'update',
        ]);

        $updateResponse->assertOk();
        $updateResponse->assertJsonPath('summary.updated', 1);

        $existing->refresh();
        $this->assertSame('Updated Corp', $existing->company_name);
        $this->assertSame('Nashik', $existing->city);
        $this->assertTrue(
            LeadActivity::where('lead_id', $existing->id)->where('activity_type', 'lead_updated')->exists()
        );
    }

    public function test_import_blocks_cross_company_source_and_status_ids(): void
    {
        $otherCompany = Company::create([
            'name' => 'Other Corp',
            'slug' => 'other-corp',
            'email' => 'other@corp.com',
            'phone' => '9999988888',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $foreignSourceId = DB::table('masters_lead_sources')->insertGetId([
            'company_id' => $otherCompany->id,
            'name' => 'Foreign Source',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $foreignStatusId = DB::table('masters_lead_statuses')->insertGetId([
            'company_id' => $otherCompany->id,
            'name' => 'Foreign Stage',
            'sort_order' => 1,
            'is_won' => false,
            'is_lost' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $csv = "contact_name,phone\nTest User,9822077777";
        $file = UploadedFile::fake()->createWithContent('cross.csv', $csv);

        $response = $this->actingAs($this->user)->postJson('/leads/import', [
            'file' => $file,
            'source_id' => $foreignSourceId,
            'status_id' => $foreignStatusId,
            'duplicate_action' => 'skip',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['source_id', 'status_id']);
    }
}
