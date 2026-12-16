'use client';

import { useEffect } from 'react';
import Link from 'next/link';
import { ChevronRight } from 'lucide-react';
import type { ProductCategoryItem } from '@/types/crm';

interface MegaMenuProps {
  categories: ProductCategoryItem[];
  isOpen: boolean;
  onClose: () => void;
}

export function MegaMenu({ categories, isOpen, onClose }: MegaMenuProps) {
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
    <div
      className="absolute left-0 right-0 top-full bg-white border-t border-b border-slate-200 shadow-2xl z-40"
      onMouseLeave={onClose}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        {categories.length === 0 ? (
          <p className="text-xs text-slate-500">Explore our full corporate gifting catalog.</p>
        ) : (
          <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            {categories.map((parent) => (
              <div key={parent.id} className="space-y-2">
                <Link
                  href={`/categories/${parent.slug}`}
                  onClick={onClose}
                  className="flex items-center justify-between text-sm font-bold text-slate-900 hover:text-[#0284C7] transition-colors"
                >
                  <span>{parent.name}</span>
                  <ChevronRight className="w-3.5 h-3.5 text-slate-400" />
                </Link>
                {parent.children && parent.children.length > 0 && (
                  <ul className="space-y-1 border-l border-slate-200 pl-3">
                    {parent.children.slice(0, 6).map((child) => (
                      <li key={child.id}>
                        <Link
                          href={`/categories/${child.slug}`}
                          onClick={onClose}
                          className="block text-xs text-slate-600 hover:text-[#0284C7] py-0.5"
                        >
                          {child.name}
                        </Link>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
            ))}
          </div>
        )}
        <div className="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
          <span className="text-slate-500">Custom branding &amp; bulk GST billing available on all categories.</span>
          <Link href="/products" onClick={onClose} className="font-bold text-[#0284C7] hover:underline">
            Browse All Products →
          </Link>
        </div>
      </div>
    </div>
  );
}
