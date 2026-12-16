import { CheckCircle2, Mail, MessageCircle, Phone } from 'lucide-react';
import type { CompanyProfile } from '@/types/crm';

const TRUST_PILLARS = [
  'Direct Factory & Brand Sourcing',
  'In-House Embroidery, Laser & UV Studio',
  'Pre-Production Physical Samples',
  '24-Hour Digital Artwork Mockups',
  'Dedicated Account Coordinator',
  '100% GST Compliant Billing',
  'Multi-Location & Home Kit Dispatch',
  'Strict Pre-Dispatch Quality Inspection',
];

export function WhyUniqueWorld({ company }: { company: CompanyProfile | null }) {
  const phone = company?.phone || '+91 98765 43210';
  const email = company?.email || 'sales@uniqueworldstore.in';
  const waDigits = (company?.whatsapp || phone).replace(/\D/g, '');

  return (
    <section className="bg-white border-y border-slate-200 py-14 sm:py-16">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <div className="lg:col-span-5 space-y-3">
            <p className="text-xs font-heading font-bold uppercase tracking-wider text-[#16A34A]">
              The Unique World Advantage
            </p>
            <h2 className="font-heading text-2xl sm:text-3xl font-bold text-[#0F172A] leading-tight">
              Built for Corporate Procurement Teams Across India
            </h2>
            <p className="text-sm text-slate-600 leading-relaxed">
              From single-office onboarding kits to multi-city Diwali dispatches, our production and account teams ensure predictable quality and on-time delivery.
            </p>
          </div>

          <div className="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-3">
            {TRUST_PILLARS.map((pillar) => (
              <div
                key={pillar}
                className="flex items-center gap-3 p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200"
              >
                <CheckCircle2 className="w-4 h-4 text-[#16A34A] shrink-0" />
                <span className="text-xs sm:text-sm font-heading font-semibold text-[#0F172A]">{pillar}</span>
              </div>
            ))}
          </div>
        </div>

        {/* Custom Gift Sourcing Callout */}
        <div className="rounded-xl border border-slate-200 bg-[#F8FAFC] p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
          <div className="space-y-1.5">
            <h3 className="font-heading font-bold text-lg text-[#0F172A]">
              Need a Custom Hamper or Product Not Listed Online?
            </h3>
            <p className="text-sm text-slate-600">
              Share your target budget, quantity, and event date — our merchandising team will curate tailored options and share a formal quotation.
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3 shrink-0">
            <a
              href={`tel:${phone.replace(/\s+/g, '')}`}
              className="inline-flex items-center gap-2 px-4 h-11 rounded-lg border border-slate-200 bg-white text-xs sm:text-sm font-heading font-semibold text-[#0F172A] hover:border-[#0284C7] hover:text-[#0284C7] transition-colors"
            >
              <Phone className="w-4 h-4 text-[#DC2626]" />
              <span>{phone}</span>
            </a>
            <a
              href={`mailto:${email}`}
              className="inline-flex items-center gap-2 px-4 h-11 rounded-lg border border-slate-200 bg-white text-xs sm:text-sm font-heading font-semibold text-[#0F172A] hover:border-[#0284C7] hover:text-[#0284C7] transition-colors"
            >
              <Mail className="w-4 h-4 text-[#0284C7]" />
              <span>{email}</span>
            </a>
            <a
              href={`https://wa.me/${waDigits}?text=${encodeURIComponent('Hi Unique World, I have a custom corporate gift requirement.')}`}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center gap-2 px-4 h-11 rounded-lg bg-[#16A34A] hover:bg-[#15803D] text-white text-xs sm:text-sm font-heading font-semibold transition-colors"
            >
              <MessageCircle className="w-4 h-4" />
              <span>WhatsApp Sourcing Desk</span>
            </a>
          </div>
        </div>
      </div>
    </section>
  );
}
