import type { Metadata } from 'next';
import { getBootstrapData } from '@/lib/crm-api';

export const metadata: Metadata = {
  title: 'Terms & Conditions',
  alternates: { canonical: '/terms' },
};

export default async function TermsPage() {
  const bootstrap = await getBootstrapData();
  const brandName = bootstrap.company?.name || 'Unique World';

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-6">
      <div className="border-b border-[#E2E4E7] pb-5 space-y-1">
        <p className="text-sm font-heading font-semibold text-[#0077B6]">B2B Commercial Terms</p>
        <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">Terms &amp; Conditions</h1>
      </div>

      <div className="space-y-4 text-sm sm:text-[15px] text-[#5D5E61] leading-relaxed">
        <p>
          All bulk quotations issued by {brandName} are valid for 15 days unless specified otherwise and are subject to minimum order quantities (MOQ) and applicable GST rates.
        </p>
        <h2 className="font-heading font-bold text-lg text-[#181A1C] pt-2">1. Digital Mockup &amp; Sample Approval</h2>
        <p>
          Bulk branding production commences only after written sign-off on the digital logo mockup or pre-production physical sample.
        </p>
        <h2 className="font-heading font-bold text-lg text-[#181A1C] pt-2">2. Dispatch &amp; Delivery</h2>
        <p>
          Standard production lead times are 3–7 business days post-approval, depending on customization method and order volume.
        </p>
      </div>
    </div>
  );
}
