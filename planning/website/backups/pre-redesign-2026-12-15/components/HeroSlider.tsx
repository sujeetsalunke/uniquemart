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
    <section className="relative bg-white border-b border-slate-200">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 lg:py-16">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
          {/* Left Editorial Column */}
          <div className="lg:col-span-6 space-y-5">
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-[#F8FAFC] border border-slate-200 text-[11px] font-heading font-bold uppercase tracking-wider text-slate-700">
              <span className="w-2 h-2 rounded-xs bg-[#DC2626]" />
              <span>B2B Corporate Gifting &amp; Apparel</span>
            </div>

            <h1 className="font-heading text-3xl sm:text-5xl font-extrabold text-[#0F172A] tracking-[-0.025em] leading-[1.1]">
              {current?.title || 'Custom Corporate Gifting & Branded Apparel'}
            </h1>

            <p className="text-[#475569] text-[15px] sm:text-lg leading-relaxed max-w-xl">
              {current?.subtitle ||
                'Curated employee onboarding kits, custom logo apparel, and festive corporate hampers manufactured & dispatched Pan-India with 100% GST invoicing.'}
            </p>

            <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
              <ButtonLink href={current?.cta_url || '/products'} variant="primary" size="lg">
                <span>{current?.cta_text || 'Explore Catalog'}</span>
                <ArrowRight className="w-4 h-4" />
              </ButtonLink>
              <ButtonLink href="/quote" variant="success" size="lg">
                <span>Request Bulk Quote</span>
              </ButtonLink>
            </div>

            <div className="grid grid-cols-3 gap-4 pt-6 border-t border-slate-200">
              <div>
                <p className="font-heading text-lg sm:text-xl font-extrabold text-[#0F172A] tabular-nums">25+ Units</p>
                <p className="text-xs text-slate-500 mt-0.5">Flexible Bulk MOQ</p>
              </div>
              <div>
                <p className="font-heading text-lg sm:text-xl font-extrabold text-[#0F172A] tabular-nums">24 Hours</p>
                <p className="text-xs text-slate-500 mt-0.5">Free Logo Mockup</p>
              </div>
              <div>
                <p className="font-heading text-lg sm:text-xl font-extrabold text-[#0F172A] tabular-nums">100% GST</p>
                <p className="text-xs text-slate-500 mt-0.5">Input Tax Credit</p>
              </div>
            </div>
          </div>

          {/* Right Clean Image Slider */}
          <div className="lg:col-span-6 space-y-3">
            <div className="relative aspect-[16/10] rounded-xl overflow-hidden border border-slate-200 shadow-md bg-[#F8FAFC]">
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
