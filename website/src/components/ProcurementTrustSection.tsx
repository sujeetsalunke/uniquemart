import Link from 'next/link';
import { Check, Mail, MessageCircle, Phone } from 'lucide-react';
import type { CompanyProfile } from '@/types/crm';

const BRANDING_METHODS = [
  { name: 'Computerized Embroidery', desc: 'Polos, jackets, caps, and backpacks with multi-color stitch accuracy.' },
  { name: 'Fiber Laser Engraving', desc: 'Permanent precision etching on stainless steel flasks, metal pens, and plaques.' },
  { name: 'UV Flatbed Printing', desc: 'Full-color raised branding on diaries, powerbanks, and corporate gift boxes.' },
  { name: 'Custom Kit Packaging', desc: 'Die-cut foam inserts, rigid magnetic boxes, and branded welcome sleeves.' },
];

const PROCUREMENT_STEPS = [
  {
    step: '01',
    title: 'Select Merchandise',
    detail: 'Pick ready-to-brand apparel, drinkware, bags, or gift hampers starting at MOQ 25+.',
  },
  {
    step: '02',
    title: '24-Hr Logo Mockup',
    detail: 'Receive a digital logo placement proof within 24 hours and approve a physical sample.',
  },
  {
    step: '03',
    title: 'In-House Production',
    detail: 'Precision embroidery, laser engraving, UV printing, and multi-point quality inspection.',
  },
  {
    step: '04',
    title: 'Pan-India GST Dispatch',
    detail: 'Trackable bulk delivery to your office or individual employee doorsteps with GST billing.',
  },
];

const TRUST_HIGHLIGHTS = [
  'Direct Factory & Brand Sourcing',
  'Pre-Production Physical Samples',
  '100% GST Compliant Billing',
  'Dedicated Account Coordinator',
];

export function ProcurementTrustSection({ company }: { company: CompanyProfile | null }) {
  const phone = company?.phone || '+91 98765 43210';
  const email = company?.email || 'sales@uniqueworld.in';
  const waDigits = (company?.whatsapp || phone).replace(/\D/g, '');

  return (
    <section className="bg-white border-t border-[#E2E4E7] py-12 sm:py-14">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        {/* Centered Gold-Lined Heading */}
        <div className="space-y-2 text-center">
          <div className="flex items-center justify-center gap-4">
            <span className="h-[1.5px] flex-1 max-w-[100px] bg-[#F5B800]" aria-hidden="true" />
            <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#0B192C]">
              Built for Corporate Procurement Teams
            </h2>
            <span className="h-[1.5px] flex-1 max-w-[100px] bg-[#F5B800]" aria-hidden="true" />
          </div>
          <p className="text-sm sm:text-[15px] text-[#66686D] max-w-2xl mx-auto">
            In-house logo branding, physical sample approval, and pan-India GST dispatch under one roof.
          </p>
        </div>

        {/* 2-Section Split: Infographic (Left) + Detailed Content (Right) */}
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
          {/* Section 1: Bespoke Procurement Infographic */}
          <div className="lg:col-span-5">
            <div className="rounded-2xl border border-[#E2E4E7] bg-[#F8FAFC] p-4 shadow-xs">
              <img
                src="/images/procurement-infographic.jpg"
                alt="Unique World 4-stage corporate bulk ordering workflow: Select, Mockup, Branding, and Pan-India GST Dispatch"
                width={1024}
                height={1024}
                className="w-full h-auto rounded-xl object-contain"
              />
            </div>
          </div>

          {/* Section 2: Structured Procurement & Branding Content */}
          <div className="lg:col-span-7 space-y-7">
            <div className="space-y-4">
              <div className="flex items-center justify-between gap-3">
                <h3 className="font-heading text-lg font-bold text-[#0B192C]">
                  How Bulk Ordering Works
                </h3>
                <Link
                  href="/quote-basket"
                  className="px-4 py-1.5 rounded-full bg-[#F5B800] hover:bg-[#E0A800] text-[#0B192C] font-heading font-bold text-xs transition-colors"
                >
                  Request Sample &amp; Mockup
                </Link>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {PROCUREMENT_STEPS.map((item) => (
                  <div key={item.step} className="rounded-xl border border-[#E2E4E7] bg-[#F8FAFC] p-4 space-y-1.5">
                    <div className="flex items-center gap-2">
                      <span className="px-2 py-0.5 rounded-full bg-[#0B192C] text-[#F5B800] font-heading text-xs font-bold tabular-nums">
                        {item.step}
                      </span>
                      <p className="font-heading text-sm font-bold text-[#0B192C]">{item.title}</p>
                    </div>
                    <p className="text-xs sm:text-[13px] text-[#5D5E61] leading-relaxed">{item.detail}</p>
                  </div>
                ))}
              </div>
            </div>

            <div className="space-y-3">
              <h3 className="font-heading text-lg font-bold text-[#0B192C]">
                In-House Branding Capabilities
              </h3>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4">
                {BRANDING_METHODS.map((method) => (
                  <div key={method.name} className="border-l-2 border-[#F5B800] pl-3.5 space-y-0.5">
                    <p className="font-heading text-sm font-bold text-[#0B192C]">{method.name}</p>
                    <p className="text-xs sm:text-[13px] text-[#66686D] leading-relaxed">{method.desc}</p>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>

        {/* Dark Navy Custom Hamper Callout Bar */}
        <div className="rounded-2xl bg-[#0B192C] text-white p-6 sm:p-8 space-y-5">
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 pb-5 border-b border-white/10">
            {TRUST_HIGHLIGHTS.map((item) => (
              <span key={item} className="inline-flex items-center gap-2 text-xs sm:text-sm font-heading font-semibold text-slate-100">
                <Check className="w-4 h-4 text-[#F5B800] shrink-0" />
                <span>{item}</span>
              </span>
            ))}
          </div>

          <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div className="space-y-1">
              <h3 className="font-heading font-bold text-lg text-white">
                Need a Custom Hamper or Product Not Listed Online?
              </h3>
              <p className="text-sm text-slate-300">
                Share your target budget, quantity, and event date — our team will curate options and send a formal GST quote.
              </p>
            </div>

            <div className="flex flex-wrap items-center gap-3 shrink-0">
              <a
                href={`tel:${phone.replace(/\s+/g, '')}`}
                className="inline-flex items-center gap-2 px-4 h-10 rounded-full border border-white/25 bg-white/5 hover:bg-white/15 text-xs sm:text-sm font-heading font-semibold text-white transition-colors"
              >
                <Phone className="w-4 h-4 text-[#F5B800]" />
                <span>{phone}</span>
              </a>
              <a
                href={`mailto:${email}`}
                className="inline-flex items-center gap-2 px-4 h-10 rounded-full border border-white/25 bg-white/5 hover:bg-white/15 text-xs sm:text-sm font-heading font-semibold text-white transition-colors"
              >
                <Mail className="w-4 h-4 text-[#F5B800]" />
                <span>{email}</span>
              </a>
              <a
                href={`https://wa.me/${waDigits}?text=${encodeURIComponent('Hi Unique World, I have a custom corporate gift requirement.')}`}
                target="_blank"
                rel="noopener noreferrer"
                className="inline-flex items-center gap-2 px-5 h-10 rounded-full bg-[#159A49] hover:bg-[#117E3B] text-white text-xs sm:text-sm font-heading font-semibold transition-colors"
              >
                <MessageCircle className="w-4 h-4" />
                <span>WhatsApp Desk</span>
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
