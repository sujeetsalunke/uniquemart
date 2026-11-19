<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomizationOption;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Role;
use App\Models\User;
use App\Services\QuotationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    use RefreshDatabase;

    public function test_product_category_and_product_creation()
    {
        $company = Company::create([
            'name' => 'Unique Mart Enterprise',
            'slug' => 'unique-mart-enterprise',
            'email' => 'admin@uniquemart.com',
            'phone' => '9876543210',
            'state_code' => '27',
        ]);

        $role = Role::create([
            'name' => 'super_admin',
            'display_name' => 'Super Admin',
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'role_id' => $role->id,
            'name' => 'Super Admin User',
            'email' => 'admin@uniquemart.com',
            'password' => bcrypt('Password@123'),
        ]);

        $this->actingAs($user);

        // 1. Create Category
        $category = ProductCategory::create([
            'company_id' => $company->id,
            'name' => 'Corporate Apparel',
            'slug' => 'corporate-apparel',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('product_categories', [
            'company_id' => $company->id,
            'name' => 'Corporate Apparel',
        ]);

        // 2. Create Product via Controller POST with Variants & Bulk Pricing
        $response = $this->post('/products', [
            'name' => 'Premium Cotton Polo T-Shirt',
            'sku' => 'TSH-POLO-001',
            'category_id' => $category->id,
            'hsn_code' => '6105',
            'gst_rate' => 18.00,
            'base_cost' => 150.00,
            'selling_price' => 350.00,
            'moq' => 50,
            'variants' => [
                [
                    'variant_sku' => 'TSH-POLO-001-RED-XL',
                    'color' => 'Red',
                    'size' => 'XL',
                    'price_modifier' => 50.00,
                    'stock_quantity' => 200,
                ],
            ],
            'bulk_pricing' => [
                [
                    'min_qty' => 100,
                    'max_qty' => 500,
                    'discount_type' => 'percentage',
                    'discount_value' => 10.00,
                ],
            ],
        ]);

        $response->assertRedirect('/products');

        $product = Product::where('sku', 'TSH-POLO-001')->first();
        $this->assertNotNull($product);

        $this->assertDatabaseHas('product_variants', [
            'company_id' => $company->id,
            'product_id' => $product->id,
            'variant_sku' => 'TSH-POLO-001-RED-XL',
        ]);

        $this->assertDatabaseHas('product_bulk_pricing', [
            'company_id' => $company->id,
            'product_id' => $product->id,
            'min_qty' => 100,
        ]);

        // 3. Test Customization Option Creation
        $customizationOption = CustomizationOption::create([
            'company_id' => $company->id,
            'name' => 'Chest Screen Print',
            'type' => 'screen_printing',
            'setup_cost' => 500.00,
            'unit_cost' => 25.00,
            'is_active' => true,
        ]);

        // 4. Test Quotation Engine POST with Variant & Customization
        $quoteResponse = $this->post('/quotations', [
            'lead_id' => null,
            'customer_id' => null,
            'valid_until' => now()->addDays(15)->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $product->variants->first()->id,
                    'customization_option_id' => $customizationOption->id,
                    'product_name_snapshot' => $product->name,
                    'sku_snapshot' => $product->sku,
                    'quantity' => 100,
                    'unit_price' => 400.00,
                    'discount_percent' => 10.00,
                    'customization_setup_cost' => 500.00,
                    'customization_unit_cost' => 25.00,
                    'hsn_code' => '6105',
                    'gst_rate' => 18.00,
                ],
            ],
        ]);

        // Validates required_without rule for lead_id or customer_id
        $quoteResponse->assertSessionHasErrors(['customer_id']);

        // Create Customer
        $customer = Customer::create([
            'company_id' => $company->id,
            'customer_code' => 'CUST-001',
            'company_name' => 'Acme Corp',
            'contact_person' => 'John Doe',
            'phone' => '9876543210',
            'state_code' => '27',
        ]);

        $validQuoteResponse = $this->post('/quotations', [
            'customer_id' => $customer->id,
            'valid_until' => now()->addDays(15)->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $product->variants->first()->id,
                    'customization_option_id' => $customizationOption->id,
                    'product_name_snapshot' => $product->name,
                    'sku_snapshot' => $product->sku,
                    'quantity' => 100,
                    'unit_price' => 400.00,
                    'discount_percent' => 10.00,
                    'customization_setup_cost' => 500.00,
                    'customization_unit_cost' => 25.00,
                    'hsn_code' => '6105',
                    'gst_rate' => 18.00,
                ],
            ],
        ]);

        $validQuoteResponse->assertRedirect();

        $this->assertDatabaseHas('quotation_items', [
            'company_id' => $company->id,
            'product_id' => $product->id,
            'variant_id' => $product->variants->first()->id,
            'customization_option_id' => $customizationOption->id,
        ]);
    }

    public function test_quotation_pdf_generation_and_download(): void
    {
        $company = Company::create([
            'name' => 'Corporate Gifting Hub',
            'slug' => 'corporate-gifting-hub',
            'email' => 'admin@giftinghub.com',
            'phone' => '9876543210',
            'state_code' => '27',
            'gstin' => '27AAACG0000A1Z5',
            'pan_number' => 'AAACG0000A',
            'bank_name' => 'ICICI Bank',
            'bank_account_no' => '0011223344',
            'bank_ifsc' => 'ICIC0000011',
        ]);

        $role = Role::create([
            'name' => 'super_admin',
            'display_name' => 'Super Admin',
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'role_id' => $role->id,
            'name' => 'Admin User',
            'email' => 'admin@giftinghub.com',
            'password' => bcrypt('Password@123'),
        ]);

        $customer = Customer::create([
            'company_id' => $company->id,
            'customer_code' => 'CUST/26-27/0001',
            'company_name' => 'Mahindra Logistics',
            'contact_person' => 'Ramesh Pawar',
            'phone' => '9820011111',
            'state_code' => '27',
        ]);

        $category = ProductCategory::create([
            'company_id' => $company->id,
            'name' => 'Writing Instruments',
            'slug' => 'writing-instruments',
            'is_active' => true,
        ]);

        $product = Product::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'name' => 'Executive Metal Pen',
            'sku' => 'PEN-MET-001',
            'slug' => 'executive-metal-pen',
            'hsn_code' => '9608',
            'gst_rate' => 18.00,
            'base_cost' => 50.00,
            'selling_price' => 100.00,
            'moq' => 50,
            'is_active' => true,
        ]);

        $quotation = Quotation::create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $user->id,
            'quotation_number' => 'QT/26-27/0001',
            'version_number' => 1,
            'acceptance_token' => 'token-pdf-test-12345',
            'is_igst' => false,
            'customer_acceptance' => 'draft',
            'subtotal_amount' => 10000,
            'tax_amount' => 1800,
            'total_amount' => 11800,
            'valid_until' => now()->addDays(15)->toDateString(),
            'terms_and_conditions_snapshot' => 'Standard payment terms apply.',
        ]);

        QuotationItem::create([
            'company_id' => $company->id,
            'quotation_id' => $quotation->id,
            'product_id' => $product->id,
            'product_name_snapshot' => 'Executive Metal Pen',
            'sku_snapshot' => 'PEN-MET-001',
            'quantity' => 100,
            'unit_price' => 100.00,
            'discount_percent' => 0,
            'customization_setup_cost' => 0,
            'customization_unit_cost' => 0,
            'hsn_code' => '9608',
            'gst_rate' => 18.00,
            'taxable_amount' => 10000.00,
            'cgst_amount' => 900.00,
            'sgst_amount' => 900.00,
            'igst_amount' => 0,
            'tax_amount' => 1800.00,
            'total_amount' => 11800.00,
        ]);

        $this->actingAs($user);

        // Download PDF
        $response = $this->get("/quotations/{$quotation->id}/pdf");
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_public_quotation_view_and_client_acceptance(): void
    {
        $company = Company::create([
            'name' => 'Brand Merchandise Co',
            'slug' => 'brand-merchandise-co',
            'email' => 'sales@brandco.com',
            'phone' => '9876543210',
            'state_code' => '27',
        ]);

        $role = Role::create([
            'name' => 'super_admin',
            'display_name' => 'Super Admin',
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'role_id' => $role->id,
            'name' => 'Sales Person',
            'email' => 'sales@brandco.com',
            'password' => bcrypt('Password@123'),
        ]);

        $quotation = Quotation::create([
            'company_id' => $company->id,
            'created_by_id' => $user->id,
            'quotation_number' => 'QT/26-27/0055',
            'version_number' => 1,
            'acceptance_token' => 'client-portal-token-999',
            'is_igst' => true,
            'customer_acceptance' => 'sent',
            'subtotal_amount' => 25000,
            'tax_amount' => 4500,
            'total_amount' => 29500,
            'valid_until' => now()->addDays(15)->toDateString(),
            'terms_and_conditions_snapshot' => 'Delivery in 10 days.',
        ]);

        // 1. Client views quote via public link (No auth)
        $response = $this->get('/q/client-portal-token-999');
        $response->assertStatus(200);

        $quotation->refresh();
        $this->assertNotNull($quotation->viewed_at);
        $this->assertEquals('viewed', $quotation->customer_acceptance);

        // 2. Client accepts quote
        $acceptResponse = $this->post('/q/client-portal-token-999/accept', [
            'signatory_name' => 'Devendra Fadnavis',
        ]);

        $acceptResponse->assertSessionHas('success');

        $quotation->refresh();
        $this->assertEquals('accepted', $quotation->customer_acceptance);
        $this->assertNotNull($quotation->accepted_at);
        $this->assertStringContainsString('Devendra Fadnavis', $quotation->customer_acceptance_evidence_path);

        // 3. Client downloads PDF from public portal
        $pdfResponse = $this->get('/q/client-portal-token-999/pdf');
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }

    public function test_internal_discount_approval_flow(): void
    {
        $company = Company::create([
            'name' => 'Elite Corporate Mart',
            'slug' => 'elite-corporate-mart',
            'email' => 'admin@elitemart.com',
            'phone' => '9876543210',
            'state_code' => '27',
        ]);

        $role = Role::create([
            'name' => 'super_admin',
            'display_name' => 'Super Admin',
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'role_id' => $role->id,
            'name' => 'Manager User',
            'email' => 'manager@elitemart.com',
            'password' => bcrypt('Password@123'),
        ]);

        $customer = Customer::create([
            'company_id' => $company->id,
            'customer_code' => 'CUST/26-27/0099',
            'company_name' => 'Godrej Consumer Products',
            'contact_person' => 'Nadir Godrej',
            'phone' => '9820088888',
            'state_code' => '27',
        ]);

        $category = ProductCategory::create([
            'company_id' => $company->id,
            'name' => 'Festive Hampers',
            'slug' => 'festive-hampers',
            'is_active' => true,
        ]);

        $product = Product::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'name' => 'Diwali Premium Hamper',
            'sku' => 'HAMP-DIWALI-001',
            'slug' => 'diwali-premium-hamper',
            'hsn_code' => '2106',
            'gst_rate' => 18.00,
            'base_cost' => 500.00,
            'selling_price' => 1000.00,
            'moq' => 20,
            'is_active' => true,
        ]);

        $this->actingAs($user);

        // Create quotation with > 10% discount to trigger pending approval
        $quoteService = app(QuotationService::class);
        $quotation = $quoteService->createQuotation([
            'customer_id' => $customer->id,
            'valid_until' => now()->addDays(15)->toDateString(),
        ], [
            [
                'product_id' => $product->id,
                'product_name_snapshot' => 'Diwali Premium Hamper',
                'sku_snapshot' => 'HAMP-DIWALI-001',
                'quantity' => 100,
                'unit_price' => 1000.00,
                'discount_percent' => 20.00, // > 10% requires manager approval
                'hsn_code' => '2106',
                'gst_rate' => 18.00,
            ],
        ]);

        $this->assertEquals('pending', $quotation->internal_approval_status);

        // Manager approves discount
        $response = $this->post("/quotations/{$quotation->id}/approve-discount");
        $response->assertSessionHas('success');

        $quotation->refresh();
        $this->assertEquals('approved', $quotation->internal_approval_status);
        $this->assertEquals($user->id, $quotation->discount_approved_by_id);
        $this->assertNotNull($quotation->discount_approved_at);
    }
}
