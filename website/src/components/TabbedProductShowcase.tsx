'use client';

import { useMemo, useState } from 'react';
import Link from 'next/link';
import type { ProductItem } from '@/types/crm';
import { ProductCard } from './ProductCard';

interface TabbedProductShowcaseProps {
  products: ProductItem[];
}

const TABS = [
  { id: 'all', label: 'All Featured' },
  { id: 'apparel', label: 'Apparel' },
  { id: 'drinkware', label: 'Drinkware' },
  { id: 'bags-kits', label: 'Bags & Kits' },
] as const;

type TabId = (typeof TABS)[number]['id'];

function matchesTab(product: ProductItem, tab: TabId): boolean {
  if (tab === 'all') return true;
  const catText = `${product.category?.slug || ''} ${product.category?.name || ''} ${product.name}`.toLowerCase();
  if (tab === 'apparel') return /apparel|polo|shirt|hoodie|jacket|uniform/.test(catText);
  if (tab === 'drinkware') return /drinkware|flask|bottle|tumbler|mug|sipper/.test(catText);
  if (tab === 'bags-kits') return /bag|jute|tote|backpack|kit|hamper/.test(catText);
  return true;
}

export function TabbedProductShowcase({ products }: TabbedProductShowcaseProps) {
  const [activeTab, setActiveTab] = useState<TabId>('all');

  const filtered = useMemo(() => {
    const list = products.filter((p) => matchesTab(p, activeTab));
    return list.length > 0 ? list.slice(0, 8) : products.slice(0, 8);
  }, [products, activeTab]);

  if (products.length === 0) return null;

  return (
    <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-16 space-y-8">
      <div className="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-[#E2E4E7] pb-5">
        <div className="space-y-1">
          <h2 className="font-heading text-2xl sm:text-[28px] font-bold text-[#181A1C]">
            Corporate Gifts &amp; Custom Apparel
          </h2>
          <p className="text-sm sm:text-[15px] text-[#66686D]">
            Select a category tab to preview popular bulk merchandise with transparent MOQ.
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2">
          {TABS.map((tab) => (
            <button
              key={tab.id}
              type="button"
              onClick={() => setActiveTab(tab.id)}
              className={`px-4 h-10 rounded-full text-xs sm:text-sm font-heading font-semibold border transition-colors cursor-pointer ${
                activeTab === tab.id
                  ? 'bg-[#121316] border-[#121316] text-white'
                  : 'bg-white border-[#E2E4E7] text-[#5D5E61] hover:border-[#121316] hover:text-[#181A1C]'
              }`}
            >
              {tab.label}
            </button>
          ))}
          <Link href="/products" className="ms-2 text-sm font-heading font-semibold text-[#D32027] hover:underline">
            View All →
          </Link>
        </div>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        {filtered.map((product) => (
          <ProductCard key={product.id} product={product} />
        ))}
      </div>
    </section>
  );
}
