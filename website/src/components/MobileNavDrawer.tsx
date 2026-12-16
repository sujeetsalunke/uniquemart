'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { ChevronDown, X } from 'lucide-react';
import type { BudgetBandItem, ProductCategoryItem } from '@/types/crm';

interface MobileNavDrawerProps {
  isOpen: boolean;
  onClose: () => void;
  categories: ProductCategoryItem[];
  budgetBands?: BudgetBandItem[];
}

export function MobileNavDrawer({ isOpen, onClose, categories, budgetBands = [] }: MobileNavDrawerProps) {
  const [expandedId, setExpandedId] = useState<number | null>(null);

  useEffect(() => {
    if (!isOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [isOpen, onClose]);

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 lg:hidden flex">
      <div className="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" onClick={onClose} />
      <nav
        aria-label="Mobile Navigation"
        className="relative w-80 max-w-[85vw] bg-white h-full shadow-2xl flex flex-col overflow-y-auto"
      >
        <div className="flex items-center justify-between px-4 py-3.5 border-b border-slate-100">
          <span className="font-heading font-bold text-slate-900 text-base">Menu</span>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close navigation menu"
            className="w-11 h-11 flex items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="p-4 space-y-1 flex-1">
          <Link href="/" onClick={onClose} className="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-slate-800 hover:bg-slate-50">
            Home
          </Link>
          <Link href="/products" onClick={onClose} className="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-slate-800 hover:bg-slate-50">
            All Products
          </Link>
          <Link href="/track-order" onClick={onClose} className="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-slate-800 hover:bg-slate-50">
            Track Order
          </Link>
          <Link href="/catalogs" onClick={onClose} className="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-slate-800 hover:bg-slate-50">
            Download Catalogs
          </Link>
          <Link href="/quote" onClick={onClose} className="flex items-center min-h-[44px] px-3 rounded-xl text-sm font-semibold text-[#0284C7] bg-sky-50">
            Request Bulk Quote
          </Link>

          {budgetBands.length > 0 && (
            <div className="pt-4 mt-4 border-t border-slate-100">
              <p className="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Shop by Budget</p>
              <div className="grid grid-cols-2 gap-1.5 px-2">
                {budgetBands.map((b) => (
                  <Link
                    key={b.slug}
                    href={`/budget/${b.slug}`}
                    onClick={onClose}
                    className="flex items-center justify-center min-h-[40px] px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 hover:border-[#DC2626] hover:text-[#DC2626]"
                  >
                    {b.label}
                  </Link>
                ))}
              </div>
            </div>
          )}

          {categories.length > 0 && (
            <div className="pt-4 mt-4 border-t border-slate-100">
              <p className="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Categories</p>
              <div className="space-y-1">
                {categories.map((cat) => {
                  const hasChildren = Boolean(cat.children && cat.children.length > 0);
                  const isExpanded = expandedId === cat.id;
                  return (
                    <div key={cat.id} className="rounded-xl overflow-hidden">
                      <div className="flex items-center">
                        <Link
                          href={`/categories/${cat.slug}`}
                          onClick={onClose}
                          className="flex-1 flex items-center min-h-[44px] px-3 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                          {cat.name}
                        </Link>
                        {hasChildren && (
                          <button
                            type="button"
                            onClick={() => setExpandedId(isExpanded ? null : cat.id)}
                            aria-label={`Toggle ${cat.name} subcategories`}
                            className="w-11 h-11 flex items-center justify-center text-slate-500 hover:bg-slate-100"
                          >
                            <ChevronDown className={`w-4 h-4 transition-transform ${isExpanded ? 'rotate-180' : ''}`} />
                          </button>
                        )}
                      </div>
                      {hasChildren && isExpanded && (
                        <div className="pl-6 pr-3 pb-2 space-y-1 bg-slate-50/70">
                          {cat.children!.map((child) => (
                            <Link
                              key={child.id}
                              href={`/categories/${child.slug}`}
                              onClick={onClose}
                              className="flex items-center min-h-[40px] px-2 text-xs text-slate-600 hover:text-[#0284C7]"
                            >
                              {child.name}
                            </Link>
                          ))}
                        </div>
                      )}
                    </div>
                  );
                })}
              </div>
            </div>
          )}

          <div className="pt-4 mt-4 border-t border-slate-100 space-y-1">
            <Link href="/about" onClick={onClose} className="flex items-center min-h-[44px] px-3 rounded-xl text-sm text-slate-600 hover:bg-slate-50">About Us</Link>
            <Link href="/faq" onClick={onClose} className="flex items-center min-h-[44px] px-3 rounded-xl text-sm text-slate-600 hover:bg-slate-50">FAQs</Link>
            <Link href="/contact" onClick={onClose} className="flex items-center min-h-[44px] px-3 rounded-xl text-sm text-slate-600 hover:bg-slate-50">Contact Us</Link>
          </div>
        </div>
      </nav>
    </div>
  );
}
