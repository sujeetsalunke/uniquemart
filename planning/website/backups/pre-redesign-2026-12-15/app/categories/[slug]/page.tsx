import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import Link from 'next/link';
import { getBootstrapData, getProducts } from '@/lib/crm-api';
import type { ProductCategoryItem } from '@/types/crm';
import { FilterSidebar } from '@/components/FilterSidebar';
import { CatalogGrid } from '@/components/CatalogGrid';
import { Pagination } from '@/components/Pagination';

function findCategoryBySlug(categories: ProductCategoryItem[], slug: string): ProductCategoryItem | null {
  for (const cat of categories) {
    if (cat.slug === slug) return cat;
    if (cat.children) {
      const child = cat.children.find((c) => c.slug === slug);
      if (child) return child;
    }
  }
  return null;
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const bootstrap = await getBootstrapData();
  const category = findCategoryBySlug(bootstrap.categories, slug);

  if (!category) {
    return { title: 'Category Not Found' };
  }

  return {
    title: category.meta_title || `${category.name} — Custom Corporate Gifts`,
    description:
      category.meta_description ||
      category.description ||
      `Bulk ${category.name} with custom logo branding and Pan-India corporate delivery.`,
    keywords: category.meta_keywords || undefined,
    alternates: { canonical: `/categories/${category.slug}` },
  };
}

export default async function CategoryListingPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<Record<string, string | undefined>>;
}) {
  const { slug } = await params;
  const query = await searchParams;
  const bootstrap = await getBootstrapData();
  const category = findCategoryBySlug(bootstrap.categories, slug);

  if (!category) {
    notFound();
  }

  const catalog = await getProducts({
    category: slug,
    occasion: query.occasion,
    min_price: query.min_price,
    max_price: query.max_price,
    moq_max: query.moq_max,
    customizable: query.customizable,
    sort: query.sort,
    page: query.page || 1,
    per_page: 24,
  });

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
      <div className="space-y-3 border-b border-slate-200 pb-6">
        <nav aria-label="Breadcrumb" className="text-xs text-slate-500 flex items-center gap-2">
          <Link href="/" className="hover:text-[#0284C7]">Home</Link>
          <span>/</span>
          <Link href="/categories" className="hover:text-[#0284C7]">Categories</Link>
          <span>/</span>
          <span className="font-semibold text-[#0F172A]">{category.name}</span>
        </nav>

        <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
          <div>
            <h1 className="font-heading text-3xl sm:text-4xl font-extrabold text-[#0F172A]">{category.name}</h1>
            {category.description && <p className="text-sm text-slate-600 mt-2 max-w-2xl">{category.description}</p>}
          </div>
          <p className="text-xs font-mono text-slate-500 shrink-0">
            {catalog.total} products
          </p>
        </div>

        {category.children && category.children.length > 0 && (
          <div className="flex flex-wrap gap-2 pt-2">
            {category.children.map((sub) => (
              <Link
                key={sub.id}
                href={`/categories/${sub.slug}`}
                className="px-3.5 py-1.5 rounded-full border border-slate-200 bg-white text-xs font-heading font-semibold text-slate-700 hover:border-[#0284C7] hover:text-[#0284C7]"
              >
                {sub.name}
              </Link>
            ))}
          </div>
        )}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div className="lg:col-span-3">
          <FilterSidebar
            basePath={`/categories/${slug}`}
            categories={bootstrap.categories}
            occasions={bootstrap.occasions}
            currentFilters={{ ...query, category: slug }}
          />
        </div>
        <div className="lg:col-span-9">
          <CatalogGrid products={catalog.data} clearHref={`/categories/${slug}`} />
          <Pagination
            currentPage={catalog.current_page}
            lastPage={catalog.last_page}
            basePath={`/categories/${slug}`}
            searchParams={query}
          />
        </div>
      </div>
    </div>
  );
}
