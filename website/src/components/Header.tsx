'use client';

import { useEffect, useRef, useState } from 'react';
import Link from 'next/link';
import Image from 'next/image';
import { ChevronDown, Menu, Phone, ShoppingBag } from 'lucide-react';
import type { BudgetBandItem, CompanyProfile, ProductCategoryItem } from '@/types/crm';
import { useQuoteBasket } from '@/context/QuoteBasketContext';
import { UniqueStripe } from './UniqueStripe';
import { SearchBar } from './SearchBar';
import { MegaMenu } from './MegaMenu';
import { MobileNavDrawer } from './MobileNavDrawer';
import { buttonClasses } from './ui/Button';

interface HeaderProps {
  company: CompanyProfile | null;
  categories: ProductCategoryItem[];
  budgetBands?: BudgetBandItem[];
}

const FALLBACK_BUDGETS: BudgetBandItem[] = [
  { slug: 'under-50', label: 'Under ₹50', min: 0, max: 50 },
  { slug: '51-100', label: '₹51 – ₹100', min: 51, max: 100 },
  { slug: '101-200', label: '₹101 – ₹200', min: 101, max: 200 },
  { slug: '201-300', label: '₹201 – ₹300', min: 201, max: 300 },
  { slug: '301-400', label: '₹301 – ₹400', min: 301, max: 400 },
  { slug: '401-500', label: '₹401 – ₹500', min: 401, max: 500 },
  { slug: '501-1000', label: '₹501 – ₹1,000', min: 501, max: 1000 },
  { slug: 'above-1000', label: 'Above ₹1,000', min: 1001, max: null },
];

