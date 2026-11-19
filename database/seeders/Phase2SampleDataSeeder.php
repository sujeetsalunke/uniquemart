<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomizationOption;
use App\Models\Product;
use App\Models\ProductBulkPricing;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class Phase2SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();
        if (! $company) {
            return;
        }

        $user = User::where('company_id', $company->id)->first();
        $customer = Customer::where('company_id', $company->id)->first();

        // 1. Categories
        $catApparel = ProductCategory::firstOrCreate([
            'company_id' => $company->id,
            'name' => 'Corporate Apparel & Uniforms',
        ], [
            'slug' => 'corporate-apparel-uniforms',
            'is_active' => true,
        ]);

        $catDrinkware = ProductCategory::firstOrCreate([
            'company_id' => $company->id,
            'name' => 'Drinkware & Flasks',
        ], [
            'slug' => 'drinkware-flasks',
            'is_active' => true,
        ]);

        $catFestive = ProductCategory::firstOrCreate([
            'company_id' => $company->id,
            'name' => 'Festive Gift Hampers',
        ], [
            'slug' => 'festive-gift-hampers',
            'is_active' => true,
        ]);

        // 2. Customization Options
        $optScreen = CustomizationOption::firstOrCreate([
            'company_id' => $company->id,
            'name' => 'Single Color Screen Printing',
        ], [
            'type' => 'screen_printing',
            'setup_cost' => 500.00,
            'unit_cost' => 20.00,
            'is_active' => true,
        ]);

        $optEmbroidery = CustomizationOption::firstOrCreate([
            'company_id' => $company->id,
            'name' => 'Chest Embroidery Logo',
        ], [
            'type' => 'embroidery',
            'setup_cost' => 750.00,
            'unit_cost' => 45.00,
            'is_active' => true,
        ]);

        $optLaser = CustomizationOption::firstOrCreate([
            'company_id' => $company->id,
            'name' => 'Precision Laser Engraving',
        ], [
            'type' => 'laser_engraving',
            'setup_cost' => 350.00,
            'unit_cost' => 15.00,
            'is_active' => true,
        ]);

        // 3. Products with Variants and Bulk Pricing
        $polo = Product::firstOrCreate([
            'company_id' => $company->id,
            'sku' => 'TSH-POLO-001',
        ], [
            'category_id' => $catApparel->id,
            'name' => 'Premium Bio-Washed Polo T-Shirt (240 GSM)',
            'slug' => 'premium-bio-washed-polo-t-shirt-240-gsm',
            'hsn_code' => '6105',
            'gst_rate' => 18.00,
            'base_cost' => 180.00,
            'selling_price' => 380.00,
            'moq' => 50,
            'short_description' => 'Heavyweight 240 GSM 100% combed cotton pique polo t-shirt with ribbed collar.',
            'is_active' => true,
        ]);

        ProductVariant::firstOrCreate([
            'company_id' => $company->id,
            'product_id' => $polo->id,
            'variant_sku' => 'TSH-POLO-001-BLK-L',
        ], [
            'color' => 'Classic Black',
            'size' => 'L',
            'price_modifier' => 0.00,
            'stock_quantity' => 250,
        ]);

        ProductVariant::firstOrCreate([
            'company_id' => $company->id,
            'product_id' => $polo->id,
            'variant_sku' => 'TSH-POLO-001-NVY-XL',
        ], [
            'color' => 'Navy Blue',
            'size' => 'XL',
            'price_modifier' => 20.00,
            'stock_quantity' => 180,
        ]);

        ProductBulkPricing::firstOrCreate([
            'company_id' => $company->id,
            'product_id' => $polo->id,
            'min_qty' => 100,
        ], [
            'max_qty' => 499,
            'discount_type' => 'percentage',
            'discount_value' => 8.00,
        ]);

        ProductBulkPricing::firstOrCreate([
            'company_id' => $company->id,
            'product_id' => $polo->id,
            'min_qty' => 500,
        ], [
            'max_qty' => null,
            'discount_type' => 'percentage',
            'discount_value' => 15.00,
        ]);

        // Product 2: Tumbler
        $tumbler = Product::firstOrCreate([
            'company_id' => $company->id,
            'sku' => 'BOT-SS-500',
        ], [
            'category_id' => $catDrinkware->id,
            'name' => 'Vacuum Insulated Stainless Steel Tumbler 500ml',
            'slug' => 'vacuum-insulated-stainless-steel-tumbler-500ml',
            'hsn_code' => '9617',
            'gst_rate' => 18.00,
            'base_cost' => 220.00,
            'selling_price' => 450.00,
            'moq' => 25,
            'short_description' => 'Double-walled 304 food-grade stainless steel flask keeps drinks hot for 12h, cold for 24h.',
            'is_active' => true,
        ]);

        // 4. Sample Quotation (if customer exists)
        if ($customer && $user) {
            $existingQuote = Quotation::where('company_id', $company->id)->first();
            if (! $existingQuote) {
                $subtotal = (100 * 380) + 500 + (20 * 100); // 38,000 + 500 + 2000 = 40,500
                $tax = ($subtotal * 18) / 100; // 7,290
                $total = $subtotal + $tax; // 47,790

                $quotation = Quotation::create([
                    'company_id' => $company->id,
                    'customer_id' => $customer->id,
                    'created_by_id' => $user->id,
                    'quotation_number' => 'QT/26-27/0001',
                    'version_number' => 1,
                    'acceptance_token' => Str::random(40),
                    'is_igst' => false,
                    'internal_approval_status' => 'not_required',
                    'customer_acceptance' => 'sent',
                    'subtotal_amount' => $subtotal,
                    'tax_amount' => $tax,
                    'total_amount' => $total,
                    'valid_until' => now()->addDays(15)->toDateString(),
                    'terms_and_conditions_snapshot' => "1. 50% Advance with Purchase Order, 50% before dispatch.\n2. Delivery within 10-12 business days from digital artwork proof sign-off.\n3. Sample approval required prior to full bulk run.",
                ]);

                QuotationItem::create([
                    'company_id' => $company->id,
                    'quotation_id' => $quotation->id,
                    'product_id' => $polo->id,
                    'customization_option_id' => $optScreen->id,
                    'product_name_snapshot' => $polo->name,
                    'sku_snapshot' => $polo->sku,
                    'quantity' => 100,
                    'unit_price' => 380.00,
                    'discount_percent' => 0,
                    'customization_setup_cost' => 500.00,
                    'customization_unit_cost' => 20.00,
                    'hsn_code' => '6105',
                    'gst_rate' => 18.00,
                    'taxable_amount' => $subtotal,
                    'cgst_amount' => $tax / 2,
                    'sgst_amount' => $tax / 2,
                    'igst_amount' => 0,
                    'tax_amount' => $tax,
                    'total_amount' => $total,
                ]);
            }
        }
    }
}
