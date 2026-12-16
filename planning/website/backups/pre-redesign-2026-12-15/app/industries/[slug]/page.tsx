import type { Metadata } from 'next';
import { getProducts } from '@/lib/crm-api';
import { CatalogGrid } from '@/components/CatalogGrid';
import { Pagination } from '@/components/Pagination';

const INDUSTRY_TITLES: Record<string, string> = {
  'it-tech': 'Corporate Gifts for IT, SaaS & Tech Companies',
  'pharma-healthcare': 'Corporate Gifts for Pharma & Healthcare',
  'bfsi-fintech': 'Corporate Gifts for BFSI & FinTech Teams',
  'manufacturing-auto': 'Corporate Merchandise for Manufacturing & Auto',
  'education-edtech': 'Merchandise & Kits for Education & EdTech',
  'enterprise-consulting': 'Enterprise & Consulting Corporate Gifting',
};

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }): Promise<Metadata> {
  const { slug } = await params;
  const title = INDUSTRY_TITLES[slug] || `Corporate Gifting for ${slug.replace(/-/g, ' ')}`;
  return {
    title,
    description: `${title} — custom branded apparel, drinkware, and welcome kits with GST invoicing.`,
    alternates: { canonical: `/industries/${slug}` },
  };
}

export default async function IndustryPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<Record<string, string | undefined>>;
}) {
  const { slug } = await params;
  const query = await searchParams;
  const title = INDUSTRY_TITLES[slug] || `Corporate Gifting for ${slug.replace(/-/g, ' ')}`;
  const catalog = await getProducts({ page: query.page || 1, per_page: 24 });

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-8">
      <div className="space-y-2 border-b border-slate-200 pb-6">
        <p className="text-xs font-heading font-bold uppercase tracking-widest text-[#0284C7]">Industry Solutions</p>
        <h1 className="font-heading text-3xl sm:text-4xl font-extrabold text-[#0F172A]">{title}</h1>
        <p className="text-sm text-slate-600 max-w-2xl">
          Explore recommended merchandise, custom logo branding options, and bulk MOQ pricing for your sector.
        </p>
      </div>

      <CatalogGrid products={catalog.data} clearHref="/products" />
      <Pagination
        currentPage={catalog.current_page}
        lastPage={catalog.last_page}
        basePath={`/industries/${slug}`}
        searchParams={query}
      />
    </div>
  );
}
