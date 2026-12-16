import type { Metadata } from 'next';
import Link from 'next/link';
import { getBootstrapData, getProducts } from '@/lib/crm-api';
import { CatalogGrid } from '@/components/CatalogGrid';
import { Pagination } from '@/components/Pagination';

const OCCASION_LABELS: Record<string, string> = {
  'joining-kit': 'Employee Joining Kits & Onboarding',
  'diwali-festive': 'Diwali & Festive Corporate Hampers',
  'annual-day': 'Annual Day & Milestone Celebrations',
  'client-appreciation': 'Client Appreciation & Executive Gifts',
  'conference-events': 'Conference, Seminar & Event Merchandise',
  'work-from-home': 'Work From Home & Remote Team Kits',
};

function resolveOccasionTitle(slug: string): string {
  return OCCASION_LABELS[slug] || slug.replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }): Promise<Metadata> {
  const { slug } = await params;
  const title = resolveOccasionTitle(slug);
  return {
    title,
    description: `Curated ${title} for corporate teams with custom logo branding and Pan-India GST delivery.`,
    alternates: { canonical: `/occasions/${slug}` },
  };
}

export default async function OccasionPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<Record<string, string | undefined>>;
}) {
  const { slug } = await params;
  const query = await searchParams;
  const title = resolveOccasionTitle(slug);
  const bootstrap = await getBootstrapData();
  const matchedOccasion =
    bootstrap.occasions.find((o) => o.slug === slug)?.slug || slug;

  const catalog = await getProducts({
    occasion: matchedOccasion,
    sort: query.sort,
    page: query.page || 1,
    per_page: 24,
  });

  const activeSort = query.sort || 'popular';
  const sortOptions = [
    { id: 'popular', label: 'Most Popular' },
    { id: 'price_asc', label: 'Price: Low to High' },
    { id: 'moq_asc', label: 'Lowest MOQ' },
  ];

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-8">
      <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-200 pb-6">
        <div className="space-y-2">
          <p className="text-xs font-heading font-bold uppercase tracking-wider text-[#16A34A]">Gifting by Occasion</p>
          <h1 className="font-heading text-3xl sm:text-4xl font-extrabold text-[#0F172A]">{title}</h1>
          <p className="text-sm text-slate-600 max-w-2xl">
            Ready-to-brand merchandise curated specifically for {title.toLowerCase()}.
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2 shrink-0">
          {sortOptions.map((opt) => (
            <Link
              key={opt.id}
              href={opt.id === 'popular' ? `/occasions/${slug}` : `/occasions/${slug}?sort=${opt.id}`}
              className={`px-3 py-1.5 rounded-lg border text-xs font-heading font-semibold transition-colors ${
                activeSort === opt.id
                  ? 'bg-[#0F172A] border-[#0F172A] text-white'
                  : 'bg-white border-slate-200 text-slate-700 hover:border-slate-400'
              }`}
            >
              {opt.label}
            </Link>
          ))}
        </div>
      </div>

      <CatalogGrid products={catalog.data} clearHref="/products" />
      <Pagination
        currentPage={catalog.current_page}
        lastPage={catalog.last_page}
        basePath={`/occasions/${slug}`}
        searchParams={query}
      />
    </div>
  );
}
