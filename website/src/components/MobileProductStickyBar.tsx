'use client';

import { buttonClasses } from './ui/Button';

interface MobileProductStickyBarProps {
  unitPrice: number;
  uom: string;
  showPrice?: boolean;
  onAddToQuote: () => void;
  disabled?: boolean;
}

export function MobileProductStickyBar({
  unitPrice,
  uom,
  showPrice = true,
  onAddToQuote,
  disabled = false,
}: MobileProductStickyBarProps) {
  return (
    <div className="fixed bottom-0 left-0 right-0 z-30 lg:hidden bg-white/95 backdrop-blur-md border-t border-slate-200 px-4 py-3 flex items-center justify-between gap-4 shadow-[0_-8px_24px_rgba(15,23,42,0.08)]">
      <div className="tabular-nums">
        <p className="text-[10px] font-heading font-semibold uppercase tracking-wider text-slate-500">
          {showPrice ? 'Unit Price' : 'Bulk Quote'}
        </p>
        {showPrice ? (
          <p className="font-heading text-base font-extrabold text-[#0F172A]">
            ₹{unitPrice.toLocaleString('en-IN')} <span className="text-xs font-normal text-slate-500">/{uom}</span>
          </p>
        ) : (
          <p className="font-heading text-sm font-bold text-[#0284C7]">Price on Request</p>
        )}
      </div>
      <button
        type="button"
        disabled={disabled}
        onClick={onAddToQuote}
        className={buttonClasses('primary', 'md', 'flex-1 max-w-[210px]')}
      >
        Add to Quote
      </button>
    </div>
  );
}
