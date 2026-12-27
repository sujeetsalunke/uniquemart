import { describe, expect, it } from 'vitest';
import { buildQuickEnquiryPayload } from '@/lib/quick-enquiry';

const input = {
  name: ' QA Contact ', companyName: ' QA Company ', phone: '9000000002', email: 'qa@example.test',
  marketingOptIn: true, isSampleRequest: false, notes: '', honeypot: '', productId: 12, qty: 50,
  selectedColor: 'Blue', selectedSize: 'M', brandingType: 'Print', printPosition: 'Front',
};

describe('quick enquiry payload', () => {
  it('sends the CRM quantity and preserves branding details', () => {
    const payload = buildQuickEnquiryPayload(input);
    expect(payload.company_name).toBe('QA Company');
    expect(payload.items).toEqual([{ product_id: 12, quantity: 50, branding_notes: 'Color: Blue, Size: M, Branding: Print, Position: Front' }]);
    expect(payload.marketing_opt_in).toBe(true);
  });

  it('uses the contact name when company is omitted and requires email for opt-in', () => {
    const payload = buildQuickEnquiryPayload({ ...input, companyName: '', email: '', selectedColor: null,
      selectedSize: null, brandingType: null, printPosition: null });
    expect(payload.company_name).toBe('QA Contact');
    expect(payload.email).toBeUndefined();
    expect(payload.marketing_opt_in).toBe(false);
    expect(payload.items[0].branding_notes).toBeUndefined();
  });
});
