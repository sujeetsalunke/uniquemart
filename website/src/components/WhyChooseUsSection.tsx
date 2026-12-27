'use client';

import { useState } from 'react';
import Image from 'next/image';
import Link from 'next/link';
import { Award, Building2, CheckCircle2, Leaf, ShieldCheck, Truck } from 'lucide-react';
import type { ProductCategoryItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/media';

const WHY_ITEMS = [
  {
    id: 'operations',
    title: 'In-House Branding & Operations Studio',
    desc: 'Computerized embroidery, fiber laser engraving, and UV flatbed printing under one roof for strict quality control.',
    badgeBg: 'bg-[#FFF8DB] text-[#6E5200]',
    Icon: Building2,
    fallbackImg: '/images/hero-corporate-banner.jpg',
    catKeyword: 'apparel',
  },
  {
    id: 'quality',
    title: '24-Hr Mockups & Physical Sample QC',
    desc: 'Approve a digital logo placement proof in 24 hours and inspect a physical sample before full bulk production.',
    badgeBg: 'bg-[#E8F7EE] text-[#0D632E]',
    Icon: ShieldCheck,
    fallbackImg: '/images/hero-corporate-banner.jpg',
    catKeyword: 'kit',
  },
  {
    id: 'sustainable',
    title: 'Sustainable & Eco-Friendly Sourcing',
    desc: 'Curated jute bags, bamboo desk organizers, and reusable stainless steel drinkware with eco-conscious packaging.',
    badgeBg: 'bg-[#E6F4FA] text-[#004E78]',
    Icon: Leaf,
    fallbackImg: '/images/hero-corporate-banner.jpg',
    catKeyword: 'bag',
  },
  {
    id: 'delivery',
    title: 'Pan-India GST Dispatch & Doorstep Kits',
    desc: '100% GST tax invoices with HSN codes plus trackable delivery to corporate offices or individual employee homes.',
    badgeBg: 'bg-[#FDECEC] text-[#8F1419]',
    Icon: Truck,
    fallbackImg: '/images/hero-corporate-banner.jpg',
    catKeyword: 'festive',
  },
  {
    id: 'trust',
    title: 'Direct Factory Pricing & Dedicated Desk',
    desc: 'Transparent bulk volume slabs starting at MOQ 25+ with a single account coordinator from quote to delivery.',
    badgeBg: 'bg-[#FFF8DB] text-[#6E5200]',
    Icon: Award,
    fallbackImg: '/images/hero-corporate-banner.jpg',
    catKeyword: 'drinkware',
  },
];

export function WhyChooseUsSection({ categories }: { categories: ProductCategoryItem[] }) {
  const [activeId, setActiveId] = useState(WHY_ITEMS[0].id);
  const activeItem = WHY_ITEMS.find((i) => i.id === activeId) || WHY_ITEMS[0];

  const matchedCat = categories.find((c) => c.name.toLowerCase().includes(activeItem.catKeyword));
  const previewImg =
    resolveCrmMediaUrl(matchedCat?.banner_url || matchedCat?.banner_path) || activeItem.fallbackImg;

  return (
    <section className="bg-white border-t border-[#E2E4E7] py-12 sm:py-14">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        {/* Centered Gold-Lined Heading */}
        <div className="space-y-1.5 text-center">
          <div className="flex items-center justify-center gap-4">
            <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
            <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#0B192C]">
              Why Choose Us
            </h2>
            <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
          </div>
          <p className="text-sm text-[#66686D] max-w-2xl mx-auto">
            Every corporate gift is thoughtfully curated, branded in-house, and delivered on schedule with GST compliance.
          </p>
        </div>

        {/* Interactive 2-Column Tab-to-Preview Split */}
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          {/* Left: Clickable Feature List */}
          <div className="lg:col-span-6 space-y-2.5">
            {WHY_ITEMS.map(({ id, title, desc, badgeBg, Icon }) => {
              const isActive = id === activeItem.id;
              return (
                <button
                  key={id}
                  type="button"
                  onClick={() => setActiveId(id)}
                  className={`w-full text-left p-4 rounded-xl border transition-all flex items-start gap-4 cursor-pointer ${
                    isActive
                      ? 'bg-[#F8FAFC] border-[#F5B800] border-l-4 border-l-[#0B192C] shadow-xs'
                      : 'bg-white border-[#E2E4E7] hover:border-[#AAABAE]'
                  }`}
                >
                  <span className={`w-10 h-10 rounded-xl ${badgeBg} flex items-center justify-center shrink-0`}>
                    <Icon className="w-5 h-5" />
                  </span>
                  <div className="space-y-1">
                    <p className="font-heading font-bold text-sm sm:text-[15px] text-[#0B192C]">
                      {title}
                    </p>
                    <p className="text-xs sm:text-[13px] text-[#5D5E61] leading-relaxed">
                      {desc}
                    </p>
                  </div>
                </button>
              );
            })}
          </div>

          {/* Right: Dynamic Visual Preview Card */}
          <div className="lg:col-span-6">
            <div className="relative aspect-[16/10] rounded-2xl overflow-hidden border border-[#E2E4E7] bg-[#0B192C] shadow-md">
              <Image
                src={previewImg}
                alt={activeItem.title}
                fill
                sizes="(max-width: 1024px) 100vw, 50vw"
                className="object-cover"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-[#081322]/95 via-[#081322]/45 to-transparent" />
              <div className="absolute bottom-0 left-0 right-0 p-6 sm:p-8 space-y-2.5 text-white">
                <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#F5B800] text-[#0B192C] text-xs font-heading font-bold">
                  <CheckCircle2 className="w-3.5 h-3.5" />
                  <span>Unique World Standard</span>
                </div>
                <h3 className="font-heading text-xl sm:text-2xl font-bold text-white">
                  {activeItem.title}
                </h3>
                <p className="text-xs sm:text-sm text-slate-200 leading-relaxed max-w-lg">
                  {activeItem.desc}
                </p>
                <div className="pt-1">
                  <Link
                    href="/quote-basket"
                    className="inline-flex items-center gap-1.5 text-xs sm:text-sm font-heading font-bold text-[#F5B800] hover:underline"
                  >
                    <span>Request a Bulk Quote →</span>
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
