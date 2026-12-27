export function buildQuickEnquiryPayload(input: {
  name: string;
  companyName: string;
  phone: string;
  email: string;
  marketingOptIn: boolean;
  isSampleRequest: boolean;
  notes: string;
  honeypot: string;
  productId: number;
  qty: number;
  selectedColor: string | null;
  selectedSize: string | null;
  brandingType: string | null;
  printPosition: string | null;
}) {
  const brandingNotes = [
    input.selectedColor && `Color: ${input.selectedColor}`,
    input.selectedSize && `Size: ${input.selectedSize}`,
    input.brandingType && `Branding: ${input.brandingType}`,
    input.printPosition && `Position: ${input.printPosition}`,
  ].filter(Boolean).join(', ');

  return {
    website_url: input.honeypot,
    contact_name: input.name.trim(),
    company_name: input.companyName.trim() || input.name.trim(),
    phone: input.phone.trim(),
    email: input.email.trim() || undefined,
    marketing_opt_in: !!input.email.trim() && input.marketingOptIn,
    is_sample_request: input.isSampleRequest,
    notes: input.notes.trim() || undefined,
    items: [{ product_id: input.productId, quantity: input.qty, branding_notes: brandingNotes || undefined }],
  };
}
