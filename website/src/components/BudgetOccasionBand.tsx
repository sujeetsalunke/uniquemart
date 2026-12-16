import Link from 'next/link';
import type { BudgetBandItem, OccasionItem } from '@/types/crm';

interface BudgetOccasionBandProps {
  budgetBands: BudgetBandItem[];
  occasions: OccasionItem[];
}

export function BudgetOccasionBand({ budgetBands, occasions }: BudgetOccasionBandProps) {
  return (
    <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
      <div className="rounded-2xl bg-[#F3F5F7] border border-[#E2E4E7] p-6 sm:p-8 space-y-8">
        {/* 4x2 Budget Grid */}
        <div className="space-y-5">
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
            <div className="space-y-1">
              <h2 className="font-heading text-2xl sm:text-[28px] font-bold text-[#181A1C]">
                Shop by Per-Unit Budget
              </h2>
              <p className="text-sm sm:text-[15px] text-[#66686D]">
                Find corporate gifts tailored to your per-employee or event budget slab.
              </p>
            </div>
            <Link
              href="/products"
              className="inline-flex items-center px-4 py-2 rounded-full border border-[#E2E4E7] bg-white text-sm font-heading font-semibold text-[#181A1C] hover:border-[#121316] shrink-0"
            >
              Browse Full Catalog →
            </Link>
          </div>

          <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
            {budgetBands.map((band) => (
              <Link
                key={band.slug}
                href={`/budget/${band.slug}`}
                className="p-4 rounded-xl border border-[#E2E4E7] bg-white hover:border-[#159A49] hover:shadow-sm transition-all flex items-center justify-between gap-2 group"
              >
                <span className="font-heading font-bold text-sm sm:text-[15px] text-[#181A1C] group-hover:text-[#0D632E] tabular-nums">
                  {band.label}
                </span>
                <span className="text-sm font-semibold text-[#AAABAE] group-hover:text-[#159A49]">→</span>
              </Link>
            ))}
          </div>
        </div>

        {/* Occasion Chips */}
        {occasions.length > 0 && (
          <div className="pt-6 border-t border-[#E2E4E7] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h3 className="font-heading text-base font-bold text-[#181A1C] shrink-0">Shop by Occasion</h3>
            <div className="flex flex-wrap gap-2.5">
              {occasions.map((occ) => (
                <Link
                  key={occ.slug}
                  href={`/occasions/${occ.slug}`}
                  className="px-4 py-2 rounded-full border border-[#E2E4E7] bg-white hover:border-[#0077B6] hover:text-[#0077B6] text-xs sm:text-sm font-heading font-semibold text-[#181A1C] transition-colors"
                >
                  {occ.label}
                </Link>
              ))}
            </div>
          </div>
        )}
      </div>
    </section>
  );
}
