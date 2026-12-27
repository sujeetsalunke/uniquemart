import { describe, expect, it } from 'vitest';
import { calculateBulkPricing } from '@/lib/pricing';
import { isValidIndianPhone, validateQuickEnquiry } from '@/lib/validators';
import type { CustomizationOptionItem, ProductBulkTier } from '@/types/crm';

const tiers: ProductBulkTier[] = [
  { id: 1, min_qty: 50, max_qty: 99, discount_type: 'percentage', discount_value: 5 },
  { id: 2, min_qty: 100, max_qty: null, discount_type: 'flat_price', discount_value: 340 },
];

const embroidery: CustomizationOptionItem = {
  id: 1,
  name: 'Computerized Embroidery',
  category: 'Apparel',
  additional_cost: 35,
  setup_fee: 500,
  min_qty: 25,
};

describe('calculateBulkPricing', () => {
  it('flags qty below MOQ as invalid and calculates at MOQ floor', () => {
    const res = calculateBulkPricing(380, 10, 50, tiers);
    expect(res.isValidQty).toBe(false);
    expect(res.qty).toBe(50);
    expect(res.discountedUnitPrice).toBe(361); // 5% off 380
    expect(res.perUnitSavings).toBe(19);
  });

  it('applies flat_price slab and branding setup + unit cost accurately', () => {
    const res = calculateBulkPricing(380, 150, 50, tiers, embroidery);
    expect(res.isValidQty).toBe(true);
    expect(res.discountedUnitPrice).toBe(340);
    expect(res.effectiveUnitPrice).toBe(375); // 340 + 35
    expect(res.subtotal).toBe(375 * 150 + 500);
    expect(res.totalSavings).toBe(40 * 150);
  });
});

describe('validators', () => {
  it('validates Indian 10-digit mobile numbers with or without +91', () => {
    expect(isValidIndianPhone('+91 9876543210')).toBe(true);
    expect(isValidIndianPhone('9876543210')).toBe(true);
    expect(isValidIndianPhone('1234567890')).toBe(false);
  });

  it('blocks quick enquiry below MOQ or invalid phone', () => {
    const errs = validateQuickEnquiry({
      name: 'A',
      phone: '12345',
      email: 'bad-email',
      qty: 10,
      moq: 50,
    });
    expect(errs.name).toBeDefined();
    expect(errs.phone).toBeDefined();
    expect(errs.email).toBeDefined();
    expect(errs.qty).toBeDefined();
  });

  it('blocks quantities the CRM cannot accept', () => {
    const fields = { name: 'QA Contact', phone: '9876543210', email: '', moq: 1 };
    for (const qty of [1.5, 1_000_001, NaN]) {
      expect(validateQuickEnquiry({ ...fields, qty }).qty).toBeDefined();
    }
    expect(validateQuickEnquiry({ ...fields, qty: 1_000_000 }).qty).toBeUndefined();
  });
});
