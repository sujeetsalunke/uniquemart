import type { Metadata } from 'next';
import Link from 'next/link';
import { getBootstrapData, getProducts } from '@/lib/crm-api';
import { FilterSidebar } from '@/components/FilterSidebar';
import { ActiveFilterChips } from '@/components/ActiveFilterChips';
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
      brand: params.brand,
      color: params.color,
      fabric: params.fabric,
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
      <div className="space-y-4 border-b border-[#E2E4E7] pb-6">
        <p className="text-sm font-heading font-semibold text-[#0077B6]">B2B Merchandise Catalog</p>
        <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
          <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
            Corporate Gifts &amp; Branded Merchandise
          </h1>
          <p className="text-sm font-medium text-[#66686D] tabular-nums">
            Showing {catalog.data.length} of {catalog.total} products
          </p>
        </div>

        {/* Dedicated Catalog Search Bar (matching docs/design) */}
        <form action="/search" method="get" className="flex flex-col sm:flex-row gap-2.5 pt-1">
          <input
            type="search"
            name="q"
            defaultValue={params.q || ''}
            placeholder="Search corporate gifts, apparel, SKU..."
            aria-label="Search corporate gifts, apparel, SKU"
            className="flex-1 h-11 px-4 rounded-full border border-[#E2E4E7] bg-[#F3F5F7] text-sm text-[#181A1C] placeholder:text-[#66686D] focus:bg-white focus:border-[#0077B6] focus:outline-none"
          />
          <button
            type="submit"
            className="h-11 px-6 rounded-full bg-[#D32027] hover:bg-[#B4191F] text-white text-sm font-heading font-semibold transition-colors shrink-0 cursor-pointer"
          >
            Search
          </button>
        </form>

        {/* Quick Category Pills (Dynamic from CRM) */}
        {bootstrap.categories.length > 0 && (
          <div className="flex flex-wrap items-center gap-2 pt-1">
            <Link
              href="/products"
              className={`px-4 h-9 inline-flex items-center rounded-full text-[13px] font-heading font-semibold border transition-colors ${
                !params.category
                  ? 'bg-[#121316] border-[#121316] text-white'
                  : 'bg-[#F3F5F7] border-[#E2E4E7] text-[#181A1C] hover:border-[#121316]'
              }`}
            >
              All Items
            </Link>
            {bootstrap.categories.slice(0, 7).map((cat) => {
              const active = params.category === cat.slug;
              return (
                <Link
                  key={cat.id}
                  href={`/products?category=${encodeURIComponent(cat.slug)}`}
                  className={`px-4 h-9 inline-flex items-center rounded-full text-[13px] font-heading font-semibold border transition-colors ${
                    active
                      ? 'bg-[#121316] border-[#121316] text-white'
                      : 'bg-white border-[#E2E4E7] text-[#5D5E61] hover:border-[#0077B6] hover:text-[#0077B6]'
                  }`}
                >
                  {cat.name}
                </Link>
              );
            })}
          </div>
        )}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div className="lg:col-span-3">
          <FilterSidebar
            basePath="/products"
            categories={bootstrap.categories}
            occasions={bootstrap.occasions}
            brands={bootstrap.brands || []}
            colors={bootstrap.colors || []}
            fabrics={bootstrap.fabrics || []}
            currentFilters={params}
          />
        </div>

        <div className="lg:col-span-9">
          <ActiveFilterChips basePath="/products" filters={params} />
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
