import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import Link from 'next/link';
import { getBootstrapData, getProductBySlug } from '@/lib/crm-api';
import { ProductGallery } from '@/components/ProductGallery';
import { DynamicSpecsCard } from '@/components/DynamicSpecsCard';
import { ProductConfigurator } from '@/components/ProductConfigurator';
import { ProductCard } from '@/components/ProductCard';
import { WhyUniqueWorld } from '@/components/WhyUniqueWorld';

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const detail = await getProductBySlug(slug);
  if (!detail?.product) {
    return { title: 'Product Not Found' };
  }

  const p = detail.product;
  return {
    title: p.meta_title || `${p.name} — Custom Corporate Merchandise`,
    description:
      p.meta_description ||
      p.short_description ||
      `Order ${p.name} in bulk (MOQ ${p.moq}) with custom corporate logo branding and GST billing.`,
    keywords: p.meta_keywords || undefined,
    alternates: { canonical: `/products/${p.slug}` },
  };
}

export default async function ProductDetailPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const [detail, bootstrap] = await Promise.all([getProductBySlug(slug), getBootstrapData()]);
  if (!detail?.product) {
    notFound();
  }

  const { product, customization_options = [], print_positions = [], related_products = [] } = detail;
  const crmMediaBaseUrl = (process.env.NEXT_PUBLIC_CRM_MEDIA_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
  const showPrice = product.show_price !== false && product.selling_price !== null;

  const jsonLd = {
    '@context': 'https://schema.org',
    '@type': 'Product',
    name: product.name,
    sku: product.sku,
    description: product.short_description || product.name,
    ...(showPrice
      ? {
          offers: {
            '@type': 'Offer',
            priceCurrency: 'INR',
            price: product.selling_price,
            availability: 'https://schema.org/InStock',
          },
        }
      : {}),
  };

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 pb-28 lg:pb-16 space-y-12">
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }}
      />

      {/* Breadcrumb */}
      <nav aria-label="Breadcrumb" className="text-xs text-slate-500 flex flex-wrap items-center gap-2">
        <Link href="/" className="hover:text-[#0284C7]">Home</Link>
        <span>/</span>
        <Link href="/products" className="hover:text-[#0284C7]">Products</Link>
        {product.category && (
          <>
            <span>/</span>
            <Link href={`/categories/${product.category.slug}`} className="hover:text-[#0284C7]">
              {product.category.name}
            </Link>
          </>
        )}
        <span>/</span>
        <span className="font-semibold text-[#0F172A] truncate">{product.name}</span>
      </nav>

      {/* 2-Column Sticky Layout */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
        <div className="lg:col-span-6 lg:sticky lg:top-28 space-y-4">
          <ProductGallery
            productName={product.name}
            sku={product.sku}
            media={product.media || []}
            crmMediaBaseUrl={crmMediaBaseUrl}
          />
          <DynamicSpecsCard product={product} />
        </div>

        <div className="lg:col-span-6 space-y-5">
          <div className="space-y-2.5 border-b border-[#E2E4E7] pb-5">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div className="flex items-center gap-2">
                {product.category?.is_customizable && (
                  <span className="px-3 py-1 rounded-full bg-[#FDECEC] text-[#8F1419] text-xs font-heading font-semibold">
                    Custom Branding
                  </span>
                )}
                <span className="text-xs font-heading font-semibold text-[#0077B6]">
                  {product.category?.name || 'Corporate Merchandise'}
                </span>
              </div>
              <span className="px-2.5 py-1 rounded-full bg-[#F3F5F7] border border-[#E2E4E7] text-xs font-medium text-[#5D5E61]">
                SKU: {product.sku}
              </span>
            </div>

            <h1 className="font-heading text-2xl sm:text-4xl font-bold text-[#181A1C] leading-tight">
              {product.name}
            </h1>

            <div className="flex flex-wrap items-center gap-2.5 pt-1 tabular-nums">
              {showPrice ? (
                <>
                  <span className="font-heading text-2xl font-bold text-[#181A1C]">
                    ₹{Number(product.selling_price).toLocaleString('en-IN')}
                  </span>
                  <span className="text-xs text-[#66686D]">
                    / {product.uom || 'PCS'}
                  </span>
                </>
              ) : (
                <span className="font-heading text-lg font-bold text-[#0077B6]">
                  Price on Request
                </span>
              )}
              <span className="px-3 py-1 rounded-full bg-[#F3F5F7] border border-[#E2E4E7] text-xs font-heading font-semibold text-[#181A1C]">
                MOQ {product.moq} Units
              </span>
              <span className="px-3 py-1 rounded-full bg-[#E8F7EE] text-xs font-heading font-semibold text-[#0D632E]">
                100% GST Input Tax Credit
              </span>
            </div>

            {product.short_description && (
              <p className="text-sm text-[#5D5E61] leading-relaxed pt-2">{product.short_description}</p>
            )}
          </div>

          <ProductConfigurator
            product={product}
            customizationOptions={customization_options}
            printPositions={print_positions}
          />
        </div>
      </div>

      {/* Related Products */}
      {related_products.length > 0 && (
        <section className="pt-10 border-t border-[#E2E4E7] space-y-6">
          <div className="flex items-center justify-between gap-4">
            <h2 className="font-heading text-2xl font-bold text-[#181A1C]">
              Pair in an Employee Welcome Kit
            </h2>
            <Link
              href="/products"
              className="inline-flex items-center px-4 py-2 rounded-full border border-[#E2E4E7] bg-white text-xs sm:text-sm font-heading font-semibold text-[#181A1C] hover:border-[#121316]"
            >
              View All
            </Link>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            {related_products.slice(0, 3).map((item) => (
              <ProductCard key={item.id} product={item} />
            ))}
          </div>
        </section>
      )}

      <WhyUniqueWorld company={bootstrap.company} />
    </div>
  );
}
