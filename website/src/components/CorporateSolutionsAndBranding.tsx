import Link from 'next/link';
import Image from 'next/image';
import {
  ArrowRight,
  Award,
  Building2,
  Handshake,
  Leaf,
  Settings,
  Truck,
} from 'lucide-react';
import type { ProductCategoryItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/media';

const TRUST_BAR_ITEMS = [
  { label: 'Bulk Order Specialist', Icon: Handshake },
  { label: 'Custom Branding & Printing', Icon: Settings },
  { label: 'Premium Quality', Icon: Award },
  { label: 'Pan India Delivery', Icon: Truck },
  { label: 'B2B & Corporate Solutions', Icon: Building2 },
  { label: 'Sustainable & Eco-Friendly Options', Icon: Leaf },
];

const BRANDING_METHODS_STRIP = [
  {
    name: 'Embroidery',
    gradient: 'from-[#0F2744] via-[#1B3A63] to-[#0B192C]',
    accent: 'text-[#F5B800]',
  },
  {
    name: 'DTF Printing',
    gradient: 'from-[#1D3557] via-[#457B9D] to-[#0B192C]',
    accent: 'text-[#F5B800]',
  },
  {
    name: 'Sublimation',
    gradient: 'from-[#5B21B6] via-[#D32027] to-[#0B192C]',
    accent: 'text-[#F5B800]',
  },
  {
    name: 'Screen Printing',
    gradient: 'from-[#14532D] via-[#159A49] to-[#0B192C]',
    accent: 'text-[#F5B800]',
  },
  {
    name: 'Heat Transfer',
    gradient: 'from-[#1E293B] via-[#334155] to-[#0B192C]',
    accent: 'text-[#F5B800]',
  },
];

export function CorporateDarkTrustBar() {
  return (
    <section className="bg-[#0B192C] text-white border-y border-white/10 py-5">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        {TRUST_BAR_ITEMS.map(({ label, Icon }) => (
          <div key={label} className="flex items-center gap-2.5">
            <Icon className="w-6 h-6 text-[#F5B800] shrink-0 stroke-[1.75]" />
            <span className="text-xs sm:text-[13px] font-heading font-semibold text-slate-100 leading-snug">
              {label}
            </span>
          </div>
        ))}
      </div>
    </section>
  );
}

export function CorporateSolutionsAndBranding({ categories }: { categories: ProductCategoryItem[] }) {
  const findBanner = (keyword: string, fallbackIdx: number) => {
    const match = categories.find((c) => c.name.toLowerCase().includes(keyword));
    const chosen = match || categories[fallbackIdx];
    return resolveCrmMediaUrl(chosen?.banner_url || chosen?.banner_path) || '/images/hero-corporate-banner.jpg';
  };

  const solutionCards = [
    {
      title: 'Corporate Uniforms',
      href: '/products?category=corporate-apparel-uniforms',
      img: findBanner('apparel', 0),
    },
    {
      title: 'Employee Welcome Kits',
      href: '/occasions/welcome-kits',
      img: findBanner('kit', 5),
    },
    {
      title: 'Festive & Occasion Gifts',
      href: '/occasions/diwali-gifts',
      img: findBanner('festive', 2),
    },
    {
      title: 'Event Merchandise',
      href: '/occasions/events-exhibitions',
      img: findBanner('bag', 3),
    },
  ];

  return (
    <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-8">
      {/* Corporate Solutions for Every Business Need — Centered Gold-Lined Heading */}
      <div className="space-y-6">
        <div className="flex items-center justify-center gap-4">
          <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
          <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#181A1C] text-center">
            Corporate Solutions for Every Business Need
          </h2>
          <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          {solutionCards.map((card) => (
            <Link
              key={card.title}
              href={card.href}
              className="group relative aspect-[16/10] rounded-2xl overflow-hidden border border-[#E2E4E7] bg-[#0B192C] shadow-sm hover:shadow-lg transition-all"
            >
              <Image
                src={card.img}
                alt={card.title}
                fill
                sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 25vw"
                className="object-cover group-hover:scale-105 transition-transform duration-300"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-[#081322]/90 via-[#081322]/20 to-transparent" />
              <div className="absolute bottom-0 left-0 right-0 p-4 flex items-center justify-between gap-2">
                <h3 className="font-heading font-bold text-[15px] text-white">{card.title}</h3>
                <span className="w-7 h-7 rounded-full bg-[#F5B800] text-[#0B192C] flex items-center justify-center shrink-0 group-hover:translate-x-0.5 transition-transform">
                  <ArrowRight className="w-4 h-4" />
                </span>
              </div>
            </Link>
          ))}
        </div>
      </div>

      {/* Custom Branding & Printing — Dark Navy + 5 Diagonal Slanted Panels */}
      <div className="rounded-2xl bg-[#0B192C] text-white overflow-hidden grid grid-cols-1 lg:grid-cols-12 items-stretch border border-[#1E3A5F]">
        <div className="lg:col-span-4 p-6 sm:p-8 flex flex-col justify-center space-y-3">
          <h3 className="font-heading text-xl sm:text-2xl font-bold text-white leading-snug">
            Custom Branding &amp; Printing
          </h3>
          <p className="text-sm text-slate-300 leading-relaxed">
            Make your brand visible on every product.
          </p>
          <div className="pt-1">
            <Link
              href="/bulk-branding"
              className="inline-flex items-center gap-2 px-5 h-10 rounded-full bg-[#F5B800] hover:bg-[#E0A800] text-[#0B192C] font-heading font-bold text-xs sm:text-sm transition-colors"
            >
              <span>Explore Branding Services</span>
              <ArrowRight className="w-4 h-4" />
            </Link>
          </div>
        </div>

        <div className="lg:col-span-8 grid grid-cols-2 sm:grid-cols-5 gap-2 p-3 sm:p-4 bg-[#081322]">
          {BRANDING_METHODS_STRIP.map((m, idx) => {
            const bgImg = solutionCards[idx % solutionCards.length]?.img || '/images/hero-corporate-banner.jpg';
            return (
              <Link
                key={m.name}
                href="/bulk-branding"
                className="group relative min-h-[120px] sm:min-h-[140px] rounded-xl overflow-hidden border border-white/15 flex items-end"
              >
                <Image
                  src={bgImg}
                  alt={m.name}
                  fill
                  sizes="(max-width: 640px) 50vw, 15vw"
                  className="object-cover opacity-55 group-hover:scale-110 transition-transform duration-300"
                />
                <div className={`absolute inset-0 bg-gradient-to-t ${m.gradient} opacity-80`} />
                <div className="relative z-10 w-full p-2.5 text-center bg-[#081322]/75 backdrop-blur-xs border-t border-white/10">
                  <p className="font-heading font-bold text-xs sm:text-[13px] text-white group-hover:text-[#F5B800] transition-colors">
                    {m.name}
                  </p>
                </div>
              </Link>
            );
          })}
        </div>
      </div>
    </section>
  );
}
