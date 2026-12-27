'use client';

import { useEffect, useRef, useState } from 'react';
import Link from 'next/link';
import Image from 'next/image';
import { ChevronDown, Mail, Menu, Phone, Search, ShoppingCart, User, X } from 'lucide-react';
import type { BudgetBandItem, CompanyProfile, ProductCategoryItem } from '@/types/crm';
import { useQuoteBasket } from '@/context/QuoteBasketContext';
import { SearchBar } from './SearchBar';
import { MegaMenu } from './MegaMenu';
import { MobileNavDrawer } from './MobileNavDrawer';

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
  const [searchOpen, setSearchOpen] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const [industriesOpen, setIndustriesOpen] = useState(false);
  const industriesRef = useRef<HTMLDivElement>(null);

  const budgets = budgetBands && budgetBands.length > 0 ? budgetBands : FALLBACK_BUDGETS;

  useEffect(() => {
    if (!industriesOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setIndustriesOpen(false);
    };
    const onClickOutside = (e: MouseEvent) => {
      if (industriesRef.current && !industriesRef.current.contains(e.target as Node)) {
        setIndustriesOpen(false);
      }
    };
    window.addEventListener('keydown', onKey);
    document.addEventListener('mousedown', onClickOutside);
    return () => {
      window.removeEventListener('keydown', onKey);
      document.removeEventListener('mousedown', onClickOutside);
    };
  }, [industriesOpen]);

  const phone = company?.phone || '+91 98765 43210';
  const email = company?.email || 'sales@uniqueworld.in';

  return (
    <>
      <header className="sticky top-0 z-40 bg-[#0B192C] text-white border-b border-white/10 shadow-md">
        {/* Top Utility Bar */}
        <div className="bg-[#081322] border-b border-white/10 text-xs py-2">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            <p className="hidden md:block text-slate-300 truncate">
              Corporate Gifting &nbsp;|&nbsp; Branded Merchandise &nbsp;|&nbsp; Apparel &amp; Uniforms &nbsp;|&nbsp; Bulk Orders
            </p>
            <p className="md:hidden text-slate-300 truncate">
              B2B Corporate Gifting • 100% GST
            </p>

            <div className="flex items-center gap-4 shrink-0">
              <a
                href={`tel:${phone.replace(/\s+/g, '')}`}
                className="inline-flex items-center gap-1.5 text-slate-200 hover:text-[#F5B800] transition-colors font-medium"
              >
                <Phone className="w-3.5 h-3.5 text-[#F5B800]" />
                <span>{phone}</span>
              </a>
              <a
                href={`mailto:${email}`}
                className="hidden sm:inline-flex items-center gap-1.5 text-slate-200 hover:text-[#F5B800] transition-colors"
              >
                <Mail className="w-3.5 h-3.5 text-[#F5B800]" />
                <span>{email}</span>
              </a>
              <Link
                href="/quote-basket"
                className="px-3.5 py-1 rounded-full bg-[#F5B800] hover:bg-[#E0A800] text-[#0B192C] font-heading font-bold text-xs transition-colors"
              >
                Request a Quote
              </Link>
            </div>
          </div>
        </div>

        {/* Main Navigation Row */}
        <div className="relative">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-[72px] flex items-center justify-between gap-4">
            {/* Mobile Trigger + Brand Logo */}
            <div className="flex items-center gap-2.5 shrink-0">
              <button
                type="button"
                onClick={() => setMobileOpen(true)}
                aria-label="Open menu"
                className="lg:hidden w-10 h-10 flex items-center justify-center rounded-xl text-slate-200 hover:bg-white/10"
              >
                <Menu className="w-5 h-5" />
              </button>

              <Link href="/" className="flex items-center gap-2.5">
                <Image
                  src="/images/unique-world-logo.jpg"
                  alt={company?.name || 'Unique World'}
                  width={150}
                  height={44}
                  className="h-10 sm:h-11 w-auto object-contain rounded-lg bg-white p-0.5"
                  priority
                />
              </Link>
            </div>

            {/* Desktop Navigation */}
            <nav className="hidden lg:flex items-center gap-6 text-sm font-heading font-semibold text-slate-100" aria-label="Main Navigation">
              <Link
                href="/"
                className="py-2 text-[#F5B800] border-b-2 border-[#F5B800]"
              >
                Home
              </Link>

              <button
                type="button"
                onClick={() => {
                  setIndustriesOpen(false);
                  setMegaOpen((v) => !v);
                }}
                aria-expanded={megaOpen}
                className="inline-flex items-center gap-1 py-2 hover:text-[#F5B800] transition-colors cursor-pointer"
              >
                <span>Products</span>
                <ChevronDown className={`w-4 h-4 transition-transform ${megaOpen ? 'rotate-180' : ''}`} />
              </button>

              <div ref={industriesRef} className="relative">
                <button
                  type="button"
                  onClick={() => {
                    setMegaOpen(false);
                    setIndustriesOpen((v) => !v);
                  }}
                  aria-expanded={industriesOpen}
                  className="inline-flex items-center gap-1 py-2 hover:text-[#F5B800] transition-colors cursor-pointer"
                >
                  <span>Industries</span>
                  <ChevronDown className={`w-4 h-4 transition-transform ${industriesOpen ? 'rotate-180' : ''}`} />
                </button>

                {industriesOpen && (
                  <div className="absolute left-0 top-full mt-2 w-56 bg-white text-[#181A1C] border border-[#E2E4E7] rounded-xl shadow-xl py-2 z-50">
                    {[
                      { name: 'IT & Tech', slug: 'it-tech' },
                      { name: 'Manufacturing & Auto', slug: 'manufacturing-auto' },
                      { name: 'BFSI & FinTech', slug: 'bfsi-fintech' },
                      { name: 'Pharma & Healthcare', slug: 'pharma-healthcare' },
                      { name: 'Education & EdTech', slug: 'education-edtech' },
                    ].map((ind) => (
                      <Link
                        key={ind.slug}
                        href={`/industries/${ind.slug}`}
                        onClick={() => setIndustriesOpen(false)}
                        className="block px-4 py-2 text-[13px] font-heading font-semibold hover:bg-[#F3F5F7] hover:text-[#D32027]"
                      >
                        {ind.name}
                      </Link>
                    ))}
                  </div>
                )}
              </div>

              <Link href="/bulk-branding" className="hover:text-[#F5B800] transition-colors">
                Custom Branding
              </Link>
              <Link href="/quote-basket" className="hover:text-[#F5B800] transition-colors">
                Bulk Orders
              </Link>
              <Link href="/about" className="hover:text-[#F5B800] transition-colors">
                About Us
              </Link>
              <Link href="/contact" className="hover:text-[#F5B800] transition-colors">
                Contact Us
              </Link>
            </nav>

            {/* Right Utility Icons (Search, Track Order, Quote Basket) */}
            <div className="flex items-center gap-2 sm:gap-3 shrink-0">
              <button
                type="button"
                onClick={() => setSearchOpen((v) => !v)}
                aria-label="Toggle product search"
                className="w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors cursor-pointer"
              >
                {searchOpen ? <X className="w-4 h-4" /> : <Search className="w-4 h-4" />}
              </button>

              <Link
                href="/track-order"
                aria-label="Track order or quotation"
                className="hidden sm:flex w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 items-center justify-center text-white transition-colors"
              >
                <User className="w-4 h-4" />
              </Link>

              <button
                type="button"
                onClick={openDrawer}
                aria-label="Open quote basket"
                className="relative w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors cursor-pointer"
              >
                <ShoppingCart className="w-4 h-4" />
                <span className="absolute -top-1 -right-1 min-w-[20px] h-5 px-1 rounded-full bg-[#F5B800] text-[#0B192C] text-[11px] font-heading font-bold flex items-center justify-center tabular-nums">
                  {totalItems}
                </span>
              </button>
            </div>
          </div>

          {/* Expandable Search Bar Row */}
          {searchOpen && (
            <div className="border-t border-white/10 bg-[#081322] py-3">
              <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-[#181A1C]">
                <SearchBar />
              </div>
            </div>
          )}

          <MegaMenu categories={categories} isOpen={megaOpen} onClose={() => setMegaOpen(false)} />
        </div>
      </header>

      <MobileNavDrawer isOpen={mobileOpen} onClose={() => setMobileOpen(false)} categories={categories} budgetBands={budgets} />
    </>
  );
}
