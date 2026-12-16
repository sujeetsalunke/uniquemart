import type { ProductItem } from '@/types/crm';

export function DynamicSpecsCard({ product }: { product: ProductItem }) {
  const showFabric = Boolean(product.category?.show_fabric_spec && product.fabric);
  const specEntries = product.specs_json ? Object.entries(product.specs_json).filter(([, v]) => Boolean(v)) : [];

  return (
    <div className="pt-4 border-t border-slate-200 space-y-3">
      <h2 className="font-heading font-bold text-sm text-[#0F172A]">Specifications &amp; Commercial Details</h2>

      <dl className="divide-y divide-slate-100 text-xs sm:text-[13px]">
        <div className="py-2.5 flex items-center justify-between gap-4">
          <dt className="text-slate-500">Minimum Order Quantity (MOQ)</dt>
          <dd className="font-semibold text-[#0F172A] tabular-nums">{product.moq} {product.uom || 'PCS'}</dd>
        </div>

        {product.hsn_code && (
          <div className="py-2.5 flex items-center justify-between gap-4">
            <dt className="text-slate-500">HSN / GST Slab</dt>
            <dd className="font-semibold text-[#0F172A] tabular-nums">
              {product.hsn_code} ({product.gst_rate ?? 18}% GST)
            </dd>
          </div>
        )}

        {showFabric && product.fabric && (
          <div className="py-2 flex items-center justify-between gap-4">
            <dt className="text-slate-500">Fabric &amp; Material</dt>
            <dd className="font-semibold text-[#0F172A] text-right">
              {[product.fabric.name, product.fabric.gsm ? `${product.fabric.gsm} GSM` : null, product.fabric.composition]
                .filter(Boolean)
                .join(' • ')}
            </dd>
          </div>
        )}

        {specEntries.map(([label, val]) => (
          <div key={label} className="py-2 flex items-center justify-between gap-4">
            <dt className="text-slate-500">{label}</dt>
            <dd className="font-semibold text-[#0F172A] text-right">{val}</dd>
          </div>
        ))}
      </dl>
    </div>
  );
}
