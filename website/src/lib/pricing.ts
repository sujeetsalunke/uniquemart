import type { CustomizationOptionItem, ProductBulkTier } from '@/types/crm';

export interface PricingCalculationResult {
  qty: number;
  isValidQty: boolean;
  baseUnitPrice: number;
  discountedUnitPrice: number;
  brandingUnitCost: number;
  brandingSetupFee: number;
  effectiveUnitPrice: number;
  perUnitSavings: number;
  totalSavings: number;
  subtotal: number;
  matchedTier: ProductBulkTier | null;
}

export function calculateBulkPricing(
  basePrice: number,
  qty: number,
  moq: number,
  bulkTiers: ProductBulkTier[] = [],
  brandingOption: CustomizationOptionItem | null = null
): PricingCalculationResult {
  const safeMoq = Math.max(1, moq || 1);
  const isValidQty = Number.isFinite(qty) && qty >= safeMoq;
  const effectiveQty = isValidQty ? Math.floor(qty) : safeMoq;

  const sortedTiers = [...bulkTiers].sort((a, b) => b.min_qty - a.min_qty);
  const matchedTier =
    sortedTiers.find(
      (tier) =>
        effectiveQty >= tier.min_qty &&
        (tier.max_qty === null || tier.max_qty === undefined || effectiveQty <= tier.max_qty)
    ) || null;

  let discountedUnitPrice = Number(basePrice);
  if (matchedTier) {
    if (matchedTier.discount_type === 'percentage') {
      discountedUnitPrice = Number((basePrice * (1 - matchedTier.discount_value / 100)).toFixed(2));
    } else if (matchedTier.discount_type === 'flat_price') {
      discountedUnitPrice = Number(Math.max(0, matchedTier.discount_value).toFixed(2));
    }
  }

  const brandingUnitCost = brandingOption ? Number(brandingOption.unit_cost ?? brandingOption.additional_cost ?? 0) : 0;
  const brandingSetupFee = brandingOption ? Number(brandingOption.setup_cost ?? brandingOption.setup_fee ?? 0) : 0;

  const effectiveUnitPrice = Number((discountedUnitPrice + brandingUnitCost).toFixed(2));
  const perUnitSavings = Number(Math.max(0, basePrice - discountedUnitPrice).toFixed(2));
  const totalSavings = Number((perUnitSavings * effectiveQty).toFixed(2));
  const subtotal = Number((effectiveUnitPrice * effectiveQty + brandingSetupFee).toFixed(2));

  return {
    qty: effectiveQty,
    isValidQty,
    baseUnitPrice: Number(basePrice),
    discountedUnitPrice,
    brandingUnitCost,
    brandingSetupFee,
    effectiveUnitPrice,
    perUnitSavings,
    totalSavings,
    subtotal,
    matchedTier,
  };
}
