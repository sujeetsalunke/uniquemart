'use client';

import type { ProductVariantItem } from '@/types/crm';

interface VariantSelectorProps {
  variants: ProductVariantItem[];
  dimensionLabel?: string | null;
  selectedColor: string | null;
  selectedSize: string | null;
  onSelectColor: (color: string | null) => void;
  onSelectSize: (size: string | null) => void;
}

export function VariantSelector({
  variants,
  dimensionLabel,
  selectedColor,
  selectedSize,
  onSelectColor,
  onSelectSize,
}: VariantSelectorProps) {
  if (!variants || variants.length === 0) return null;

  const colors = Array.from(new Set(variants.map((v) => v.color).filter((c): c is string => Boolean(c))));
  const sizes = Array.from(new Set(variants.map((v) => v.size).filter((s): s is string => Boolean(s))));

  if (colors.length === 0 && sizes.length === 0) return null;

  return (
    <div className="py-5 border-b border-slate-200 space-y-4">
      {colors.length > 0 && (
        <div className="space-y-2">
          <p className="text-xs font-heading font-bold text-[#0F172A]">
            Color Option {selectedColor ? <span className="font-normal text-slate-500">({selectedColor})</span> : null}
          </p>
          <div className="flex flex-wrap gap-2">
            {colors.map((color) => (
              <button
                key={color}
                type="button"
                onClick={() => onSelectColor(selectedColor === color ? null : color)}
                className={`px-3.5 h-9 rounded-lg border text-xs font-heading font-semibold transition-colors ${
                  selectedColor === color
                    ? 'bg-[#0F172A] border-[#0F172A] text-white'
                    : 'bg-[#F8FAFC] border-slate-200 text-slate-700 hover:border-slate-400'
                }`}
              >
                {color}
              </button>
            ))}
          </div>
        </div>
      )}

      {sizes.length > 0 && (
        <div className="space-y-2">
          <p className="text-xs font-heading font-bold text-[#0F172A]">
            {dimensionLabel || 'Size / Spec'}
            {selectedSize ? <span className="font-normal text-slate-500"> ({selectedSize})</span> : null}
          </p>
          <div className="flex flex-wrap gap-2">
            {sizes.map((size) => (
              <button
                key={size}
                type="button"
                onClick={() => onSelectSize(selectedSize === size ? null : size)}
                className={`px-3.5 h-9 rounded-lg border text-xs font-heading font-semibold transition-colors ${
                  selectedSize === size
                    ? 'bg-[#0284C7] border-[#0284C7] text-white'
                    : 'bg-[#F8FAFC] border-slate-200 text-slate-700 hover:border-slate-400'
                }`}
              >
                {size}
              </button>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
