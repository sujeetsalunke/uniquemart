import type { Metadata } from 'next';
import Link from 'next/link';
import { CheckCircle2 } from 'lucide-react';
import { getBootstrapData } from '@/lib/crm-api';
import { ProcurementTrustSection } from '@/components/ProcurementTrustSection';
import { buttonClasses } from '@/components/ui/Button';

export const metadata: Metadata = {
  title: 'About Unique World — B2B Corporate Gifting & Apparel',
  description:
    'Learn about Unique World, our in-house logo branding studio, physical sample process, and pan-India GST-compliant corporate gifting fulfillment.',
  alternates: { canonical: '/about' },
};

const HIGHLIGHTS = [
  'Direct Factory & Authorized Brand Sourcing',
  'In-House Computerized Embroidery, Laser & UV Studio',
  '24-Hour Digital Logo Mockups & Pre-Production Samples',
  '100% GST-Compliant Invoicing & Multi-Location Dispatch',
];

export default async function AboutPage() {
  const bootstrap = await getBootstrapData();
  const brandName = bootstrap.company?.name || 'Unique World';

  return (
    <div className="bg-white">
      <section className="bg-[#F3F5F7] border-b border-[#E2E4E7] py-12 sm:py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div className="lg:col-span-7 space-y-4">
            <span className="inline-flex items-center px-3 py-1 rounded-full bg-[#FDECEC] text-[#8F1419] font-heading text-xs font-semibold">
              About {brandName}
            </span>
            <h1 className="font-heading text-3xl sm:text-5xl font-bold text-[#181A1C] leading-tight">
              Your Single-Window Corporate Gifting &amp; Branded Apparel Partner
            </h1>
            <p className="text-base text-[#5D5E61] leading-relaxed">
              {bootstrap.company?.tagline ||
                'We help HR, Procurement, and Marketing teams across India curate, brand, and deliver employee welcome kits, custom apparel, and festive hampers at scale.'}
            </p>
            <div className="flex flex-wrap gap-3 pt-2">
              <Link href="/products" className={buttonClasses('primary', 'md')}>
                Explore Merchandise
              </Link>
              <Link href="/bulk-branding" className={buttonClasses('secondary', 'md')}>
                View Branding Studio
              </Link>
            </div>
          </div>

          <div className="lg:col-span-5 rounded-2xl border border-[#E2E4E7] bg-white p-6 space-y-4">
            <h2 className="font-heading font-bold text-lg text-[#181A1C]">Why Procurement Teams Choose Us</h2>
            <ul className="space-y-3">
              {HIGHLIGHTS.map((item) => (
                <li key={item} className="flex items-start gap-2.5 text-sm text-[#5D5E61]">
                  <CheckCircle2 className="w-4 h-4 text-[#159A49] shrink-0 mt-0.5" />
                  <span>{item}</span>
                </li>
              ))}
            </ul>
          </div>
        </div>
      </section>

      <ProcurementTrustSection company={bootstrap.company} />
    </div>
  );
}
