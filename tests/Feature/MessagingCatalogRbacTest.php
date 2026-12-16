<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MessagingCatalogRbacTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected User $marketing;
    protected User $telecaller;
    protected User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::create([
            'name' => 'Unique World Msg RBAC',
            'slug' => 'unique-world-msg-rbac',
            'trade_name' => 'Unique World',
            'email' => 'msg@rbac.test',
            'phone' => '9876543210',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'state_code' => '27',
        ]);

        $marketingRole = Role::where('name', 'marketing')->firstOrFail();
        $teleRole = Role::where('name', 'telecaller')->firstOrFail();
        $viewerRole = Role::where('name', 'viewer')->firstOrFail();

        $this->marketing = User::create([
            'company_id' => $this->company->id,
            'role_id' => $marketingRole->id,
            'name' => 'Marketing User',
            'email' => 'mkt@rbac.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->telecaller = User::create([
            'company_id' => $this->company->id,
            'role_id' => $teleRole->id,
            'name' => 'Telecaller',
            'email' => 'tele@msg.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->viewer = User::create([
            'company_id' => $this->company->id,
            'role_id' => $viewerRole->id,
            'name' => 'Viewer',
            'email' => 'viewer@msg.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);
    }

    public function test_marketing_campaigns_and_sequences_accessible_to_marketing_blocked_for_telecaller(): void
    {
        $this->actingAs($this->marketing)
            ->get('/marketing/campaigns')
            ->assertStatus(200);

        $this->actingAs($this->marketing)
            ->get('/marketing/sequences')
            ->assertStatus(200);

        $this->actingAs($this->telecaller)
            ->get('/marketing/campaigns')
            ->assertStatus(403);

        $this->actingAs($this->telecaller)
            ->get('/marketing/sequences')
            ->assertStatus(403);
    }

    public function test_viewer_cannot_send_email_or_whatsapp_or_create_products_or_categories(): void
    {
        $this->actingAs($this->viewer)
            ->post('/emails/send', [
                'to_email' => 'test@example.com',
                'subject' => 'Hello',
                'body_html' => '<p>Test</p>',
            ])
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->post('/whatsapp/send', [
                'phone_number' => '9876543210',
                'body' => 'Hello',
            ])
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->get('/products/create')
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->post('/products/categories', ['name' => 'Blocked Category'])
            ->assertStatus(403);
    }

    public function test_whatsapp_webhook_remains_publicly_accessible(): void
    {
        $this->get('/webhooks/whatsapp')->assertStatus(403);
        $this->postJson('/webhooks/whatsapp', ['entry' => []])->assertStatus(403);
    }
}
