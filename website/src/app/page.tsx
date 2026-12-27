import type { Metadata } from 'next';
import Link from 'next/link';
import Image from 'next/image';
import { getBootstrapData, getHomeData, getProducts, resolveCrmMediaUrl } from '@/lib/crm-api';
import { HeroSlider } from '@/components/HeroSlider';
import { ClientTrustStrip } from '@/components/ClientTrustStrip';
import { CorporateDarkTrustBar, CorporateSolutionsAndBranding } from '@/components/CorporateSolutionsAndBranding';
import { SignatureRangeSection } from '@/components/SignatureRangeSection';
import { FeaturedProductsSlider } from '@/components/FeaturedProductsSlider';
import { BudgetOccasionBand } from '@/components/BudgetOccasionBand';
import { ProcurementTrustSection } from '@/components/ProcurementTrustSection';
import { IndustryGrid } from '@/components/IndustryGrid';
import { TestimonialsSection } from '@/components/TestimonialsSection';

export const metadata: Metadata = {
  alternates: {
    canonical: '/',
  },
};

const DEFAULT_BUDGET_BANDS = [
  { label: 'Under ₹50', slug: 'under-50', min: 0, max: 50 },
  { label: '₹51 – ₹100', slug: '51-100', min: 51, max: 100 },
  { label: '₹101 – ₹200', slug: '101-200', min: 101, max: 200 },
  { label: '₹201 – ₹300', slug: '201-300', min: 201, max: 300 },
  { label: '₹301 – ₹400', slug: '301-400', min: 301, max: 400 },
  { label: '₹401 – ₹500', slug: '401-500', min: 401, max: 500 },
  { label: '₹501 – ₹1,000', slug: '501-1000', min: 501, max: 1000 },
  { label: 'Above ₹1,000', slug: 'above-1000', min: 1001, max: null },
];

export default async function HomePage() {
  const [home, bootstrap, catalogFallback] = await Promise.all([
    getHomeData(),
    getBootstrapData(),
    getProducts({ per_page: 48 }),
  ]);
  const crmMediaBaseUrl = (process.env.NEXT_PUBLIC_CRM_MEDIA_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');

  const crmCategories =
    home.featured_categories.length > 0 ? home.featured_categories : bootstrap.categories;

  const crmSubcategories = bootstrap.categories
    .flatMap((parent) => parent.children || [])
    .filter((sub) => Boolean(sub.banner_url || sub.banner_path));

  const seenSlugs = new Set(crmCategories.slice(0, 12).map((c) => c.slug));
  const extraSubcategories = crmSubcategories
    .filter((sub) => !seenSlugs.has(sub.slug))
    .slice(0, Math.max(0, 12 - crmCategories.length));

  const categoryStripItems = [...crmCategories.slice(0, 12), ...extraSubcategories].map((cat) => ({
    key: `crm-${cat.id}`,
    name: cat.name,
    href: `/categories/${cat.slug}`,
    img: resolveCrmMediaUrl(cat.banner_url || cat.banner_path),
  }));

  const showcaseProducts =
    home.trending_products.length > 0 ? home.trending_products : catalogFallback.data;

  const budgetBands =
    bootstrap.budget_bands && bootstrap.budget_bands.length > 0
      ? bootstrap.budget_bands
      : DEFAULT_BUDGET_BANDS;

  return (
    <div>
      {/* 1. Luxury Dark-Navy + Gold Hero Banner */}
      <HeroSlider banners={home.banners} crmMediaBaseUrl={crmMediaBaseUrl} />

      {/* 2. Shop by Category — Centered Gold-Lined Heading + 12-Item Single Row */}
      {categoryStripItems.length > 0 && (
        <section className="bg-white py-10 border-b border-[#E2E4E7]">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div className="flex items-center justify-center gap-4">
              <span className="h-[1.5px] flex-1 max-w-[140px] bg-[#F5B800]" aria-hidden="true" />
              <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#181A1C] text-center">
                Shop by Category
              </h2>
              <span className="h-[1.5px] flex-1 max-w-[140px] bg-[#F5B800]" aria-hidden="true" />
            </div>

            <div className="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-12 gap-3">
              {categoryStripItems.map((cat) => (
                <Link
                  key={cat.key}
                  href={cat.href}
                  className="group flex flex-col items-center text-center gap-2"
                >
                  <div className="w-full aspect-square rounded-xl border border-[#E2E4E7] bg-[#F8FAFC] overflow-hidden group-hover:border-[#F5B800] group-hover:shadow-sm transition-all relative">
                    {cat.img ? (
                      <Image
                        src={cat.img}
                        alt={cat.name}
                        fill
                        sizes="(max-width: 640px) 33vw, 8vw"
                        className="object-cover group-hover:scale-105 transition-transform duration-300"
                      />
                    ) : (
                      <div className="w-full h-full flex items-center justify-center bg-[#F3F5F7] text-[#0B192C] font-heading font-bold text-sm">
                        {cat.name.slice(0, 2).toUpperCase()}
                      </div>
                    )}
                  </div>
                  <h3 className="font-heading font-semibold text-xs text-[#181A1C] group-hover:text-[#0077B6] line-clamp-2 leading-tight">
                    {cat.name}
                  </h3>
                </Link>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* 3. Dark Navy 6-Point B2B Trust Bar */}
      <CorporateDarkTrustBar />

      {/* 4. Corporate Solutions (4 Cards) & Diagonal Custom Branding Strip */}
      <CorporateSolutionsAndBranding categories={crmCategories} />

      {/* 5. Our Signature Range — Compact 3-Column Collection Grid */}
      <SignatureRangeSection
        products={catalogFallback.data.length > 0 ? catalogFallback.data : showcaseProducts}
        categories={crmCategories}
      />

      {/* 6. Featured Products 6-Card Slider */}
      <FeaturedProductsSlider products={showcaseProducts} />

      {/* 7. Industries We Serve Icon Strip */}
      <IndustryGrid />

      {/* 8. Shop by Per-Unit Budget & Occasion Pills */}
      <BudgetOccasionBand budgetBands={budgetBands} occasions={bootstrap.occasions} />

      {/* 9. Built for Corporate Procurement Teams (with Custom Infographic) */}
      <ProcurementTrustSection company={bootstrap.company} />

      {/* 10. Trusted by Industry Leaders (Marquee) & Testimonials */}
      <ClientTrustStrip clients={home.clients} />
      <TestimonialsSection testimonials={home.testimonials} blogs={home.latest_blogs || []} />
    </div>
  );
}
