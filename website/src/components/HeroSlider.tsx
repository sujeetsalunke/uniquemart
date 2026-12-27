'use client';

import { useEffect, useState } from 'react';
import Image from 'next/image';
import Link from 'next/link';
import {
  ArrowRight,
  ChevronLeft,
  ChevronRight,
  Gift,
  Laptop,
  Printer,
  Shirt,
  Tag,
} from 'lucide-react';
import type { WebBannerItem } from '@/types/crm';

interface HeroSliderProps {
  banners: WebBannerItem[];
  crmMediaBaseUrl: string;
}

const HERO_CAPABILITIES = [
  { label: 'Apparel & Uniforms', Icon: Shirt, href: '/products?category=corporate-apparel-uniforms' },
  { label: 'Corporate Gifts', Icon: Gift, href: '/products?category=festive-gift-hampers' },
  { label: 'Promotional Products', Icon: Tag, href: '/products' },
  { label: 'Electronics & Gadgets', Icon: Laptop, href: '/products' },
  { label: 'Custom Branding', Icon: Printer, href: '/bulk-branding' },
];

function resolveBannerImage(banner: WebBannerItem | undefined, base: string): string | null {
  if (!banner) return null;
  const raw = banner.image_url || banner.image_path;
  if (!raw) return null;
  if (raw.startsWith('http://') || raw.startsWith('https://')) return raw;
  const clean = raw.replace(/^\/+/, '');
  if (clean.startsWith('storage/') || clean.startsWith('images/')) return `${base}/${clean}`;
  return `${base}/storage/${clean}`;
}

export function HeroSlider({ banners, crmMediaBaseUrl }: HeroSliderProps) {
  const [activeIndex, setActiveIndex] = useState(0);

  useEffect(() => {
    if (banners.length <= 1) return;
    const timer = setInterval(() => {
      setActiveIndex((prev) => (prev + 1) % banners.length);
    }, 6500);
    return () => clearInterval(timer);
  }, [banners.length]);

  const current = banners[activeIndex];
  const crmBannerImg = activeIndex > 0 ? resolveBannerImage(current, crmMediaBaseUrl) : null;
  const bgImageSrc = crmBannerImg || '/images/hero-corporate-banner.jpg';

  return (
    <section className="relative bg-[#0B192C] text-white overflow-hidden">
      {/* Background Studio Banner Image */}
      <div className="relative min-h-[460px] sm:min-h-[520px] lg:min-h-[560px] flex items-center">
        <Image
          src={bgImageSrc}
          alt={current?.title || 'Unique World Corporate Branding and Gifting Solutions'}
          fill
          priority
          sizes="100vw"
          className="object-cover object-right"
        />

        {/* Smooth Left-to-Right Navy Readability Gradient */}
        <div
          className="absolute inset-0 bg-gradient-to-r from-[#081322] via-[#0B192C]/92 sm:via-[#0B192C]/80 to-[#0B192C]/15"
          aria-hidden="true"
        />

        {/* Foreground Content */}
        <div className="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
          <div className="max-w-2xl space-y-6">
            <div className="space-y-2">
              <p className="font-heading italic text-xl sm:text-2xl font-medium text-slate-200">
                Complete
              </p>
              <h1 className="font-heading text-3xl sm:text-5xl lg:text-[52px] font-bold tracking-[-0.02em] leading-[1.08]">
                {current?.title ? (
                  <span className="text-[#F5B800]">{current.title}</span>
                ) : (
                  <>
                    <span className="text-[#F5B800]">Corporate Branding &amp; Gifting</span>{' '}
                    <span className="text-white">Solutions</span>
                  </>
                )}
              </h1>
            </div>

            {/* 5 Quick Capability Icons (matching attached design) */}
            <div className="grid grid-cols-3 sm:grid-cols-5 gap-3 pt-1">
              {HERO_CAPABILITIES.map(({ label, Icon, href }) => (
                <Link
                  key={label}
                  href={href}
                  className="group flex flex-col items-start gap-1.5 text-left"
                >
                  <span className="w-10 h-10 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-[#F5B800] group-hover:bg-[#F5B800] group-hover:text-[#0B192C] transition-colors">
                    <Icon className="w-5 h-5" />
                  </span>
                  <span className="text-xs font-heading font-medium text-slate-200 group-hover:text-white leading-tight">
                    {label}
                  </span>
                </Link>
              ))}
            </div>

            <p className="text-sm sm:text-base text-slate-200 max-w-xl leading-relaxed">
              {current?.subtitle ||
                'Everything your business needs, all in one place — custom logo apparel, welcome kits, and festive hampers with 100% GST invoicing.'}
            </p>

            {/* Primary Gold CTA + Outlined Bulk Quote CTA */}
            <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
              <Link
                href={current?.cta_url || '/products'}
                className="inline-flex items-center justify-center gap-2 min-h-[48px] px-7 rounded-full bg-[#F5B800] hover:bg-[#E0A800] text-[#0B192C] font-heading font-bold text-sm sm:text-[15px] shadow-lg transition-all hover:-translate-y-0.5"
              >
                <span>{current?.cta_text || 'Explore Products'}</span>
                <ArrowRight className="w-4 h-4" />
              </Link>
              <Link
                href="/quote-basket"
                className="inline-flex items-center justify-center min-h-[48px] px-7 rounded-full border border-white/40 bg-white/5 hover:bg-white/15 text-white font-heading font-semibold text-sm sm:text-[15px] backdrop-blur-xs transition-all"
              >
                Request a Bulk Quote
              </Link>
            </div>
          </div>
        </div>

        {/* Centered Bottom Slider Dots */}
        {banners.length > 1 && (
          <div className="absolute bottom-5 left-0 right-0 z-10 flex items-center justify-center gap-2">
            {banners.map((b, idx) => (
              <button
                key={b.id}
                type="button"
                onClick={() => setActiveIndex(idx)}
                aria-label={`View slide ${idx + 1}`}
                className={`h-2.5 rounded-full transition-all cursor-pointer ${
                  idx === activeIndex ? 'w-7 bg-[#F5B800]' : 'w-2.5 bg-white/40 hover:bg-white/75'
                }`}
              />
            ))}
          </div>
        )}
      </div>
    </section>
  );
}
