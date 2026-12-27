import Link from 'next/link';
import {
  Briefcase,
  Building2,
  Cpu,
  Factory,
  GraduationCap,
  HeartPulse,
  ShoppingBag,
  Utensils,
} from 'lucide-react';

const INDUSTRIES = [
  { name: 'IT & Tech', slug: 'it-tech', Icon: Cpu },
  { name: 'Manufacturing', slug: 'manufacturing-auto', Icon: Factory },
  { name: 'BFSI', slug: 'bfsi-fintech', Icon: Briefcase },
  { name: 'Healthcare', slug: 'pharma-healthcare', Icon: HeartPulse },
  { name: 'Education', slug: 'education-edtech', Icon: GraduationCap },
  { name: 'Retail', slug: 'enterprise-consulting', Icon: ShoppingBag },
  { name: 'Hospitality', slug: 'enterprise-consulting', Icon: Utensils },
  { name: '& More', slug: 'enterprise-consulting', Icon: Building2 },
];

export function IndustryGrid() {
  return (
    <section className="bg-white border-y border-[#E2E4E7] py-6">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div className="shrink-0">
          <h2 className="font-heading text-lg font-bold text-[#181A1C]">
            Industries We Serve
          </h2>
        </div>

        <div className="grid grid-cols-4 sm:grid-cols-8 divide-x divide-[#E2E4E7] flex-1">
          {INDUSTRIES.map(({ name, slug, Icon }) => (
            <Link
              key={name}
              href={`/industries/${slug}`}
              className="group px-2 py-2 flex flex-col items-center justify-center gap-1.5 text-center hover:text-[#D32027] transition-colors"
            >
              <Icon className="w-5 h-5 text-[#181A1C] group-hover:text-[#D32027] transition-colors stroke-[1.75]" />
              <span className="text-xs font-heading font-semibold text-[#181A1C] group-hover:text-[#D32027] leading-tight">
                {name}
              </span>
            </Link>
          ))}
        </div>
      </div>
    </section>
  );
}
