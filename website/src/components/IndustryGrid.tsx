import Link from 'next/link';
import { Briefcase, Building2, Cpu, Factory, GraduationCap, HeartPulse } from 'lucide-react';

const INDUSTRIES = [
  {
    name: 'IT, SaaS & Tech',
    slug: 'it-tech',
    summary: 'Onboarding welcome kits, laptop backpacks, and custom hoodies.',
    Icon: Cpu,
  },
  {
    name: 'Pharma & Healthcare',
    slug: 'pharma-healthcare',
    summary: 'Doctor desk gifts, insulated flasks, and conference stationery.',
    Icon: HeartPulse,
  },
  {
    name: 'BFSI & FinTech',
    slug: 'bfsi-fintech',
    summary: 'Executive leatherette gift boxes, metal pens, and client hampers.',
    Icon: Briefcase,
  },
  {
    name: 'Manufacturing & Auto',
    slug: 'manufacturing-auto',
    summary: 'Safety uniforms, embroidered polos, and dealer meet awards.',
    Icon: Factory,
  },
  {
    name: 'Education & EdTech',
    slug: 'education-edtech',
    summary: 'Alumni merchandise, student kits, backpacks, and event tees.',
    Icon: GraduationCap,
  },
  {
    name: 'Enterprise & Consulting',
    slug: 'enterprise-consulting',
    summary: 'Milestone trophies, annual day apparel, and festive gifting.',
    Icon: Building2,
  },
];

export function IndustryGrid() {
  return (
    <section className="py-16 sm:py-20 bg-white border-y border-slate-200">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
          <div className="space-y-1.5">
            <p className="text-xs font-heading font-semibold uppercase tracking-widest text-slate-500">Industries We Serve</p>
            <h2 className="font-heading text-2xl sm:text-3xl font-bold text-[#0F172A]">
              Tailored Merchandise for Every Sector
            </h2>
          </div>
          <Link href="/products" className="text-xs font-heading font-semibold text-[#DC2626] hover:underline">
            Explore Full Catalog →
          </Link>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
          {INDUSTRIES.map(({ name, slug, summary, Icon }) => (
            <Link
              key={slug}
              href={`/industries/${slug}`}
              className="group p-6 rounded-xl border border-slate-200 bg-[#F8FAFC]/70 hover:bg-white hover:border-[#0F172A]/40 hover:shadow-md transition-all duration-200 space-y-3"
            >
              <div className="w-10 h-10 rounded-lg border border-slate-200 bg-white flex items-center justify-center text-[#0F172A] group-hover:border-[#DC2626] group-hover:text-[#DC2626] transition-colors">
                <Icon className="w-5 h-5" />
              </div>
              <h3 className="font-heading font-bold text-base text-[#0F172A] group-hover:text-[#DC2626] transition-colors">
                {name}
              </h3>
              <p className="text-xs sm:text-sm text-[#475569] leading-relaxed">{summary}</p>
            </Link>
          ))}
        </div>
      </div>
    </section>
  );
}
