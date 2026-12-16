<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicTrackingApiTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Unique World',
            'slug' => 'unique-world',
            'trade_name' => 'Unique World',
            'email' => 'sales@uniqueworldstore.in',
            'phone' => '9876543210',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'state_code' => '27',
        ]);

        $role = Role::create(['name' => 'admin', 'display_name' => 'Admin']);
        $user = User::create([
            'company_id' => $this->company->id,
            'role_id' => $role->id,
            'name' => 'Admin',
            'email' => 'admin@track.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST-TRK-1',
            'company_name' => 'Trackable Corp',
            'contact_person' => 'Meera',
            'phone' => '+91 9822001122',
            'account_owner_id' => $user->id,
        ]);

        $this->order = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'order_number' => 'ORD-2026-0099',
            'order_date' => now()->toDateString(),
            'created_by_id' => $user->id,
            'subtotal' => 25000,
            'grand_total' => 29500,
            'balance_amount' => 15000,
            'status' => 'in_production',
        ]);

        config([
            'services.website.api_token' => 'secret-website-token-123',
            'services.website.default_company_id' => $this->company->id,
        ]);
    }

    public function test_track_status_returns_sanitized_milestones_only_when_phone_matches(): void
    {
        $headers = ['X-Website-Token' => 'secret-website-token-123'];

        $this->withHeaders($headers)
            ->postJson('/api/public/track-status', [
                'reference_number' => 'ORD-2026-0099',
                'phone' => '9822001122',
            ])
            ->assertStatus(200)
            ->assertJsonPath('type', 'order')
            ->assertJsonPath('status', 'in_production')
            ->assertJsonMissingPath('grand_total')
            ->assertJsonMissingPath('balance_amount');

        $this->withHeaders($headers)
            ->postJson('/api/public/track-status', [
                'reference_number' => 'ORD-2026-0099',
                'phone' => '9999999999',
            ])
            ->assertStatus(404);
    }
}
