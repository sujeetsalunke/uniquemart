<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBulkPricing;

class ProductService
{
    /**
     * Calculate effective unit price for a product given quantity and variant modifier.
     */
    public function calculateUnitPrice(Product $product, int $quantity, ?float $variantPriceModifier = 0.00): float
    {
        $basePrice = (float) $product->selling_price + ($variantPriceModifier ?? 0.00);

        // Check for Volume Quantity Tier Discount
        $tier = ProductBulkPricing::where('company_id', $product->company_id)
            ->where('product_id', $product->id)
            ->where('min_qty', '<=', $quantity)
            ->where(function ($query) use ($quantity) {
                $query->whereNull('max_qty')->orWhere('max_qty', '>=', $quantity);
            })
            ->orderBy('min_qty', 'desc')
            ->first();

        if (! $tier) {
            return $basePrice;
        }

        if ($tier->discount_type === 'flat_price') {
            return (float) $tier->discount_value;
        }

        // Percentage discount
        $discountAmount = ($basePrice * (float) $tier->discount_value) / 100;

        return max(0, $basePrice - $discountAmount);
    }
}
