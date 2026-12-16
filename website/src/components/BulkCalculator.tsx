'use client';

import { Minus, Plus } from 'lucide-react';
import type { ProductBulkTier } from '@/types/crm';
import type { PricingCalculationResult } from '@/lib/pricing';
import { Alert } from './ui/Alert';

interface BulkCalculatorProps {
  moq: number;
  uom: string;
  showPrice?: boolean;
  qtyInput: number;
  onQtyChange: (qty: number) => void;
  bulkTiers: ProductBulkTier[];
  pricing: PricingCalculationResult;
}

export function BulkCalculator({
  moq,
  uom,
  showPrice = true,
  qtyInput,
  onQtyChange,
  bulkTiers,
  pricing,
}: BulkCalculatorProps) {
  return (
    <div className="py-5 border-b border-[#E2E4E7] space-y-4">
      <div className="flex items-center justify-between gap-2">
        <h2 className="font-heading font-bold text-sm text-[#181A1C]">
          {showPrice ? 'Bulk Volume Pricing (Excl. GST)' : 'Select Bulk Quantity'}
        </h2>
        {showPrice && pricing.perUnitSavings > 0 && (
          <span className="px-2.5 py-1 rounded-[10px] bg-[#E8F7EE] border border-[#159A49]/30 text-[#0D632E] text-xs font-semibold tabular-nums">
            Save ₹{pricing.perUnitSavings}/{uom}
          </span>
        )}
      </div>

      {showPrice && bulkTiers.length > 0 && (
        <div className="grid grid-cols-2 sm:grid-cols-3 gap-2">
          {bulkTiers.map((tier) => {
            const active = pricing.matchedTier?.id === tier.id;
            const label = tier.max_qty ? `${tier.min_qty}–${tier.max_qty}` : `${tier.min_qty}+`;
            const discountText =
              tier.discount_type === 'percentage'
                ? `${tier.discount_value}% OFF`
                : `₹${tier.discount_value} / ${uom}`;

            return (
              <button
                key={tier.id}
                type="button"
                onClick={() => onQtyChange(tier.min_qty)}
                className={`p-2.5 rounded-[10px] border text-left transition-colors ${
                  active
                    ? 'bg-[#E6F4FA] border-[#0077B6] text-[#004E78]'
                    : 'bg-[#F3F5F7] border-[#E2E4E7] text-[#181A1C] hover:border-[#AAABAE]'
                }`}
              >
                <p className="font-heading text-xs font-bold tabular-nums">{label} {uom}</p>
                <p className="text-xs font-semibold text-[#159A49] mt-0.5">{discountText}</p>
              </button>
            );
          })}
        </div>
      )}

      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2 border-t border-[#E2E4E7]">
        <div className="space-y-1">
          <label htmlFor="bulk-qty-input" className="block text-xs font-heading font-semibold text-[#5D5E61]">
            Order Quantity (Min {moq} {uom})
          </label>
          <div className="inline-flex items-center border border-[#E2E4E7] rounded-[10px] bg-[#F3F5F7] overflow-hidden">
            <button
              type="button"
              onClick={() => onQtyChange(Math.max(moq, qtyInput - 10))}
              aria-label="Decrease quantity"
              className="w-10 h-10 flex items-center justify-center text-[#181A1C] hover:bg-[#E2E4E7]"
            >
              <Minus className="w-4 h-4" />
            </button>
            <input
              id="bulk-qty-input"
              type="number"
              min={1}
              value={qtyInput}
              onChange={(e) => onQtyChange(Number(e.target.value) || 0)}
              className="w-20 h-10 text-center text-sm font-heading font-bold tabular-nums text-[#181A1C] bg-white border-x border-[#E2E4E7] focus:outline-none"
            />
            <button
              type="button"
              onClick={() => onQtyChange(Math.max(moq, qtyInput + 10))}
              aria-label="Increase quantity"
              className="w-10 h-10 flex items-center justify-center text-slate-700 hover:bg-slate-200/70"
            >
              <Plus className="w-4 h-4" />
            </button>
          </div>
        </div>

        {showPrice ? (
          <div className="text-left sm:text-right">
            <p className="text-xs font-medium text-slate-500">Estimated Total (Excl. GST)</p>
            <p className="font-heading text-2xl font-extrabold text-[#0F172A] tabular-nums mt-0.5">
              ₹{pricing.subtotal.toLocaleString('en-IN')}
            </p>
            <p className="text-xs text-slate-500 tabular-nums mt-0.5">
              ₹{pricing.effectiveUnitPrice.toLocaleString('en-IN')} / {uom}
              {pricing.brandingSetupFee > 0 ? ` + ₹${pricing.brandingSetupFee} setup` : ''}
            </p>
          </div>
        ) : (
          <div className="text-left sm:text-right">
            <p className="text-xs font-medium text-slate-500">Bulk Quotation</p>
            <p className="font-heading text-base font-bold text-[#0284C7] mt-0.5">
              Custom Rate on Request
            </p>
            <p className="text-xs text-slate-500 mt-0.5">Submit quantity for tiered B2B pricing</p>
          </div>
        )}
      </div>

      {!pricing.isValidQty && (
        <Alert variant="error">
          Minimum order quantity for this product is <strong>{moq} {uom}</strong>. Please enter {moq} or more.
        </Alert>
      )}
    </div>
  );
}
