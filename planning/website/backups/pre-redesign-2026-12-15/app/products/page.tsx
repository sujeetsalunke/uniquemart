import type { Metadata } from 'next';
import { getBootstrapData, getProducts } from '@/lib/crm-api';
import { FilterSidebar } from '@/components/FilterSidebar';
import { CatalogGrid } from '@/components/CatalogGrid';
import { Pagination } from '@/components/Pagination';

export const metadata: Metadata = {
  title: 'Corporate Gifting & Custom Apparel Catalog',
  description:
    'Browse custom branded apparel, insulated drinkware, onboarding kits, and corporate gift hampers with MOQ and bulk tier pricing.',
  alternates: {
    canonical: '/products',
  },
};

interface ProductsPageProps {
  searchParams: Promise<Record<string, string | undefined>>;
}

export default async function ProductsPage({ searchParams }: ProductsPageProps) {
  const params = await searchParams;
  const [bootstrap, catalog] = await Promise.all([
    getBootstrapData(),
    getProducts({
      category: params.category,
      occasion: params.occasion,
      min_price: params.min_price,
      max_price: params.max_price,
      moq_max: params.moq_max,
      customizable: params.customizable,
      sort: params.sort,
      page: params.page || 1,
      per_page: 24,
    }),
  ]);

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
      <div className="space-y-2 border-b border-slate-200 pb-6">
        <p className="text-xs font-heading font-bold uppercase tracking-widest text-[#0284C7]">B2B Merchandise Catalog</p>
        <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
          <h1 className="font-heading text-3xl sm:text-4xl font-extrabold text-[#0F172A]">
            Corporate Gifts &amp; Custom Apparel
          </h1>
          <p className="text-xs font-mono text-slate-500">
            Showing {catalog.data.length} of {catalog.total} products
          </p>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div className="lg:col-span-3">
          <FilterSidebar
            basePath="/products"
            categories={bootstrap.categories}
            occasions={bootstrap.occasions}
            currentFilters={params}
          />
        </div>

        <div className="lg:col-span-9">
          <CatalogGrid products={catalog.data} clearHref="/products" />
          <Pagination
            currentPage={catalog.current_page}
            lastPage={catalog.last_page}
            basePath="/products"
            searchParams={params}
          />
        </div>
      </div>
    </div>
  );
}
