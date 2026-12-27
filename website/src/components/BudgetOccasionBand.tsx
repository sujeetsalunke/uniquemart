import Link from 'next/link';
import type { BudgetBandItem, OccasionItem } from '@/types/crm';

interface BudgetOccasionBandProps {
  budgetBands: BudgetBandItem[];
  occasions: OccasionItem[];
}

export function BudgetOccasionBand({ budgetBands, occasions }: BudgetOccasionBandProps) {
  return (
    <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
      <div className="rounded-2xl bg-[#F8FAFC] border border-[#E2E4E7] p-6 sm:p-8 space-y-8">
        {/* Centered Gold-Lined Heading */}
        <div className="space-y-2 text-center">
          <div className="flex items-center justify-center gap-4">
            <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
            <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#0B192C]">
              Shop by Per-Unit Budget
            </h2>
            <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
          </div>
          <p className="text-sm text-[#66686D]">
            Find corporate gifts tailored to your per-employee or event budget slab.
          </p>
        </div>

        {/* 4x2 Budget Grid */}
        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
          {budgetBands.map((band) => (
            <Link
              key={band.slug}
              href={`/budget/${band.slug}`}
              className="p-4 rounded-xl border border-[#E2E4E7] bg-white hover:border-[#F5B800] hover:bg-[#0B192C] hover:text-white transition-all flex items-center justify-between gap-2 group shadow-2xs"
            >
              <span className="font-heading font-bold text-sm sm:text-[15px] text-[#0B192C] group-hover:text-white tabular-nums">
                {band.label}
              </span>
              <span className="w-6 h-6 rounded-full bg-[#FFF8DB] text-[#0B192C] group-hover:bg-[#F5B800] flex items-center justify-center text-xs font-bold transition-colors">
                →
              </span>
            </Link>
          ))}
        </div>

        {/* Occasion Chips + Catalog Link */}
        <div className="pt-5 border-t border-[#E2E4E7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div className="flex flex-wrap items-center gap-2.5">
            <span className="font-heading text-sm font-bold text-[#0B192C] mr-1">Shop by Occasion:</span>
            {occasions.map((occ) => (
              <Link
                key={occ.slug}
                href={`/occasions/${occ.slug}`}
                className="px-4 py-1.5 rounded-full border border-[#E2E4E7] bg-white hover:border-[#F5B800] hover:bg-[#FFF8DB]/60 text-xs sm:text-[13px] font-heading font-semibold text-[#181A1C] transition-colors"
              >
                {occ.label}
              </Link>
            ))}
          </div>
          <Link
            href="/products"
            className="inline-flex items-center justify-center px-5 h-9 rounded-full bg-[#0B192C] hover:bg-[#13294B] text-white text-xs sm:text-sm font-heading font-semibold shrink-0 transition-colors"
          >
            Browse Full Catalog →
          </Link>
        </div>
      </div>
    </section>
  );
}
