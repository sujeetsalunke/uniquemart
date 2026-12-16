import Link from 'next/link';
import Image from 'next/image';
import { getBootstrapData, getHomeData, getProducts, resolveCrmMediaUrl } from '@/lib/crm-api';
import { HeroSlider } from '@/components/HeroSlider';
import { ProductCard } from '@/components/ProductCard';
import { BrandingCapabilities } from '@/components/BrandingCapabilities';
import { IndustryGrid } from '@/components/IndustryGrid';
import { TestimonialsSection } from '@/components/TestimonialsSection';
import { WhyUniqueWorld } from '@/components/WhyUniqueWorld';

const DEFAULT_BUDGET_BANDS = [
  { label: 'Under ₹50', slug: 'under-50' },
  { label: '₹51 – ₹100', slug: '51-100' },
  { label: '₹101 – ₹200', slug: '101-200' },
  { label: '₹201 – ₹300', slug: '201-300' },
  { label: '₹301 – ₹400', slug: '301-400' },
  { label: '₹401 – ₹500', slug: '401-500' },
  { label: '₹501 – ₹1,000', slug: '501-1000' },
  { label: 'Above ₹1,000', slug: 'above-1000' },
];

export default async function HomePage() {
  const [home, bootstrap, catalogFallback] = await Promise.all([
    getHomeData(),
    getBootstrapData(),
    getProducts({ per_page: 8 }),
  ]);
  const crmMediaBaseUrl = (process.env.NEXT_PUBLIC_CRM_MEDIA_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');

  const featuredCategories =
    home.featured_categories.length > 0 ? home.featured_categories : bootstrap.categories.slice(0, 8);

  const showcaseProducts =
    home.trending_products.length > 0 ? home.trending_products : catalogFallback.data;

  const bestsellerProducts = home.bestseller_products || [];

  return (
    <div>
      <HeroSlider banners={home.banners} crmMediaBaseUrl={crmMediaBaseUrl} />

      {/* Featured Categories */}
      {featuredCategories.length > 0 && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-18 space-y-8">
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div className="space-y-1.5">
              <p className="text-xs font-mono font-semibold uppercase tracking-widest text-slate-500">Curated Categories</p>
              <h2 className="font-heading text-2xl sm:text-3xl font-bold text-[#0F172A]">
                Shop by Merchandise Category
              </h2>
            </div>
            <Link href="/categories" className="text-xs font-heading font-semibold text-[#DC2626] hover:underline">
              View All Categories →
            </Link>
          </div>

          <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
            {featuredCategories.map((cat) => {
              const banner = resolveCrmMediaUrl(cat.banner_url || cat.banner_path);
              return (
                <Link
                  key={cat.id}
                  href={`/categories/${cat.slug}`}
                  className="group bg-white border border-slate-200 rounded-xl overflow-hidden hover:border-[#0F172A]/40 hover:shadow-md transition-all duration-200 flex flex-col"
                >
                  <div className="relative aspect-[16/10] bg-slate-100 overflow-hidden border-b border-slate-100">
                    {banner ? (
                      <Image
                        src={banner}
                        alt={cat.name}
                        fill
                        sizes="(max-width: 640px) 50vw, 25vw"
                        className="object-cover group-hover:scale-105 transition-transform duration-300"
                      />
                    ) : (
                      <div className="w-full h-full flex items-center justify-center bg-slate-100 text-[#0F172A] font-heading font-bold text-lg">
                        {cat.name.slice(0, 2).toUpperCase()}
                      </div>
                    )}
                  </div>
                  <div className="p-4 flex items-center justify-between gap-2">
                    <h3 className="font-heading font-semibold text-sm text-[#0F172A] group-hover:text-[#DC2626] truncate">
                      {cat.name}
                    </h3>
                    {cat.products_count !== undefined && (
                      <span className="text-[11px] font-mono text-slate-400 shrink-0">{cat.products_count}</span>
                    )}
                  </div>
                </Link>
              );
            })}
          </div>
        </section>
      )}

      {/* Trending / Featured Products */}
      {showcaseProducts.length > 0 && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16 sm:pb-20 space-y-8">
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div className="space-y-1.5">
              <p className="text-xs font-mono font-semibold uppercase tracking-widest text-[#DC2626]">Featured Catalog</p>
              <h2 className="font-heading text-2xl sm:text-3xl font-bold text-[#0F172A]">
                Corporate Gifts &amp; Custom Apparel
              </h2>
            </div>
            <Link href="/products" className="text-xs font-heading font-semibold text-[#DC2626] hover:underline">
              View All Products →
            </Link>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {showcaseProducts.slice(0, 8).map((product) => (
              <ProductCard key={product.id} product={product} />
            ))}
          </div>
        </section>
      )}

      {/* In-House Branding & 4-Step Procurement */}
      <BrandingCapabilities />

      {/* Shop by Occasion & Budget */}
      <section className="bg-white border-b border-slate-200 py-14 sm:py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
          <div className="space-y-4">
            <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#0F172A]">Shop by Gifting Occasion</h2>
            <div className="flex flex-wrap gap-2.5">
              {bootstrap.occasions.map((occ) => (
                <Link
                  key={occ.slug}
                  href={`/occasions/${occ.slug}`}
                  className="px-4 py-2.5 rounded-lg border border-slate-200 bg-[#F8FAFC] hover:border-[#0F172A] hover:bg-white text-xs sm:text-sm font-heading font-semibold text-[#0F172A] transition-all"
                >
                  {occ.label}
                </Link>
              ))}
            </div>
          </div>

          <div className="space-y-4">
            <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#0F172A]">Shop by Per-Unit Budget</h2>
            <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
              {(bootstrap.budget_bands && bootstrap.budget_bands.length > 0 ? bootstrap.budget_bands : DEFAULT_BUDGET_BANDS).map((band) => (
                <Link
                  key={band.slug}
                  href={`/budget/${band.slug}`}
                  className="px-3 py-3.5 rounded-xl border border-slate-200 bg-[#F8FAFC] hover:bg-white hover:border-[#16A34A] hover:shadow-sm transition-all text-center"
                >
                  <p className="font-heading font-bold text-xs sm:text-sm text-[#0F172A]">{band.label}</p>
                </Link>
              ))}
            </div>
          </div>
        </div>
      </section>

      {/* Bestsellers (when flagged in CRM) */}
      {bestsellerProducts.length > 0 && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20 space-y-8">
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div className="space-y-1.5">
              <p className="text-xs font-mono font-semibold uppercase tracking-widest text-[#16A34A]">Corporate Favorites</p>
              <h2 className="font-heading text-2xl sm:text-3xl font-bold text-[#0F172A]">Bestselling Apparel &amp; Kits</h2>
            </div>
            <Link href="/products" className="text-xs font-heading font-semibold text-[#DC2626] hover:underline">
              Browse Full Catalog →
            </Link>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {bestsellerProducts.slice(0, 8).map((product) => (
              <ProductCard key={product.id} product={product} />
            ))}
          </div>
        </section>
      )}

      <IndustryGrid />

      <WhyUniqueWorld company={bootstrap.company} />

      <TestimonialsSection
        clients={home.clients}
        testimonials={home.testimonials}
        blogs={home.latest_blogs || []}
      />
    </div>
  );
}
