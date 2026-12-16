<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnifiedMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase3OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected User $user;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create([
            'name' => 'Unique World Test',
            'slug' => 'unique-world-test',
            'email' => 'ops@uniqueworld.com',
            'phone' => '9876543210',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $this->seed(RoleSeeder::class);
        $this->seed(MasterDataSeeder::class);
        $this->seed(UnifiedMasterDataSeeder::class);

        $role = Role::where('name', 'super_admin')->first();

        $this->user = User::create([
            'company_id' => $this->company->id,
            'role_id' => $role->id,
            'name' => 'Operations Manager',
            'email' => 'ops@uniqueworld.com',
            'password' => bcrypt('Password@123'),
            'status' => 'active',
        ]);

        $category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Corporate Apparel',
            'slug' => 'corporate-apparel-' . uniqid(),
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'company_id' => $this->company->id,
            'category_id' => $category->id,
            'name' => 'Matty Polo T-Shirt',
            'slug' => 'matty-polo-' . uniqid(),
            'sku' => 'UW-POLO-001',
            'hsn_code' => '6105',
            'gst_rate' => 12,
            'base_cost' => 250,
            'selling_price' => 450,
            'moq' => 50,
            'uom' => 'PCS',
            'is_active' => true,
        ]);
    }

    public function test_accepted_quotation_converts_to_order_with_atomic_ord_number_and_cloned_items(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST/26-27/0001',
            'company_name' => 'Bajaj Auto Ltd',
            'contact_person' => 'Rohan Deshmukh',
            'phone' => '9822001122',
            'state_code' => '27',
            'billing_address' => 'Akurdi, Pune',
            'pincode' => '411035',
            'status' => 'active',
        ]);

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'quotation_number' => 'QT/26-27/0001',
            'version_number' => 1,
            'acceptance_token' => 'token-ord-test-01',
            'is_igst' => false,
            'internal_approval_status' => 'not_required',
            'customer_acceptance' => 'accepted',
            'subtotal_amount' => 45000,
            'tax_amount' => 5400,
            'total_amount' => 50400,
            'valid_until' => now()->addDays(15),
        ]);

        $quotation->items()->create([
            'company_id' => $this->company->id,
            'product_id' => $this->product->id,
            'product_name_snapshot' => $this->product->name,
            'sku_snapshot' => $this->product->sku,
            'print_position_name' => 'Left Chest Embroidery',
            'quantity' => 100,
            'unit_price' => 450,
            'hsn_code' => '6105',
            'gst_rate' => 12,
            'taxable_amount' => 45000,
            'cgst_amount' => 2700,
            'sgst_amount' => 2700,
            'igst_amount' => 0,
            'tax_amount' => 5400,
            'total_amount' => 50400,
        ]);

        $order = app(OrderService::class)->convertQuotationToOrder($quotation, [
            'po_number' => 'PO-BAJAJ-2026-99',
            'po_date' => '2026-12-04',
        ]);

        $this->assertStringStartsWith('ORD/', $order->order_number);
        $this->assertEquals('confirmed', $order->status);
        $this->assertEquals('custom', $order->order_type);
        $this->assertFalse($order->require_artwork_approval);
        $this->assertEquals(50400.00, (float) $order->balance_amount);
        $this->assertCount(1, $order->items);
        $this->assertEquals('Left Chest Embroidery', $order->items->first()->print_position_name);
        $this->assertEquals('PCS', $order->items->first()->uom);
    }

    public function test_lead_only_accepted_quotation_auto_converts_lead_to_customer_on_order_creation(): void
    {
        $this->actingAs($this->user);

        $statusId = DB::table('masters_lead_statuses')->where('company_id', $this->company->id)->value('id');
        $sourceId = DB::table('masters_lead_sources')->where('company_id', $this->company->id)->value('id');

        $lead = Lead::create([
            'company_id' => $this->company->id,
            'owner_id' => $this->user->id,
            'status_id' => $statusId,
            'source_id' => $sourceId,
            'lead_code' => 'LD/26-27/0099',
            'contact_name' => 'Priya Kulkarni',
            'company_name' => 'Persistent Systems',
            'gst_number' => '27AABCP1234F1Z5',
            'address' => 'SB Road, Pune',
            'pincode' => '411016',
            'phone' => '9823009988',
        ]);

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'lead_id' => $lead->id,
            'customer_id' => null,
            'created_by_id' => $this->user->id,
            'quotation_number' => 'QT/26-27/0099',
            'version_number' => 1,
            'acceptance_token' => 'token-lead-conv-99',
            'is_igst' => false,
            'internal_approval_status' => 'not_required',
            'customer_acceptance' => 'accepted',
            'subtotal_amount' => 22500,
            'tax_amount' => 2700,
            'total_amount' => 25200,
            'valid_until' => now()->addDays(15),
        ]);

        $quotation->items()->create([
            'company_id' => $this->company->id,
            'product_id' => $this->product->id,
            'product_name_snapshot' => $this->product->name,
            'sku_snapshot' => $this->product->sku,
            'quantity' => 50,
            'unit_price' => 450,
            'hsn_code' => '6105',
            'gst_rate' => 12,
            'taxable_amount' => 22500,
            'cgst_amount' => 1350,
            'sgst_amount' => 1350,
            'igst_amount' => 0,
            'tax_amount' => 2700,
            'total_amount' => 25200,
        ]);

        $order = app(OrderService::class)->convertQuotationToOrder($quotation);

        $this->assertNotNull($order->customer_id);
        $this->assertEquals('27AABCP1234F1Z5', $order->customer->gstin);
        $this->assertEquals('SB Road, Pune', $order->delivery_address);
        $this->assertEquals('411016', $order->delivery_pincode);
    }

    public function test_duplicate_active_order_conversion_from_same_quotation_is_blocked(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST/26-27/0002',
            'company_name' => 'Infosys Pune',
            'contact_person' => 'Amit Shah',
            'phone' => '9822110099',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'quotation_number' => 'QT/26-27/0002',
            'version_number' => 1,
            'acceptance_token' => 'token-dup-02',
            'is_igst' => false,
            'internal_approval_status' => 'not_required',
            'customer_acceptance' => 'accepted',
            'subtotal_amount' => 22500,
            'tax_amount' => 2700,
            'total_amount' => 25200,
            'valid_until' => now()->addDays(15),
        ]);

        $quotation->items()->create([
            'company_id' => $this->company->id,
            'product_id' => $this->product->id,
            'product_name_snapshot' => $this->product->name,
            'sku_snapshot' => $this->product->sku,
            'quantity' => 50,
            'unit_price' => 450,
            'hsn_code' => '6105',
            'gst_rate' => 12,
            'taxable_amount' => 22500,
            'tax_amount' => 2700,
            'total_amount' => 25200,
        ]);

        $service = app(OrderService::class);
        $service->convertQuotationToOrder($quotation);

        $this->expectException(ValidationException::class);
        $service->convertQuotationToOrder($quotation);
    }

    public function test_unaccepted_quotation_cannot_be_converted_to_order(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST/26-27/0003',
            'company_name' => 'Wipro Ltd',
            'contact_person' => 'Neha Verma',
            'phone' => '9822334455',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $quotation = Quotation::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'quotation_number' => 'QT/26-27/0003',
            'version_number' => 1,
            'acceptance_token' => 'token-unacc-03',
            'is_igst' => false,
            'internal_approval_status' => 'not_required',
            'customer_acceptance' => 'sent',
            'subtotal_amount' => 1000,
            'tax_amount' => 120,
            'total_amount' => 1120,
            'valid_until' => now()->addDays(15),
        ]);

        $this->expectException(ValidationException::class);
        app(OrderService::class)->convertQuotationToOrder($quotation);
    }

    public function test_custom_order_transitions_to_in_production_without_mandatory_artwork(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST/26-27/0004',
            'company_name' => 'TCS Pune',
            'contact_person' => 'Kiran Joshi',
            'phone' => '9822445566',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $order = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'order_number' => 'ORD/26-27/0050',
            'order_type' => 'custom',
            'require_artwork_approval' => false,
            'status' => 'confirmed',
            'total_amount' => 10000,
            'balance_amount' => 10000,
        ]);

        $updated = app(OrderService::class)->updateStatus($order, 'in_production');

        $this->assertEquals('in_production', $updated->status);
        $this->assertNotNull($updated->in_production_at);
    }

    public function test_order_screens_and_http_store_enforce_tenancy_and_render_cleanly(): void
    {
        $this->actingAs($this->user);

        $this->get('/orders')->assertStatus(200);
        $this->get('/orders/create')->assertStatus(200);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST/26-27/0010',
            'company_name' => 'Larsen & Toubro Ltd',
            'contact_person' => 'Sandeep Kulkarni',
            'phone' => '9822990011',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $response = $this->post('/orders', [
            'customer_id' => $customer->id,
            'po_number' => 'PO-LT-2026-01',
            'order_type' => 'custom',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'product_name_snapshot' => $this->product->name,
                    'sku_snapshot' => $this->product->sku,
                    'uom' => 'PCS',
                    'print_position_name' => 'Left Chest',
                    'quantity' => 50,
                    'unit_price' => 400,
                    'hsn_code' => '6105',
                    'gst_rate' => 12,
                ],
            ],
        ]);

        $order = Order::where('po_number', 'PO-LT-2026-01')->firstOrFail();
        $response->assertRedirect("/orders/{$order->id}");
        $this->get("/orders/{$order->id}")->assertStatus(200);
        $this->assertEquals(22400.00, (float) $order->total_amount);

        // Cross-company customer must be rejected
        $otherCompany = Company::create([
            'name' => 'Foreign Orders Co',
            'slug' => 'foreign-orders-co',
            'email' => 'foreign@orders.com',
            'phone' => '9000000088',
            'status' => 'active',
        ]);

        $foreignCustomer = Customer::create([
            'company_id' => $otherCompany->id,
            'customer_code' => 'CUST/26-27/9999',
            'company_name' => 'Foreign Client',
            'contact_person' => 'John Doe',
            'phone' => '9000000099',
            'status' => 'active',
        ]);

        $this->post('/orders', [
            'customer_id' => $foreignCustomer->id,
            'items' => [
                ['product_name_snapshot' => 'X', 'quantity' => 1, 'unit_price' => 100],
            ],
        ])->assertSessionHasErrors('customer_id');
    }

    public function test_optional_artwork_proof_versions_and_approval_flow(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST/26-27/0020',
            'company_name' => 'Kirloskar Brothers',
            'contact_person' => 'Vikas Patwardhan',
            'phone' => '9822556677',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $order = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'order_number' => 'ORD/26-27/0020',
            'order_type' => 'custom',
            'status' => 'confirmed',
            'total_amount' => 15000,
            'balance_amount' => 15000,
        ]);

        $this->post("/orders/{$order->id}/artworks", [
            'title' => 'Front Chest Embroidery v1',
            'notes' => '3.5 inch width, Royal Blue thread',
        ])->assertSessionHasNoErrors();

        $this->post("/orders/{$order->id}/artworks", [
            'title' => 'Front Chest Embroidery v2',
            'notes' => 'Adjusted spacing',
        ])->assertSessionHasNoErrors();

        $proofV2 = $order->artworkProofs()->where('version_number', 2)->firstOrFail();

        $this->post("/orders/{$order->id}/artworks/{$proofV2->id}/approve", [
            'client_approved_by' => 'Vikas Patwardhan',
            'approval_channel' => 'whatsapp',
        ])->assertSessionHasNoErrors();

        $this->assertEquals('approved', $proofV2->fresh()->status);
        $this->assertNotNull($order->fresh()->artwork_approved_at);
    }

    public function test_production_stages_and_job_work_vendor_tracking(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST/26-27/0021',
            'company_name' => 'Bharat Forge Ltd',
            'contact_person' => 'Sanjay Kale',
            'phone' => '9822667788',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $order = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'order_number' => 'ORD/26-27/0021',
            'order_type' => 'custom',
            'status' => 'in_production',
            'total_amount' => 25000,
            'balance_amount' => 25000,
        ]);

        $stageMasterId = DB::table('masters_production_stages')->where('company_id', $this->company->id)->value('id');
        $vendorId = DB::table('masters_vendors')->where('company_id', $this->company->id)->value('id');

        $this->post("/orders/{$order->id}/production-stages", [
            'production_stage_id' => $stageMasterId,
            'vendor_id' => $vendorId,
            'target_date' => '2026-12-10',
        ])->assertSessionHasNoErrors();

        $stage = $order->productionStages()->firstOrFail();
        $this->assertEquals($vendorId, $stage->vendor_id);

        $this->put("/orders/{$order->id}/production-stages/{$stage->id}", [
            'status' => 'completed',
        ])->assertSessionHasNoErrors();

        $this->assertEquals('completed', $stage->fresh()->status);
        $this->assertNotNull($stage->fresh()->completed_at);
    }

    public function test_payment_ledger_receipts_balance_recalculation_and_voiding(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST/26-27/0030',
            'company_name' => 'Tata Technologies',
            'contact_person' => 'Anil Sharma',
            'phone' => '9822778899',
            'state_code' => '27',
            'status' => 'active',
        ]);

        $order = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'order_number' => 'ORD/26-27/0030',
            'order_type' => 'custom',
            'status' => 'confirmed',
            'total_amount' => 10000,
            'paid_amount' => 0,
            'balance_amount' => 10000,
            'payment_status' => 'pending',
        ]);

        // Reject amount <= 0
        $this->post("/orders/{$order->id}/payments", [
            'payment_type' => 'advance',
            'amount' => 0,
            'payment_date' => '2026-12-04',
        ])->assertSessionHasErrors('amount');

        // Record 50% advance
        $this->post("/orders/{$order->id}/payments", [
            'payment_type' => 'advance',
            'amount' => 5000,
            'payment_date' => '2026-12-04',
            'transaction_reference' => 'UTR-ADV-1001',
        ])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertEquals(5000.00, (float) $order->paid_amount);
        $this->assertEquals(5000.00, (float) $order->balance_amount);
        $this->assertEquals('advance_paid', $order->payment_status);

        // Record 50% balance
        $this->post("/orders/{$order->id}/payments", [
            'payment_type' => 'balance',
            'amount' => 5000,
            'payment_date' => '2026-12-05',
            'transaction_reference' => 'UTR-BAL-1002',
        ])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertEquals(10000.00, (float) $order->paid_amount);
        $this->assertEquals(0.00, (float) $order->balance_amount);
        $this->assertEquals('fully_paid', $order->payment_status);

        // Void second receipt -> balance reverts to 5000
        $secondReceipt = $order->payments()->where('transaction_reference', 'UTR-BAL-1002')->firstOrFail();
        $this->delete("/orders/{$order->id}/payments/{$secondReceipt->id}")->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertEquals(5000.00, (float) $order->balance_amount);
        $this->assertEquals('advance_paid', $order->payment_status);
    }

    public function test_partial_and_final_dispatch_challan_generation_and_pdf_download(): void
    {
        $this->actingAs($this->user);

        $customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_code' => 'CUST/26-27/0031',
            'company_name' => 'Cummins India Ltd',
            'contact_person' => 'Ritu Kulkarni',
            'phone' => '9822889900',
            'state_code' => '27',
            'shipping_address' => 'Kothrud, Pune',
            'pincode' => '411038',
            'status' => 'active',
        ]);

        $order = Order::create([
            'company_id' => $this->company->id,
            'customer_id' => $customer->id,
            'created_by_id' => $this->user->id,
            'order_number' => 'ORD/26-27/0031',
            'order_type' => 'custom',
            'status' => 'ready_for_dispatch',
            'total_amount' => 20000,
            'balance_amount' => 10000,
        ]);

        $order->items()->create([
            'company_id' => $this->company->id,
            'product_id' => $this->product->id,
            'product_name_snapshot' => $this->product->name,
            'sku_snapshot' => $this->product->sku,
            'uom' => 'PCS',
            'print_position_name' => 'Left Chest',
            'quantity' => 100,
            'unit_price' => 200,
            'taxable_amount' => 20000,
            'tax_amount' => 0,
            'total_amount' => 20000,
        ]);

        // Dispatch Queue screen renders cleanly
        $this->get('/orders/dispatch-queue')->assertStatus(200);

        // Partial batch dispatch
        $this->post("/orders/{$order->id}/dispatches", [
            'dispatch_type' => 'partial',
            'dispatch_date' => '2026-12-06',
            'courier_name' => 'Blue Dart Express',
            'tracking_number' => 'BD-998877',
            'boxes_count' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertEquals('partially_dispatched', $order->fresh()->status);

        // Final batch dispatch
        $this->post("/orders/{$order->id}/dispatches", [
            'dispatch_type' => 'final',
            'dispatch_date' => '2026-12-07',
            'courier_name' => 'DTDC Courier',
            'tracking_number' => 'DT-112233',
            'boxes_count' => 3,
        ])->assertSessionHasNoErrors();

        $this->assertEquals('dispatched', $order->fresh()->status);

        $finalDispatch = $order->dispatches()->where('dispatch_type', 'final')->firstOrFail();
        $this->assertStringStartsWith('DC/', $finalDispatch->challan_number);

        // PDF download returns %PDF-
        $pdfResponse = $this->get("/orders/{$order->id}/dispatches/{$finalDispatch->id}/pdf");
        $pdfResponse->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Mark delivered
        $this->post("/orders/{$order->id}/dispatches/{$finalDispatch->id}/delivered", [
            'recipient_name' => 'Security Gate #2',
        ])->assertSessionHasNoErrors();

        $this->assertEquals('delivered', $order->fresh()->status);
    }
}
