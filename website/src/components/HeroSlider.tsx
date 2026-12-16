'use client';

import { useEffect, useState } from 'react';
import Image from 'next/image';
import { ArrowRight, ChevronLeft, ChevronRight } from 'lucide-react';
import type { WebBannerItem } from '@/types/crm';
import { ButtonLink } from './ui/Button';

interface HeroSliderProps {
  banners: WebBannerItem[];
  crmMediaBaseUrl: string;
}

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
    }, 6000);
    return () => clearInterval(timer);
  }, [banners.length]);

  const current = banners[activeIndex];
  const bannerImgSrc = resolveBannerImage(current, crmMediaBaseUrl);

  return (
    <section className="relative bg-white border-b border-[#E2E4E7]">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 lg:py-16">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
          {/* Left Editorial Column */}
          <div className="lg:col-span-6 space-y-5">
            <span className="inline-flex items-center px-3 py-1 rounded-full bg-[#FDECEC] text-[#8F1419] font-heading text-xs font-semibold">
              Unique World — B2B Corporate Gifting &amp; Apparel
            </span>

            <h1 className="font-heading text-3xl sm:text-5xl font-bold text-[#181A1C] tracking-[-0.02em] leading-[1.12]">
              {current?.title || 'Custom Corporate Gifting & Branded Apparel'}
            </h1>

            <p className="text-[#5D5E61] text-base sm:text-[17px] leading-relaxed max-w-xl">
              {current?.subtitle ||
                'Curated employee onboarding kits, custom logo apparel, and festive corporate hampers manufactured & dispatched Pan-India with 100% GST invoicing.'}
            </p>

            <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
              <ButtonLink href={current?.cta_url || '/products'} variant="primary" size="lg">
                <span>{current?.cta_text || 'Explore Catalog'}</span>
                <ArrowRight className="w-4 h-4" />
              </ButtonLink>
              <ButtonLink href="/quote" variant="secondary" size="lg">
                <span>Request Bulk Quote</span>
              </ButtonLink>
            </div>

            <div className="grid grid-cols-3 gap-4 pt-6 border-t border-[#E2E4E7]">
              <div>
                <p className="font-heading text-lg sm:text-xl font-bold text-[#181A1C] tabular-nums">25+ Units</p>
                <p className="text-xs sm:text-sm text-[#66686D] mt-0.5">Flexible Bulk MOQ</p>
              </div>
              <div>
                <p className="font-heading text-lg sm:text-xl font-bold text-[#181A1C] tabular-nums">24 Hours</p>
                <p className="text-xs sm:text-sm text-[#66686D] mt-0.5">Free Logo Mockup</p>
              </div>
              <div>
                <p className="font-heading text-lg sm:text-xl font-bold text-[#181A1C] tabular-nums">100% GST</p>
                <p className="text-xs sm:text-sm text-[#66686D] mt-0.5">Input Tax Credit</p>
              </div>
            </div>
          </div>

          {/* Right Clean Image Slider */}
          <div className="lg:col-span-6 space-y-3">
            <div className="relative aspect-[16/10] rounded-xl overflow-hidden border border-[#E2E4E7] shadow-md bg-[#F3F5F7]">
              {bannerImgSrc ? (
                <Image
                  src={bannerImgSrc}
                  alt={current?.title || 'Unique World Corporate Gifting'}
                  fill
                  priority
                  sizes="(max-width: 1024px) 100vw, 50vw"
                  className="object-cover"
                />
              ) : (
                <Image
                  src="/images/unique-world-logo.jpg"
                  alt="Unique World Corporate Gifting"
                  fill
                  priority
                  sizes="(max-width: 1024px) 100vw, 50vw"
                  className="object-contain p-10"
                />
              )}
            </div>

            {/* 3 Capability Pills below Hero visual (matching docs/design) */}
            <div className="grid grid-cols-3 gap-2.5 pt-1">
              <div className="rounded-xl bg-[#E6F4FA] text-[#004E78] px-3 py-2 text-center text-xs font-heading font-semibold">
                Embroidery &amp; Print
              </div>
              <div className="rounded-xl bg-[#E8F7EE] text-[#0D632E] px-3 py-2 text-center text-xs font-heading font-semibold">
                Physical Samples
              </div>
              <div className="rounded-xl bg-[#FFF8DB] text-[#6E5200] px-3 py-2 text-center text-xs font-heading font-semibold">
                Pan-India Dispatch
              </div>
            </div>

            {banners.length > 1 && (
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-1.5">
                  {banners.map((b, idx) => (
                    <button
                      key={b.id}
                      type="button"
                      onClick={() => setActiveIndex(idx)}
                      aria-label={`View slide ${idx + 1}`}
                      className={`h-2 rounded-lg transition-all ${idx === activeIndex ? 'w-7 bg-[#DC2626]' : 'w-2 bg-slate-300 hover:bg-slate-400'}`}
                    />
                  ))}
                </div>
                <div className="flex items-center gap-2">
                  <button
                    type="button"
                    onClick={() => setActiveIndex((prev) => (prev - 1 + banners.length) % banners.length)}
                    aria-label="Previous banner"
                    className="w-9 h-9 rounded-lg border border-slate-200 bg-white flex items-center justify-center text-slate-700 hover:border-[#0284C7] hover:text-[#0284C7]"
                  >
                    <ChevronLeft className="w-4 h-4" />
                  </button>
                  <button
                    type="button"
                    onClick={() => setActiveIndex((prev) => (prev + 1) % banners.length)}
                    aria-label="Next banner"
                    className="w-9 h-9 rounded-lg border border-slate-200 bg-white flex items-center justify-center text-slate-700 hover:border-[#0284C7] hover:text-[#0284C7]"
                  >
                    <ChevronRight className="w-4 h-4" />
                  </button>
                </div>
              </div>
            )}
          </div>
        </div>
      </div>
    </section>
  );
}
