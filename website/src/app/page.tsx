import Link from 'next/link';
import Image from 'next/image';
import { getBootstrapData, getHomeData, getProducts, resolveCrmMediaUrl } from '@/lib/crm-api';
import { HeroSlider } from '@/components/HeroSlider';
import { ClientTrustStrip } from '@/components/ClientTrustStrip';
import { TabbedProductShowcase } from '@/components/TabbedProductShowcase';
import { BudgetOccasionBand } from '@/components/BudgetOccasionBand';
import { ProcurementTrustSection } from '@/components/ProcurementTrustSection';
import { TestimonialsSection } from '@/components/TestimonialsSection';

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
    getProducts({ per_page: 12 }),
  ]);
  const crmMediaBaseUrl = (process.env.NEXT_PUBLIC_CRM_MEDIA_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');

  const featuredCategories =
    home.featured_categories.length > 0 ? home.featured_categories : bootstrap.categories.slice(0, 6);

  const showcaseProducts =
    home.trending_products.length > 0 ? home.trending_products : catalogFallback.data;

  const budgetBands =
    bootstrap.budget_bands && bootstrap.budget_bands.length > 0
      ? bootstrap.budget_bands
      : DEFAULT_BUDGET_BANDS;

  return (
    <div>
      {/* 1. Split Editorial Hero + Image Slider */}
      <HeroSlider banners={home.banners} crmMediaBaseUrl={crmMediaBaseUrl} />

      {/* 2. Client Trust Strip */}
      <ClientTrustStrip clients={home.clients} />

      {/* 3. Shop by Merchandise Category (3x2 Large Editorial Tiles) */}
      {featuredCategories.length > 0 && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 sm:pt-16 space-y-6">
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div className="space-y-1">
              <h2 className="font-heading text-2xl sm:text-[28px] font-bold text-[#181A1C]">
                Shop by Merchandise Category
              </h2>
              <p className="text-sm sm:text-[15px] text-[#66686D]">
                Ready-to-brand corporate apparel, drinkware, bags, and executive gift kits.
              </p>
            </div>
            <Link
              href="/categories"
              className="inline-flex items-center px-4 py-2 rounded-full border border-[#E2E4E7] bg-white text-sm font-heading font-semibold text-[#181A1C] hover:border-[#121316] transition-colors shrink-0"
            >
              View All Categories →
            </Link>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            {featuredCategories.slice(0, 6).map((cat, idx) => {
              const banner = resolveCrmMediaUrl(cat.banner_url || cat.banner_path);
              const badgeThemes = [
                'bg-[#E6F4FA] text-[#004E78]',
                'bg-[#FFF8DB] text-[#6E5200]',
                'bg-[#FDECEC] text-[#8F1419]',
              ];
              const badgeTheme = badgeThemes[idx % badgeThemes.length];

              return (
                <Link
                  key={cat.id}
                  href={`/categories/${cat.slug}`}
                  className="group bg-white border border-[#E2E4E7] rounded-2xl overflow-hidden hover:border-[#AAABAE] hover:shadow-md transition-all duration-200 flex flex-col"
                >
                  <div className="relative aspect-[16/10] bg-[#F3F5F7] overflow-hidden border-b border-[#E2E4E7]">
                    {banner ? (
                      <Image
                        src={banner}
                        alt={cat.name}
                        fill
                        sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
                        className="object-cover group-hover:scale-105 transition-transform duration-300"
                      />
                    ) : (
                      <div className="w-full h-full flex items-center justify-center bg-[#F3F5F7] text-[#181A1C] font-heading font-bold text-xl">
                        {cat.name.slice(0, 2).toUpperCase()}
                      </div>
                    )}
                  </div>
                  <div className="p-4 sm:p-5 flex items-center justify-between gap-3">
                    <div className="min-w-0">
                      <h3 className="font-heading font-semibold text-base text-[#181A1C] group-hover:text-[#D32027] line-clamp-1">
                        {cat.name}
                      </h3>
                      <p className="text-xs sm:text-[13px] text-[#66686D] mt-0.5">
                        Custom branding • Bulk MOQ
                      </p>
                    </div>
                    {cat.products_count !== undefined && (
                      <span className={`px-2.5 py-1 rounded-full text-xs font-heading font-semibold tabular-nums shrink-0 ${badgeTheme}`}>
                        {cat.products_count} SKUs
                      </span>
                    )}
                  </div>
                </Link>
              );
            })}
          </div>
        </section>
      )}

      {/* 4. Interactive Tabbed Product Showcase */}
      <TabbedProductShowcase products={showcaseProducts} />

      {/* 5. Clean 4x2 Budget Grid & Occasion Pills */}
      <BudgetOccasionBand budgetBands={budgetBands} occasions={bootstrap.occasions} />

      {/* 6. Consolidated In-House Branding, 4-Step Flow & Custom Sourcing Desk */}
      <ProcurementTrustSection company={bootstrap.company} />

      {/* 7. Client Testimonials & Gifting Insights */}
      <TestimonialsSection testimonials={home.testimonials} blogs={home.latest_blogs || []} />
    </div>
  );
}
