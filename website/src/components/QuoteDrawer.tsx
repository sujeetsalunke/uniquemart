'use client';

import { useEffect } from 'react';
import Link from 'next/link';
import { Minus, Plus, ShoppingBag, Trash2, X } from 'lucide-react';
import { useQuoteBasket } from '@/context/QuoteBasketContext';
import { buttonClasses } from './ui/Button';

export function QuoteDrawer() {
  const { items, estimatedSubtotal, isDrawerOpen, closeDrawer, updateQty, removeItem } = useQuoteBasket();

  useEffect(() => {
    if (!isDrawerOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') closeDrawer();
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [isDrawerOpen, closeDrawer]);

  if (!isDrawerOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex justify-end" role="dialog" aria-modal="true" aria-label="Quote Basket">
      <div className="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" onClick={closeDrawer} />

      <div className="relative w-full max-w-md bg-white h-full shadow-2xl flex flex-col">
        <div className="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
          <div className="flex items-center gap-2">
            <ShoppingBag className="w-5 h-5 text-[#0284C7]" />
            <h2 className="font-heading font-bold text-slate-900 text-base">
              Quote Basket ({items.length})
            </h2>
          </div>
          <button
            type="button"
            onClick={closeDrawer}
            aria-label="Close quote basket"
            className="w-10 h-10 flex items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="flex-1 overflow-y-auto p-5 space-y-4">
          {items.length === 0 ? (
            <div className="text-center py-16 space-y-3">
              <p className="text-sm font-semibold text-slate-700">Your Quote Basket is empty.</p>
              <p className="text-xs text-slate-500">Add corporate gifts or custom apparel to request a bulk quotation.</p>
              <Link
                href="/products"
                onClick={closeDrawer}
                className={buttonClasses('primary', 'md')}
              >
                Explore Products
              </Link>
            </div>
          ) : (
            items.map((item, idx) => (
              <div key={`${item.product_id}-${idx}`} className="border border-slate-200 rounded-2xl p-3.5 space-y-2.5 bg-slate-50/50">
                <div className="flex items-start justify-between gap-2">
                  <div className="min-w-0">
                    <Link href={`/products/${item.slug}`} onClick={closeDrawer} className="font-bold text-slate-900 text-xs hover:text-[#0284C7] line-clamp-2">
                      {item.name}
                    </Link>
                    <p className="text-[11px] font-mono text-slate-400 mt-0.5">{item.sku} • MOQ {item.moq}</p>
                  </div>
                  <button
                    type="button"
                    onClick={() => removeItem(idx)}
                    aria-label={`Remove ${item.name}`}
                    className="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg"
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                </div>

                {(item.selected_color || item.selected_size || item.branding_type) && (
                  <div className="flex flex-wrap gap-1.5 text-[10px] font-semibold text-slate-600">
                    {item.selected_color && <span className="px-2 py-0.5 bg-white border border-slate-200 rounded-md">Color: {item.selected_color}</span>}
                    {item.selected_size && <span className="px-2 py-0.5 bg-white border border-slate-200 rounded-md">Size: {item.selected_size}</span>}
                    {item.branding_type && <span className="px-2 py-0.5 bg-sky-50 text-[#0284C7] border border-sky-200 rounded-md">{item.branding_type}</span>}
                  </div>
                )}

                <div className="flex items-center justify-between pt-1">
                  <div className="flex items-center border border-slate-200 rounded-xl bg-white overflow-hidden">
                    <button
                      type="button"
                      onClick={() => updateQty(idx, item.qty - 5)}
                      disabled={item.qty <= item.moq}
                      aria-label="Decrease quantity"
                      className="w-8 h-8 flex items-center justify-center text-slate-600 hover:bg-slate-100 disabled:opacity-40"
                    >
                      <Minus className="w-3.5 h-3.5" />
                    </button>
                    <input
                      type="number"
                      min={item.moq}
                      value={item.qty}
                      onChange={(e) => updateQty(idx, Number(e.target.value) || item.moq)}
                      aria-label="Quantity"
                      className="w-14 text-center text-xs font-bold text-slate-900 focus:outline-none"
                    />
                    <button
                      type="button"
                      onClick={() => updateQty(idx, item.qty + 5)}
                      aria-label="Increase quantity"
                      className="w-8 h-8 flex items-center justify-center text-slate-600 hover:bg-slate-100"
                    >
                      <Plus className="w-3.5 h-3.5" />
                    </button>
                  </div>
                  <div className="text-right">
                    {item.unit_price > 0 ? (
                      <>
                        <p className="text-xs font-bold text-slate-900 tabular-nums">₹{item.estimated_total.toLocaleString('en-IN')}</p>
                        <p className="text-[10px] text-slate-400 tabular-nums">₹{item.unit_price}/{item.uom}</p>
                      </>
                    ) : (
                      <p className="text-xs font-semibold text-[#0284C7]">Rate on Request</p>
                    )}
                  </div>
                </div>
              </div>
            ))
          )}
        </div>

        {items.length > 0 && (
          <div className="p-5 border-t border-slate-200 bg-slate-50 space-y-3">
            <div className="flex items-center justify-between text-sm">
              <span className="font-semibold text-slate-600">Estimated Subtotal (Excl. GST)</span>
              <span className="font-heading font-bold text-slate-900">₹{estimatedSubtotal.toLocaleString('en-IN')}</span>
            </div>
            <Link
              href="/quote"
              onClick={closeDrawer}
              className={buttonClasses('primary', 'lg', 'w-full')}
            >
              Proceed to Request Quote →
            </Link>
          </div>
        )}
      </div>
    </div>
  );
}
