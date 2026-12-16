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
          <div className="space-y-2 border-b border-slate-200 pb-5">
            <div className="flex items-center justify-between gap-2">
              <span className="text-xs font-heading font-semibold uppercase tracking-wider text-[#0284C7]">
                {product.category?.name || 'Corporate Merchandise'}
              </span>
              <span className="px-2.5 py-1 rounded-lg bg-slate-100 text-xs font-medium text-slate-600">
                SKU: {product.sku}
              </span>
            </div>

            <h1 className="font-heading text-2xl sm:text-4xl font-extrabold text-[#0F172A] leading-tight">
              {product.name}
            </h1>

            <div className="flex items-baseline gap-2 pt-1 tabular-nums">
              {showPrice ? (
                <>
                  <span className="font-heading text-2xl font-extrabold text-[#0F172A]">
                    ₹{Number(product.selling_price).toLocaleString('en-IN')}
                  </span>
                  <span className="text-xs text-slate-500">
                    / {product.uom || 'PCS'} (Base Price, Excl. GST • MOQ {product.moq})
                  </span>
                </>
              ) : (
                <span className="font-heading text-lg font-bold text-[#0284C7]">
                  Price on Request (Bulk Quote • MOQ {product.moq} {product.uom || 'PCS'})
                </span>
              )}
            </div>

            {product.short_description && (
              <p className="text-sm text-[#475569] leading-relaxed pt-2">{product.short_description}</p>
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
        <section className="pt-10 border-t border-slate-200 space-y-6">
          <h2 className="font-heading text-2xl font-bold text-[#0F172A]">Related Corporate Merchandise</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {related_products.slice(0, 4).map((item) => (
              <ProductCard key={item.id} product={item} />
            ))}
          </div>
        </section>
      )}

      <WhyUniqueWorld company={bootstrap.company} />
    </div>
  );
}
