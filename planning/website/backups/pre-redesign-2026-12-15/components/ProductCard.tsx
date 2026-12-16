import Link from 'next/link';
import Image from 'next/image';
import { Package } from 'lucide-react';
import type { ProductItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/crm-api';

interface ProductCardProps {
  product: ProductItem;
}

export function ProductCard({ product }: ProductCardProps) {
  const imageUrl =
    resolveCrmMediaUrl(product.image_url) ||
    resolveCrmMediaUrl(product.primary_image_url) ||
    resolveCrmMediaUrl(product.media?.find((m) => m.is_primary)?.file_path || product.media?.[0]?.file_path);

  return (
    <article className="group bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col transition-all duration-200 hover:border-slate-300 hover:shadow-[0_14px_30px_-12px_rgba(15,23,42,0.12)]">
      <Link href={`/products/${product.slug}`} className="block relative aspect-[4/3] bg-slate-50 overflow-hidden border-b border-slate-100">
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
          <span className="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-white/95 backdrop-blur-xs border border-slate-200 text-[10px] font-heading font-semibold text-[#0F172A]">
            Custom Branding
          </span>
        )}
      </Link>

      <div className="p-4 flex-1 flex flex-col justify-between gap-3">
        <div className="space-y-1">
          <p className="text-[11px] font-heading font-semibold uppercase tracking-wider text-slate-500 truncate">
            {product.category?.name || 'Corporate Merchandise'}
          </p>
          <h3 className="font-heading font-semibold text-[#0F172A] text-[15px] leading-snug line-clamp-2 group-hover:text-[#DC2626] transition-colors">
            <Link href={`/products/${product.slug}`}>{product.name}</Link>
          </h3>
        </div>

        <div className="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 tabular-nums">
          <div>
            {product.show_price !== false && product.selling_price !== null ? (
              <>
                <span className="font-heading text-sm font-bold text-[#0F172A]">
                  ₹{Number(product.selling_price).toLocaleString('en-IN')}
                </span>
                <span className="text-[11px] text-slate-500"> / {product.uom || 'PCS'}</span>
              </>
            ) : (
              <span className="font-heading text-xs font-bold text-[#0284C7]">Price on Request</span>
            )}
          </div>
          <span className="px-2 py-0.5 rounded-lg bg-slate-100 text-[11px] font-semibold text-slate-700">
            MOQ {product.moq}
          </span>
        </div>

        <div className="grid grid-cols-2 gap-2 pt-1">
          <Link
            href={`/products/${product.slug}`}
            className="inline-flex items-center justify-center h-9 rounded-lg border border-slate-200 text-xs font-heading font-semibold text-[#0F172A] hover:border-[#0F172A] hover:bg-slate-50 transition-colors"
          >
            View Details
          </Link>
          <Link
            href={`/products/${product.slug}#enquire`}
            className="inline-flex items-center justify-center h-9 rounded-lg bg-[#DC2626] hover:bg-[#B91C1C] text-white text-xs font-heading font-semibold transition-colors"
          >
            Quick Enquire
          </Link>
        </div>
      </div>
    </article>
  );
}
