import Image from 'next/image';
import Link from 'next/link';
import { ArrowRight, Package } from 'lucide-react';
import type { ProductCategoryItem, ProductItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/media';

interface SignatureRangeSectionProps {
  products: ProductItem[];
  categories: ProductCategoryItem[];
}

function CompactProductRow({ product }: { product: ProductItem }) {
  const imgUrl =
    resolveCrmMediaUrl(product.image_url) ||
    resolveCrmMediaUrl(product.primary_image_url) ||
    resolveCrmMediaUrl(product.media?.find((m) => m.is_primary)?.file_path || product.media?.[0]?.file_path);

  return (
    <Link
      href={`/products/${product.slug}`}
      className="group flex items-center gap-3 p-2.5 rounded-xl border border-[#E2E4E7] bg-white hover:border-[#F5B800] hover:shadow-xs transition-all"
    >
      <div className="relative w-16 h-16 rounded-lg bg-[#F8FAFC] border border-[#E2E4E7] overflow-hidden shrink-0">
        {imgUrl ? (
          <Image
            src={imgUrl}
            alt={product.name}
            fill
            sizes="64px"
            className="object-cover group-hover:scale-105 transition-transform duration-300"
          />
        ) : (
          <div className="w-full h-full flex items-center justify-center text-slate-300">
            <Package className="w-5 h-5" />
          </div>
        )}
      </div>
      <div className="min-w-0 flex-1 space-y-0.5">
        <h4 className="font-heading font-semibold text-xs sm:text-[13px] text-[#181A1C] group-hover:text-[#0077B6] line-clamp-1">
          {product.name}
        </h4>
        <div className="flex items-center justify-between text-xs tabular-nums">
          {product.show_price !== false && product.selling_price !== null ? (
            <span className="font-heading font-bold text-[#0B192C]">
              ₹{Number(product.selling_price).toLocaleString('en-IN')}
            </span>
          ) : (
            <span className="font-heading font-semibold text-[#0077B6]">Quote Only</span>
          )}
          <span className="text-[11px] text-[#66686D]">MOQ {product.moq}</span>
        </div>
      </div>
    </Link>
  );
}

export function SignatureRangeSection({ products, categories }: SignatureRangeSectionProps) {
  if (!products || products.length === 0) return null;

  const findCatBanner = (keyword: string, fallbackIdx: number) => {
    const match = categories.find((c) => c.name.toLowerCase().includes(keyword));
    const chosen = match || categories[fallbackIdx % Math.max(1, categories.length)];
    return resolveCrmMediaUrl(chosen?.banner_url || chosen?.banner_path) || '/images/hero-corporate-banner.jpg';
  };

  const matchProducts = (predicate: (p: ProductItem) => boolean, fallbackStart: number) => {
    const matched = products.filter(predicate).slice(0, 2);
    if (matched.length >= 2) return matched;
    const fallbacks = products.slice(fallbackStart, fallbackStart + 2);
    return [...matched, ...fallbacks].slice(0, 2);
  };

  const collections = [
    {
      title: 'Employee Joining Kits',
      subtitle: 'Welcome boxes with bottle, diary, pen & apparel.',
      href: '/categories/employee-joining-gift-sets',
      bgClass: 'bg-[#E6F4FA] border-[#0077B6]/20',
      img: findCatBanner('joining', 5),
      items: matchProducts(
        (p) =>
          p.sku.startsWith('UW-KIT') ||
          Boolean(p.category?.slug?.includes('kit') || p.category?.slug?.includes('welcome')),
        0
      ),
    },
    {
      title: 'Diwali & Festive Hampers',
      subtitle: 'Rigid magnetic gift boxes & gourmet dry fruit hampers.',
      href: '/categories/festive-occasion-hampers',
      bgClass: 'bg-[#FFF8DB] border-[#F5B800]/40',
      img: findCatBanner('festive', 6),
      items: matchProducts(
        (p) =>
          p.sku.startsWith('UW-FST') ||
          Boolean(p.category?.slug?.includes('festive') || p.category?.slug?.includes('hamper')),
        2
      ),
    },
    {
      title: 'Sustainable & Eco-Friendly',
      subtitle: 'Bamboo flasks, cork diaries & seed paper kits.',
      href: '/categories/eco-friendly-sustainable',
      bgClass: 'bg-[#E8F7EE] border-[#159A49]/25',
      img: findCatBanner('eco', 7),
      items: matchProducts(
        (p) =>
          p.sku.startsWith('UW-ECO') ||
          Boolean(
            p.category?.slug?.includes('eco') ||
              p.category?.slug?.includes('bamboo') ||
              p.category?.slug?.includes('cork') ||
              p.category?.slug?.includes('wheat')
          ),
        4
      ),
    },
  ];

  return (
    <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
      {/* Centered Gold-Lined Heading */}
      <div className="space-y-1 text-center">
        <div className="flex items-center justify-center gap-4">
          <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
          <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#0B192C]">
            Our Signature Range
          </h2>
          <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
        </div>
        <p className="text-sm text-[#66686D] max-w-2xl mx-auto">
          Curated B2B collections crafted for employee onboarding, festive gifting, and sustainable branding.
        </p>
      </div>

      {/* Compact 3-Column Collection Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {collections.map((col) => (
          <div
            key={col.title}
            className={`rounded-2xl border ${col.bgClass} p-4 flex flex-col justify-between gap-3.5`}
          >
            <Link href={col.href} className="group flex items-center gap-3.5">
              <div className="relative w-20 h-20 rounded-xl bg-white overflow-hidden border border-black/5 shrink-0">
                <Image
                  src={col.img}
                  alt={col.title}
                  fill
                  sizes="80px"
                  className="object-cover group-hover:scale-105 transition-transform duration-300"
                />
              </div>
              <div className="min-w-0 flex-1 space-y-1">
                <h3 className="font-heading font-bold text-base text-[#0B192C] group-hover:text-[#D32027] transition-colors leading-snug">
                  {col.title}
                </h3>
                <p className="text-xs text-[#5D5E61] line-clamp-2">{col.subtitle}</p>
                <span className="inline-flex items-center gap-1 text-xs font-heading font-semibold text-[#D32027]">
                  <span>View Collection</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </span>
              </div>
            </Link>

            <div className="space-y-2">
              {col.items.map((p) => (
                <CompactProductRow key={`${col.title}-${p.id}`} product={p} />
              ))}
            </div>
          </div>
        ))}
      </div>
    </section>
  );
}
