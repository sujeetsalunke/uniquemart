import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { getProducts } from '@/lib/crm-api';
import { CatalogGrid } from '@/components/CatalogGrid';
import { Pagination } from '@/components/Pagination';

const BUDGET_MAP: Record<string, { title: string; min?: number; max?: number }> = {
  'under-50': { title: 'Corporate Gifts Under ₹50', max: 50 },
  '51-100': { title: 'Corporate Gifts ₹51 – ₹100', min: 51, max: 100 },
  '101-200': { title: 'Corporate Gifts ₹101 – ₹200', min: 101, max: 200 },
  '201-300': { title: 'Corporate Gifts ₹201 – ₹300', min: 201, max: 300 },
  '301-400': { title: 'Corporate Gifts ₹301 – ₹400', min: 301, max: 400 },
  '401-500': { title: 'Corporate Gifts ₹401 – ₹500', min: 401, max: 500 },
  '501-1000': { title: 'Corporate Gifts ₹501 – ₹1,000', min: 501, max: 1000 },
  'above-1000': { title: 'Executive Gifts Above ₹1,000', min: 1001 },
  'under-300': { title: 'Corporate Gifts Under ₹300', max: 300 },
  '300-500': { title: 'Corporate Gifts ₹300 – ₹500', min: 300, max: 500 },
  '500-1000': { title: 'Corporate Gifts ₹500 – ₹1,000', min: 500, max: 1000 },
};

export async function generateMetadata({ params }: { params: Promise<{ band: string }> }): Promise<Metadata> {
  const { band } = await params;
  const cfg = BUDGET_MAP[band];
  if (!cfg) return { title: 'Budget Range Not Found' };
  return {
    title: cfg.title,
    description: `Browse ${cfg.title.toLowerCase()} with custom corporate branding and bulk MOQ discounts.`,
    alternates: { canonical: `/budget/${band}` },
  };
}

const SIBLING_BANDS = [
  { slug: 'under-50', label: 'Under ₹50' },
  { slug: '51-100', label: '₹51 – ₹100' },
  { slug: '101-200', label: '₹101 – ₹200' },
  { slug: '201-300', label: '₹201 – ₹300' },
  { slug: '301-400', label: '₹301 – ₹400' },
  { slug: '401-500', label: '₹401 – ₹500' },
  { slug: '501-1000', label: '₹501 – ₹1,000' },
  { slug: 'above-1000', label: 'Above ₹1,000' },
];

export default async function BudgetBandPage({
  params,
  searchParams,
}: {
  params: Promise<{ band: string }>;
  searchParams: Promise<Record<string, string | undefined>>;
}) {
  const { band } = await params;
  const query = await searchParams;
  const cfg = BUDGET_MAP[band];
  if (!cfg) notFound();

  const catalog = await getProducts({
    min_price: cfg.min,
    max_price: cfg.max,
    page: query.page || 1,
    per_page: 24,
  });

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-8">
      <div className="space-y-4 border-b border-slate-200 pb-6">
        <p className="text-xs font-heading font-bold uppercase tracking-wider text-[#16A34A]">Budget Filter</p>
        <h1 className="font-heading text-3xl sm:text-4xl font-extrabold text-[#0F172A]">{cfg.title}</h1>
        <div className="flex flex-wrap gap-2 pt-1">
          {SIBLING_BANDS.map((b) => (
            <Link
              key={b.slug}
              href={`/budget/${b.slug}`}
              className={`px-3 py-1.5 rounded-lg border text-xs font-heading font-semibold transition-colors ${
                b.slug === band
                  ? 'bg-[#16A34A] border-[#16A34A] text-white'
                  : 'bg-white border-slate-200 text-slate-700 hover:border-[#16A34A] hover:text-[#16A34A]'
              }`}
            >
              {b.label}
            </Link>
          ))}
        </div>
      </div>

      <CatalogGrid products={catalog.data} clearHref="/products" />
      <Pagination
        currentPage={catalog.current_page}
        lastPage={catalog.last_page}
        basePath={`/budget/${band}`}
        searchParams={query}
      />
    </div>
  );
}
