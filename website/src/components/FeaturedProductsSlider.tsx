'use client';

import { useState } from 'react';
import Image from 'next/image';
import Link from 'next/link';
import { ChevronLeft, ChevronRight, Package } from 'lucide-react';
import type { ProductItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/media';

export function FeaturedProductsSlider({ products }: { products: ProductItem[] }) {
  const [offset, setOffset] = useState(0);
  if (!products || products.length === 0) return null;

  const visibleCount = 6;
  const maxOffset = Math.max(0, products.length - visibleCount);
  const shown = products.slice(offset, offset + visibleCount);

  return (
    <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12 space-y-6">
      {/* Centered Gold-Lined Heading */}
      <div className="flex items-center justify-center gap-4">
        <span className="h-[1.5px] flex-1 max-w-[140px] bg-[#F5B800]" aria-hidden="true" />
        <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#181A1C] text-center">
          Featured Products
        </h2>
        <span className="h-[1.5px] flex-1 max-w-[140px] bg-[#F5B800]" aria-hidden="true" />
      </div>

      <div className="relative flex items-center gap-2">
        {products.length > visibleCount && (
          <button
            type="button"
            onClick={() => setOffset((prev) => Math.max(0, prev - 1))}
            disabled={offset === 0}
            aria-label="Previous featured products"
            className="hidden md:flex w-9 h-9 rounded-full border border-[#E2E4E7] bg-white items-center justify-center text-[#181A1C] hover:border-[#F5B800] disabled:opacity-40 shrink-0 cursor-pointer"
          >
            <ChevronLeft className="w-4 h-4" />
          </button>
        )}

        <div className="flex-1 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
          {shown.map((product) => {
            const imgUrl =
              resolveCrmMediaUrl(product.image_url) ||
              resolveCrmMediaUrl(product.primary_image_url) ||
              resolveCrmMediaUrl(product.media?.find((m) => m.is_primary)?.file_path || product.media?.[0]?.file_path);

            return (
              <article
                key={product.id}
                className="group rounded-2xl border border-[#E2E4E7] bg-white p-3.5 flex flex-col justify-between text-center hover:border-[#F5B800] hover:shadow-md transition-all"
              >
                <Link href={`/products/${product.slug}`} className="block space-y-3">
                  <div className="relative aspect-square rounded-xl bg-[#F8FAFC] overflow-hidden">
                    {imgUrl ? (
                      <Image
                        src={imgUrl}
                        alt={product.name}
                        fill
                        sizes="(max-width: 640px) 50vw, 16vw"
                        className="object-contain p-2 group-hover:scale-105 transition-transform duration-300"
                      />
                    ) : (
                      <div className="w-full h-full flex items-center justify-center text-slate-300">
                        <Package className="w-8 h-8" />
                      </div>
                    )}
                  </div>
                  <h3 className="font-heading font-semibold text-[13px] sm:text-sm text-[#181A1C] line-clamp-2 leading-snug group-hover:text-[#0B192C]">
                    {product.name}
                  </h3>
                </Link>

                <div className="pt-2 space-y-2.5">
                  <p className="text-xs font-medium text-[#66686D] tabular-nums">
                    MOQ: {product.moq} {product.uom || 'Pcs'}
                  </p>
                  <Link
                    href={`/products/${product.slug}#enquire`}
                    className="inline-flex items-center justify-center w-full h-8 rounded-full border border-[#F5B800] bg-[#FFF8DB]/40 hover:bg-[#F5B800] text-[#181A1C] font-heading font-semibold text-xs transition-colors"
                  >
                    Request Quote
                  </Link>
                </div>
              </article>
            );
          })}
        </div>

        {products.length > visibleCount && (
          <button
            type="button"
            onClick={() => setOffset((prev) => Math.min(maxOffset, prev + 1))}
            disabled={offset >= maxOffset}
            aria-label="Next featured products"
            className="hidden md:flex w-9 h-9 rounded-full border border-[#E2E4E7] bg-white items-center justify-center text-[#181A1C] hover:border-[#F5B800] disabled:opacity-40 shrink-0 cursor-pointer"
          >
            <ChevronRight className="w-4 h-4" />
          </button>
        )}
      </div>
    </section>
  );
}
