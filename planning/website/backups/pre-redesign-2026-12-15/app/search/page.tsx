import type { Metadata } from 'next';
import { getBootstrapData, getProducts } from '@/lib/crm-api';
import { CatalogGrid } from '@/components/CatalogGrid';
import { Pagination } from '@/components/Pagination';

export const metadata: Metadata = {
  title: 'Search Corporate Gifting Catalog',
  robots: { index: false, follow: true },
};

export default async function SearchPage({
  searchParams,
}: {
  searchParams: Promise<{ q?: string; page?: string }>;
}) {
  const { q = '', page } = await searchParams;
  const trimmed = q.trim();
  const [, catalog] = await Promise.all([
    getBootstrapData(),
    trimmed
      ? getProducts({ q: trimmed, page: page || 1, per_page: 24 })
      : Promise.resolve({ data: [], current_page: 1, last_page: 1, per_page: 24, total: 0 }),
  ]);

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-8">
      <div className="space-y-2 border-b border-slate-200 pb-6">
        <p className="text-xs font-heading font-bold uppercase tracking-widest text-[#0284C7]">Search Results</p>
        <h1 className="font-heading text-3xl sm:text-4xl font-extrabold text-[#0F172A]">
          {trimmed ? `Results for "${trimmed}"` : 'Search Our Catalog'}
        </h1>
        {trimmed && (
          <p className="text-xs font-mono text-slate-500">{catalog.total} matching products found</p>
        )}
      </div>

      <CatalogGrid products={catalog.data} clearHref="/products" />
      <Pagination
        currentPage={catalog.current_page}
        lastPage={catalog.last_page}
        basePath="/search"
        searchParams={{ q: trimmed || undefined }}
      />
    </div>
  );
}
