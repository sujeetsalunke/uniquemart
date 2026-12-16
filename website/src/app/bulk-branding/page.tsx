import type { Metadata } from 'next';
import Link from 'next/link';
import { getBootstrapData } from '@/lib/crm-api';
import { ProcurementTrustSection } from '@/components/ProcurementTrustSection';
import { BulkQuoteInlineForm } from '@/components/BulkQuoteInlineForm';
import { buttonClasses } from '@/components/ui/Button';

export const metadata: Metadata = {
  title: 'Bulk Ordering & In-House Branding Capabilities',
  description:
    'Learn how Unique World handles bulk corporate gifting orders: 24-hour digital mockups, physical pre-production samples, in-house embroidery, laser engraving, UV printing, and pan-India GST dispatch.',
  alternates: {
    canonical: '/bulk-branding',
  },
};

const BRANDING_SPECS = [
  {
    method: 'Computerized Embroidery',
    idealFor: 'Polo T-Shirts, Hoodies, Jackets, Caps, Backpacks',
    moq: '25+ Units',
    turnaround: '4–6 Business Days',
    finish: 'Multi-color high-density thread stitch',
  },
  {
    method: 'Fiber Laser Engraving',
    idealFor: 'Stainless Steel Flasks, Tumblers, Metal Pens, Keychains',
    moq: '25+ Units',
    turnaround: '3–5 Business Days',
    finish: 'Permanent scratch-proof metallic etch',
  },
  {
    method: 'UV Flatbed Printing',
    idealFor: 'Diaries, Powerbanks, Gift Boxes, Desk Organizers',
    moq: '25+ Units',
    turnaround: '3–5 Business Days',
    finish: 'Full-color CMYK + raised tactile ink',
  },
  {
    method: 'Screen & DTF Transfer',
    idealFor: 'Jute Bags, Cotton Totes, Event T-Shirts',
    moq: '50+ Units',
    turnaround: '3–5 Business Days',
    finish: 'Vibrant crisp logo on fabric & canvas',
  },
  {
    method: 'Custom Kit Packaging',
    idealFor: 'Employee Welcome Kits, Diwali Festive Hampers',
    moq: '25+ Kits',
    turnaround: '5–7 Business Days',
    finish: 'Die-cut EVA foam inserts & branded sleeves',
  },
];

export default async function BulkBrandingPage() {
  const bootstrap = await getBootstrapData();

  return (
    <div className="bg-white">
      {/* Page Header */}
      <section className="bg-[#F3F5F7] border-b border-[#E2E4E7] py-10 sm:py-14">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-end justify-between gap-6">
          <div className="space-y-2 max-w-2xl">
            <p className="text-sm font-heading font-semibold text-[#0077B6]">
              In-House Production Studio
            </p>
            <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
              Bulk Ordering &amp; In-House Logo Branding
            </h1>
            <p className="text-sm sm:text-base text-[#5D5E61] leading-relaxed">
              From 24-hour digital mockups and physical pre-production samples to precision branding and pan-India GST dispatch.
            </p>
          </div>
          <div className="flex flex-wrap gap-3 shrink-0">
            <Link href="/products" className={buttonClasses('secondary', 'md')}>
              Browse Catalog
            </Link>
            <Link href="/quote" className={buttonClasses('primary', 'md')}>
              Request Sample &amp; Bulk Quote
            </Link>
          </div>
        </div>
      </section>

      {/* Main 2-Section Infographic + Workflow & Branding */}
      <ProcurementTrustSection company={bootstrap.company} />

      {/* Branding Matrix Table */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-16 space-y-6">
        <div className="space-y-1">
          <h2 className="font-heading text-2xl sm:text-[28px] font-bold text-[#181A1C]">
            Branding Technique &amp; Turnaround Guide
          </h2>
          <p className="text-sm sm:text-[15px] text-[#66686D]">
            Standard production timelines after digital mockup and sample approval.
          </p>
        </div>

        <div className="overflow-x-auto rounded-xl border border-[#E2E4E7] bg-white">
          <table className="w-full text-left border-collapse text-sm">
            <thead>
              <tr className="bg-[#F3F5F7] border-b border-[#E2E4E7] text-[#181A1C] font-heading">
                <th className="py-3.5 px-4 font-bold">Branding Method</th>
                <th className="py-3.5 px-4 font-bold">Ideal Merchandise</th>
                <th className="py-3.5 px-4 font-bold">MOQ</th>
                <th className="py-3.5 px-4 font-bold">Turnaround</th>
                <th className="py-3.5 px-4 font-bold">Finish</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[#E2E4E7] text-[#5D5E61]">
              {BRANDING_SPECS.map((row) => (
                <tr key={row.method} className="hover:bg-[#F3F5F7]/60 transition-colors">
                  <td className="py-3.5 px-4 font-heading font-semibold text-[#181A1C]">{row.method}</td>
                  <td className="py-3.5 px-4">{row.idealFor}</td>
                  <td className="py-3.5 px-4 font-semibold text-[#0D632E] tabular-nums">{row.moq}</td>
                  <td className="py-3.5 px-4 tabular-nums">{row.turnaround}</td>
                  <td className="py-3.5 px-4">{row.finish}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>

      {/* Inline Sample & Bulk GST Quote Form */}
      <BulkQuoteInlineForm
        phone={bootstrap.company?.phone || '+91 98765 43210'}
        email={bootstrap.company?.email || 'sales@uniqueworldstore.in'}
      />
    </div>
  );
}
