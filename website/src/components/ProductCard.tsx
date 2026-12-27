import Link from 'next/link';
import Image from 'next/image';
import { Package } from 'lucide-react';
import type { ProductItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/media';

interface ProductCardProps {
  product: ProductItem;
}

export function ProductCard({ product }: ProductCardProps) {
  const imageUrl =
    resolveCrmMediaUrl(product.image_url) ||
    resolveCrmMediaUrl(product.primary_image_url) ||
    resolveCrmMediaUrl(product.media?.find((m) => m.is_primary)?.file_path || product.media?.[0]?.file_path);

  return (
    <article className="group bg-white border border-[#E2E4E7] rounded-xl overflow-hidden flex flex-col transition-all duration-200 hover:border-[#AAABAE] hover:shadow-[0_14px_30px_-12px_rgba(18,19,22,0.12)]">
      <Link href={`/products/${product.slug}`} className="block relative aspect-[4/3] bg-[#F3F5F7] overflow-hidden border-b border-[#E2E4E7]">
        {imageUrl ? (
          <Image
            src={imageUrl}
            alt={product.name}
            fill
            sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 25vw"
            className="object-cover transition-transform duration-300 group-hover:scale-105"
          />
        ) : (
          <div className="w-full h-full flex flex-col items-center justify-center text-slate-300 gap-2">
            <Package className="w-9 h-9" />
            <span className="text-[11px] font-mono uppercase tracking-wider text-slate-400">{product.sku}</span>
          </div>
        )}
        {product.category?.is_customizable && (
          <span className="absolute top-3 left-3 px-3 py-1 rounded-full bg-white/95 backdrop-blur-xs border border-[#E2E4E7] text-xs font-heading font-semibold text-[#181A1C]">
            Custom Branding
          </span>
        )}
      </Link>

      <div className="p-4 flex-1 flex flex-col justify-between gap-3">
        <div className="space-y-1">
          <div className="flex items-center justify-between gap-2">
            <p className="text-xs font-heading font-medium text-[#66686D] truncate">
              {product.category?.name || 'Corporate Merchandise'}
            </p>
            {product.brand?.name && (
              <span className="text-[10px] font-heading font-semibold uppercase tracking-wide text-[#0077B6] bg-[#E8F4FA] px-2 py-0.5 rounded-full shrink-0">
                {product.brand.name}
              </span>
            )}
          </div>
          <h3 className="font-heading font-semibold text-[#181A1C] text-[15px] sm:text-base leading-snug line-clamp-2 group-hover:text-[#D32027] transition-colors">
            <Link href={`/products/${product.slug}`}>{product.name}</Link>
          </h3>
          {product.colors && product.colors.length > 0 && (
            <div className="flex flex-wrap items-center gap-1 pt-1">
              {product.colors.slice(0, 5).map((c) => (
                <span
                  key={c}
                  className="text-[10px] px-1.5 py-0.5 rounded bg-[#F3F5F7] border border-[#E2E4E7] text-[#5D5E61]"
                >
                  {c}
                </span>
              ))}
              {product.colors.length > 5 && (
                <span className="text-[10px] text-[#66686D]">+{product.colors.length - 5}</span>
              )}
            </div>
          )}
        </div>

        <div className="pt-2.5 border-t border-[#E2E4E7] flex items-center justify-between gap-2 tabular-nums">
          <div>
            {product.show_price !== false && product.selling_price !== null ? (
              <>
                <span className="font-heading text-base sm:text-[17px] font-bold text-[#181A1C]">
                  ₹{Number(product.selling_price).toLocaleString('en-IN')}
                </span>
                <span className="text-xs text-[#66686D]"> / {product.uom || 'PCS'}</span>
              </>
            ) : (
              <span className="font-heading text-[13px] font-bold text-[#0077B6]">Price on Request</span>
            )}
          </div>
          <span className="px-2.5 py-0.5 rounded-full bg-[#E8F7EE] text-xs font-semibold text-[#0D632E]">
            MOQ {product.moq}
          </span>
        </div>

        <div className="grid grid-cols-2 gap-2 pt-1">
          <Link
            href={`/products/${product.slug}`}
            className="inline-flex items-center justify-center h-9 rounded-full border border-[#E2E4E7] text-[13px] font-heading font-semibold text-[#181A1C] hover:border-[#121316] hover:bg-[#F3F5F7] transition-colors"
          >
            View Details
          </Link>
          <Link
            href={`/products/${product.slug}#enquire`}
            className="inline-flex items-center justify-center h-9 rounded-full bg-[#D32027] hover:bg-[#B4191F] text-white text-[13px] font-heading font-semibold transition-colors"
          >
            Quick Enquire
          </Link>
        </div>
      </div>
    </article>
  );
}