export function Header({ company, categories, budgetBands }: HeaderProps) {
  const { totalItems, openDrawer } = useQuoteBasket();
  const [megaOpen, setMegaOpen] = useState(false);
  const [budgetOpen, setBudgetOpen] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const budgetRef = useRef<HTMLDivElement>(null);

  const budgets = budgetBands && budgetBands.length > 0 ? budgetBands : FALLBACK_BUDGETS;

  useEffect(() => {
    if (!budgetOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setBudgetOpen(false);
    };
    const onClickOutside = (e: MouseEvent) => {
      if (budgetRef.current && !budgetRef.current.contains(e.target as Node)) {
        setBudgetOpen(false);
      }
    };
    window.addEventListener('keydown', onKey);
    document.addEventListener('mousedown', onClickOutside);
    return () => {
      window.removeEventListener('keydown', onKey);
      document.removeEventListener('mousedown', onClickOutside);
    };
  }, [budgetOpen]);

  const phone = company?.phone || '+91 98765 43210';

  return (
    <>
    <header className="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200">
      <UniqueStripe />

      {/* Top B2B Utility Bar */}
      <div className="bg-[#1C1E20] text-[#E2E4E7] text-xs sm:text-[13px] py-1.5">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
          <p className="truncate">
            Pan-India B2B Corporate Gifting &amp; Custom Apparel • 100% GST Invoicing
          </p>
          <div className="hidden sm:flex items-center gap-4 shrink-0">
            <Link href="/track-order" className="hover:text-white transition-colors">Track Order</Link>
            <Link href="/catalogs" className="hover:text-white transition-colors">Catalogs</Link>
            <a href={`tel:${phone.replace(/\s+/g, '')}`} className="inline-flex items-center gap-1 font-semibold text-sky-300 hover:text-white">
              <Phone className="w-3 h-3" />
              <span>{phone}</span>
            </a>
          </div>
        </div>
      </div>

      {/* Main Header Row */}
      <div className="relative">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-3 sm:gap-6">
          {/* Mobile Menu Trigger + Brand */}
          <div className="flex items-center gap-2 sm:gap-3 shrink-0">
            <button
              type="button"
              onClick={() => setMobileOpen(true)}
              aria-label="Open menu"
              className="lg:hidden w-11 h-11 flex items-center justify-center rounded-xl text-slate-700 hover:bg-slate-100"
            >
              <Menu className="w-5 h-5" />
            </button>

            <Link href="/" className="flex items-center gap-2.5">
              <Image
                src="/images/unique-world-logo.jpg"
                alt={company?.name || 'Unique World'}
                width={150}
                height={44}
                className="h-9 sm:h-11 w-auto object-contain rounded-lg"
                priority
              />
            </Link>
          </div>

          {/* Desktop Navigation */}
          <nav className="hidden lg:flex items-center gap-5 text-sm font-semibold text-[#181A1C]" aria-label="Main Navigation">
            <button
              type="button"
              onClick={() => {
                setBudgetOpen(false);
                setMegaOpen((v) => !v);
              }}
              aria-expanded={megaOpen}
              className="inline-flex items-center gap-1 py-2 hover:text-[#D32027] transition-colors cursor-pointer"
            >
              <span>Categories</span>
              <ChevronDown className={`w-4 h-4 transition-transform ${megaOpen ? 'rotate-180' : ''}`} />
            </button>

            <div ref={budgetRef} className="relative">
              <button
                type="button"
                onClick={() => {
                  setMegaOpen(false);
                  setBudgetOpen((v) => !v);
                }}
                aria-expanded={budgetOpen}
                className="inline-flex items-center gap-1 py-2 hover:text-[#159A49] transition-colors cursor-pointer"
              >
                <span>By Budget</span>
                <ChevronDown className={`w-4 h-4 transition-transform ${budgetOpen ? 'rotate-180' : ''}`} />
              </button>

              {budgetOpen && (
                <div className="absolute left-0 top-full mt-2 w-56 bg-white border border-[#E2E4E7] rounded-xl shadow-xl py-2 z-50">
                  <p className="px-3.5 py-1 text-xs font-heading font-semibold text-[#66686D]">
                    Per-Unit Budget
                  </p>
                  {budgets.map((b) => (
                    <Link
                      key={b.slug}
                      href={`/budget/${b.slug}`}
                      onClick={() => setBudgetOpen(false)}
                      className="block px-3.5 py-2 text-[13px] font-heading font-semibold text-[#181A1C] hover:bg-[#F3F5F7] hover:text-[#D32027] transition-colors"
                    >
                      {b.label}
                    </Link>
                  ))}
                </div>
              )}
            </div>

            <Link href="/products" className="hover:text-[#0077B6] transition-colors">All Products</Link>
            <Link href="/catalogs" className="hover:text-[#0077B6] transition-colors">Catalogs</Link>
            <Link href="/bulk-branding" className="hover:text-[#0077B6] transition-colors">Bulk Branding</Link>
            <Link href="/about" className="hover:text-[#0077B6] transition-colors">About</Link>
            <Link href="/contact" className="hover:text-[#0077B6] transition-colors">Contact</Link>
          </nav>

          {/* Desktop Search */}
          <div className="hidden md:block flex-1 max-w-md">
            <SearchBar />
          </div>

          {/* Quote Basket CTA */}
          <button
            type="button"
            onClick={openDrawer}
            className={buttonClasses('primary', 'md', 'shrink-0 px-4 sm:px-5')}
          >
            <ShoppingBag className="w-4 h-4 text-white" />
            <span>Get Quote</span>
            <span className="px-2 py-0.5 rounded-full bg-white/20 text-white text-xs font-heading font-semibold tabular-nums">
              {totalItems}
            </span>
          </button>
        </div>

        {/* Mobile Search Row */}
        <div className="md:hidden px-4 pb-3">
          <SearchBar />
        </div>

        <MegaMenu categories={categories} isOpen={megaOpen} onClose={() => setMegaOpen(false)} />
      </div>
    </header>

    <MobileNavDrawer isOpen={mobileOpen} onClose={() => setMobileOpen(false)} categories={categories} budgetBands={budgets} />
    </>
  );
}
