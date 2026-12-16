<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteLeadApiTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected Product $product;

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
        User::create([
            'company_id' => $this->company->id,
            'role_id' => $role->id,
            'name' => 'Admin',
            'email' => 'admin@web.test',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        DB::table('masters_lead_statuses')->insert([
            'company_id' => $this->company->id,
            'name' => 'New Inquiry',
            'sort_order' => 1,
            'is_won' => false,
            'is_lost' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Pens',
            'slug' => 'pens',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $category->id,
            'sku' => 'PEN-01',
            'name' => 'Metal Executive Pen',
            'slug' => 'metal-executive-pen',
            'hsn_code' => '9608',
            'gst_rate' => 18,
            'base_cost' => 45,
            'selling_price' => 95,
            'moq' => 100,
            'is_active' => true,
        ]);

        config([
            'services.website.api_token' => 'secret-website-token-123',
            'services.website.default_company_id' => $this->company->id,
        ]);
    }

    public function test_unauthenticated_website_lead_creates_lead_items_attachment_and_utm(): void
    {
        Storage::fake('public');

        $response = $this->withHeader('X-Website-Token', 'secret-website-token-123')
            ->post('/api/public/website-leads', [
                'contact_name' => 'Ankit Verma',
                'phone' => '9876501234',
                'company_name' => 'FinTech India Pvt Ltd',
                'email' => 'ankit@fintech.in',
                'city' => 'Pune',
                'is_sample_request' => true,
                'utm_source' => 'google',
                'utm_campaign' => 'diwali_2026',
                'logo_file' => UploadedFile::fake()->image('logo.png', 200, 200),
                'items' => json_encode([
                    ['product_id' => $this->product->id, 'quantity' => 250, 'branding_notes' => 'Laser engrave'],
                ]),
            ]);

        $response->assertStatus(201)->assertJsonStructure(['lead_code', 'message']);

        $lead = Lead::withoutGlobalScopes()->firstOrFail();
        $this->assertTrue($lead->is_sample_request);
        $this->assertSame('google', $lead->utm_source);
        $this->assertSame('diwali_2026', $lead->utm_campaign);
        $this->assertCount(1, $lead->items);
        $this->assertSame(250, $lead->items->first()->quantity);
        $this->assertCount(1, $lead->attachments);
    }

    public function test_website_lead_rejects_svg_upload_to_prevent_stored_xss(): void
    {
        $response = $this->withHeader('X-Website-Token', 'secret-website-token-123')
            ->postJson('/api/public/website-leads', [
                'contact_name' => 'Bot Test',
                'phone' => '9876501234',
                'company_name' => 'XSS Corp',
                'logo_file' => UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml'),
            ]);

        $response->assertStatus(422)->assertJsonValidationErrors('logo_file');
    }
}
