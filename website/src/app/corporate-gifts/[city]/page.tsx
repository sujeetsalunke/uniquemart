import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { CheckCircle2, MapPin, Truck } from 'lucide-react';
import { getBootstrapData, getCityPageBySlug, getProducts } from '@/lib/crm-api';
import { ProductCard } from '@/components/ProductCard';
import { buttonClasses } from '@/components/ui/Button';

const FALLBACK_CITIES: Record<string, { city_name: string; h1_title: string; intro: string }> = {
  pune: {
    city_name: 'Pune',
    h1_title: 'Corporate Gifts Supplier in Pune',
    intro: 'Fast bulk corporate gifting, employee onboarding kits, and custom logo polo t-shirts delivered across Hinjewadi, Baner, Magarpatta, Kharadi, and Pimpri-Chinchwad with 100% GST billing.',
  },
  mumbai: {
    city_name: 'Mumbai',
    h1_title: 'Corporate Gifts Supplier in Mumbai',
    intro: 'Custom corporate hampers, executive drinkware, and branded apparel for offices across BKC, Lower Parel, Andheri, Powai, and Navi Mumbai.',
  },
  bengaluru: {
    city_name: 'Bengaluru',
    h1_title: 'Corporate Gifts Supplier in Bengaluru',
    intro: 'Tech onboarding welcome kits, custom hoodies, and insulated flasks delivered across Whitefield, Koramangala, Electronic City, and Outer Ring Road.',
  },
  'delhi-ncr': {
    city_name: 'Delhi NCR',
    h1_title: 'Corporate Gifts Supplier in Delhi NCR',
    intro: 'Bulk corporate gifting and event merchandise for enterprises across Gurugram, Noida, and New Delhi with 24-hour digital mockups.',
  },
  hyderabad: {
    city_name: 'Hyderabad',
    h1_title: 'Corporate Gifts Supplier in Hyderabad',
    intro: 'Custom branded corporate gifts and employee joining kits delivered across HITEC City, Gachibowli, and Madhapur.',
  },
};

interface CityPageProps {
  params: Promise<{ city: string }>;
}

export async function generateMetadata({ params }: CityPageProps): Promise<Metadata> {
  const { city } = await params;
  const slug = city.toLowerCase();
  const crmCity = await getCityPageBySlug(slug);
  const fallback = FALLBACK_CITIES[slug];

  if (!crmCity && !fallback) {
    return { title: 'City Not Found' };
  }

  const cityName = crmCity?.city_name || fallback.city_name;
  return {
    title: crmCity?.meta_title || `Corporate Gifts Supplier in ${cityName} | Bulk Gifting & Apparel`,
    description:
      crmCity?.meta_description ||
      `Order custom logo corporate gifts, employee welcome kits, and branded apparel in ${cityName} with MOQ 25+ and 100% GST invoicing.`,
    alternates: { canonical: `/corporate-gifts-supplier-in-${slug}` },
  };
}

export default async function CityLandingPage({ params }: CityPageProps) {
  const { city } = await params;
  const slug = city.toLowerCase();
  const [crmCity, catalog, bootstrap] = await Promise.all([
    getCityPageBySlug(slug),
    getProducts({ per_page: 6 }),
    getBootstrapData(),
  ]);

  const fallback = FALLBACK_CITIES[slug];
  if (!crmCity && !fallback) {
    notFound();
  }

  const cityName = crmCity?.city_name || fallback.city_name;
  const h1Title = crmCity?.h1_title || fallback.h1_title;

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-12">
      <section className="rounded-2xl bg-[#F3F5F7] border border-[#E2E4E7] p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div className="lg:col-span-8 space-y-4">
          <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E6F4FA] text-[#004E78] font-heading text-xs font-semibold">
            <MapPin className="w-3.5 h-3.5" />
            <span>Serving {cityName} Enterprises</span>
          </span>
          <h1 className="font-heading text-3xl sm:text-5xl font-bold text-[#181A1C] leading-tight">
            {h1Title}
          </h1>
          {crmCity?.intro_html ? (
            <div
              className="text-sm sm:text-base text-[#5D5E61] leading-relaxed"
              dangerouslySetInnerHTML={{ __html: crmCity.intro_html }}
            />
          ) : (
            <p className="text-sm sm:text-base text-[#5D5E61] leading-relaxed">{fallback.intro}</p>
          )}
          <div className="flex flex-wrap gap-3 pt-2">
            <Link href={`/quote-basket?city=${encodeURIComponent(cityName)}`} className={buttonClasses('primary', 'md')}>
              Request {cityName} Bulk Quote
            </Link>
            <Link href="/products" className={buttonClasses('secondary', 'md')}>
              Browse Full Catalog
            </Link>
          </div>
        </div>

        <div className="lg:col-span-4 rounded-xl bg-white border border-[#E2E4E7] p-5 space-y-3">
          <div className="flex items-center gap-2 font-heading font-bold text-sm text-[#181A1C]">
            <Truck className="w-4 h-4 text-[#159A49]" />
            <span>{cityName} Fulfillment Highlights</span>
          </div>
          <ul className="space-y-2.5 text-xs sm:text-[13px] text-[#5D5E61]">
            <li className="flex items-center gap-2">
              <CheckCircle2 className="w-4 h-4 text-[#159A49] shrink-0" />
              <span>24-Hr Free Digital Logo Mockup</span>
            </li>
            <li className="flex items-center gap-2">
              <CheckCircle2 className="w-4 h-4 text-[#159A49] shrink-0" />
              <span>Pre-Production Physical Sample</span>
            </li>
            <li className="flex items-center gap-2">
              <CheckCircle2 className="w-4 h-4 text-[#159A49] shrink-0" />
              <span>100% GST Compliant Tax Invoice</span>
            </li>
            <li className="flex items-center gap-2">
              <CheckCircle2 className="w-4 h-4 text-[#159A49] shrink-0" />
              <span>Office &amp; Employee Doorstep Delivery</span>
            </li>
          </ul>
          {bootstrap.company?.phone && (
            <p className="pt-2 border-t border-[#E2E4E7] text-xs font-heading font-semibold text-[#181A1C]">
              Direct Desk: {bootstrap.company.phone}
            </p>
          )}
        </div>
      </section>

      {catalog.data.length > 0 && (
        <section className="space-y-6">
          <div className="flex items-center justify-between gap-4">
            <h2 className="font-heading text-2xl font-bold text-[#181A1C]">
              Popular Corporate Gifts in {cityName}
            </h2>
            <Link href="/products" className="text-sm font-heading font-semibold text-[#D32027] hover:underline">
              View All →
            </Link>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            {catalog.data.slice(0, 6).map((product) => (
              <ProductCard key={product.id} product={product} />
            ))}
          </div>
        </section>
      )}
    </div>
  );
}
