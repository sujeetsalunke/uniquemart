import type { Metadata } from 'next';
import { getBootstrapData } from '@/lib/crm-api';

export const metadata: Metadata = {
  title: 'Privacy Policy',
  alternates: { canonical: '/privacy-policy' },
};

export default async function PrivacyPolicyPage() {
  const bootstrap = await getBootstrapData();
  const brandName = bootstrap.company?.name || 'Unique World';
  const email = bootstrap.company?.email || 'sales@uniqueworldstore.in';

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-6">
      <div className="border-b border-[#E2E4E7] pb-5 space-y-1">
        <p className="text-sm font-heading font-semibold text-[#0077B6]">Legal &amp; Compliance</p>
        <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">Privacy Policy</h1>
      </div>

      <div className="space-y-4 text-sm sm:text-[15px] text-[#5D5E61] leading-relaxed">
        <p>
          {brandName} collects business contact details, GSTIN information, and uploaded brand artwork solely to prepare corporate gifting quotations, digital mockups, and fulfill B2B orders.
        </p>
        <h2 className="font-heading font-bold text-lg text-[#181A1C] pt-2">1. Use of Artwork &amp; Logos</h2>
        <p>
          All uploaded company logos and artwork files are used strictly for your requested mockups and production runs and are never shared with unrelated third parties.
        </p>
        <h2 className="font-heading font-bold text-lg text-[#181A1C] pt-2">2. Data Requests</h2>
        <p>
          For privacy or data removal inquiries, please contact our team at{' '}
          <a href={`mailto:${email}`} className="text-[#0077B6] font-semibold hover:underline">
            {email}
          </a>.
        </p>
      </div>
    </div>
  );
}
