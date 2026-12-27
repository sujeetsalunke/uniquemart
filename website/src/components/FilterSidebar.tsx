'use client';

import { useState } from 'react';
import { useRouter } from 'next/navigation';
import { SlidersHorizontal, X } from 'lucide-react';
import type { BrandItem, ColorItem, FabricItem, OccasionItem, ProductCategoryItem } from '@/types/crm';
import { buttonClasses } from './ui/Button';

interface FilterSidebarProps {
  basePath: string;
  categories: ProductCategoryItem[];
  occasions: OccasionItem[];
  brands?: BrandItem[];
  colors?: ColorItem[];
  fabrics?: FabricItem[];
  currentFilters: {
    category?: string;
    occasion?: string;
    brand?: string;
    color?: string;
    fabric?: string;
    min_price?: string;
    max_price?: string;
    moq_max?: string;
    customizable?: string;
    sort?: string;
    q?: string;
  };
}

export function FilterSidebar({
  basePath,
  categories,
  occasions,
  brands = [],
  colors = [],
  fabrics = [],
  currentFilters,
}: FilterSidebarProps) {
  const router = useRouter();
  const [mobileOpen, setMobileOpen] = useState(false);

  const [category, setCategory] = useState(currentFilters.category || '');
  const [occasion, setOccasion] = useState(currentFilters.occasion || '');
  const [brand, setBrand] = useState(currentFilters.brand || '');
  const [color, setColor] = useState(currentFilters.color || '');
  const [fabric, setFabric] = useState(currentFilters.fabric || '');
  const [minPrice, setMinPrice] = useState(currentFilters.min_price || '');
  const [maxPrice, setMaxPrice] = useState(currentFilters.max_price || '');
  const [moqMax, setMoqMax] = useState(currentFilters.moq_max || '');
  const [customizable, setCustomizable] = useState(currentFilters.customizable === '1');
  const [sort, setSort] = useState(currentFilters.sort || 'popular');

  const applyFilters = () => {
    const qs = new URLSearchParams();
    if (currentFilters.q) qs.set('q', currentFilters.q);
    if (category) qs.set('category', category);
    if (occasion) qs.set('occasion', occasion);
    if (brand) qs.set('brand', brand);
    if (color) qs.set('color', color);
    if (fabric) qs.set('fabric', fabric);
    if (minPrice) qs.set('min_price', minPrice);
    if (maxPrice) qs.set('max_price', maxPrice);
    if (moqMax) qs.set('moq_max', moqMax);
    if (customizable) qs.set('customizable', '1');
    if (sort && sort !== 'popular') qs.set('sort', sort);

    const query = qs.toString();
    setMobileOpen(false);
    router.push(query ? `${basePath}?${query}` : basePath);
  };

  const resetFilters = () => {
    setCategory('');
    setOccasion('');
    setBrand('');
    setColor('');
    setFabric('');
    setMinPrice('');
    setMaxPrice('');
    setMoqMax('');
    setCustomizable(false);
    setSort('popular');
    setMobileOpen(false);
    router.push(currentFilters.q ? `${basePath}?q=${encodeURIComponent(currentFilters.q)}` : basePath);
  };

  const renderFormBody = () => (
    <div className="space-y-5 text-[13px]">
      <div>
        <label className="block font-heading font-bold text-[#181A1C] mb-1.5">Sort By</label>
        <select
          value={sort}
          onChange={(e) => setSort(e.target.value)}
          className="w-full h-10 px-3 rounded-[10px] border border-[#E2E4E7] bg-[#F3F5F7] text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
        >
          <option value="popular">Most Popular</option>
          <option value="price_asc">Price: Low to High</option>
          <option value="price_desc">Price: High to Low</option>
          <option value="moq_asc">Lowest MOQ First</option>
          <option value="newest">Newest Arrivals</option>
        </select>
      </div>

      {categories.length > 0 && (
        <div>
          <label className="block font-heading font-bold text-[#181A1C] mb-1.5">Category</label>
          <select
            value={category}
            onChange={(e) => setCategory(e.target.value)}
            className="w-full h-10 px-3 rounded-[10px] border border-[#E2E4E7] bg-[#F3F5F7] text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
          >
            <option value="">All Categories</option>
            {categories.map((cat) => (
              <option key={cat.id} value={cat.slug}>
                {cat.name}
              </option>
            ))}
          </select>
        </div>
      )}

      {occasions.length > 0 && (
        <div>
          <label className="block font-heading font-bold text-[#181A1C] mb-1.5">Gifting Occasion</label>
          <select
            value={occasion}
            onChange={(e) => setOccasion(e.target.value)}
            className="w-full h-10 px-3 rounded-[10px] border border-[#E2E4E7] bg-[#F3F5F7] text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
          >
            <option value="">All Occasions</option>
            {occasions.map((occ) => (
              <option key={occ.slug} value={occ.slug}>
                {occ.label}
              </option>
            ))}
          </select>
        </div>
      )}

      <div>
        <label className="block font-heading font-bold text-[#181A1C] mb-1.5">Per-Unit Budget (₹)</label>
        <div className="grid grid-cols-2 gap-2">
          <input
            type="number"
            min={0}
            placeholder="Min ₹"
            value={minPrice}
            onChange={(e) => setMinPrice(e.target.value)}
            className="w-full h-10 px-3 rounded-[10px] border border-[#E2E4E7] bg-[#F3F5F7] focus:bg-white focus:border-[#0077B6] focus:outline-none"
          />
          <input
            type="number"
            min={0}
            placeholder="Max ₹"
            value={maxPrice}
            onChange={(e) => setMaxPrice(e.target.value)}
            className="w-full h-10 px-3 rounded-[10px] border border-[#E2E4E7] bg-[#F3F5F7] focus:bg-white focus:border-[#0077B6] focus:outline-none"
          />
        </div>
        <div className="flex flex-wrap gap-1.5 mt-2">
          {[
            { label: 'Under ₹250', min: '0', max: '250' },
            { label: '₹251–₹500', min: '251', max: '500' },
            { label: '₹501–₹1,000', min: '501', max: '1000' },
          ].map((preset) => (
            <button
              key={preset.label}
              type="button"
              onClick={() => {
                setMinPrice(preset.min);
                setMaxPrice(preset.max);
              }}
              className={`px-2.5 py-1 rounded-full text-xs font-heading font-semibold border transition-colors cursor-pointer ${
                minPrice === preset.min && maxPrice === preset.max
                  ? 'bg-[#E6F4FA] border-[#0077B6] text-[#004E78]'
                  : 'bg-[#F3F5F7] border-[#E2E4E7] text-[#5D5E61] hover:border-[#0077B6]'
              }`}
            >
              {preset.label}
            </button>
          ))}
        </div>
      </div>

      <div>
        <label className="block font-heading font-bold text-[#0F172A] mb-1.5">Maximum MOQ</label>
        <select
          value={moqMax}
          onChange={(e) => setMoqMax(e.target.value)}
          className="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 focus:bg-white focus:border-[#0284C7] focus:outline-none"
        >
          <option value="">Any MOQ</option>
          <option value="25">Up to 25 units</option>
          <option value="50">Up to 50 units</option>
          <option value="100">Up to 100 units</option>
          <option value="250">Up to 250 units</option>
        </select>
      </div>

      {brands.length > 0 && (
        <div>
          <label className="block font-heading font-bold text-[#0F172A] mb-1.5">Brand</label>
          <select
            value={brand}
            onChange={(e) => setBrand(e.target.value)}
            className="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 focus:bg-white focus:border-[#0284C7] focus:outline-none"
          >
            <option value="">All Brands</option>
            {brands.map((b) => (
              <option key={b.id} value={b.slug}>
                {b.name}
              </option>
            ))}
          </select>
        </div>
      )}

      {colors.length > 0 && (
        <div>
          <div className="flex items-center justify-between mb-2">
            <label className="font-heading font-bold text-[#0F172A]">Color</label>
            {color && (
              <button
                type="button"
                onClick={() => setColor('')}
                className="text-[11px] font-semibold text-[#0077B6] hover:underline"
              >
                Clear ({color})
              </button>
            )}
          </div>
          <div className="flex flex-wrap gap-2">
            {colors.map((c) => {
              const active = color.toLowerCase() === c.name.toLowerCase();
              return (
                <button
                  key={c.id}
                  type="button"
                  title={c.name}
                  aria-label={`Filter by ${c.name}`}
                  onClick={() => setColor(active ? '' : c.name)}
                  className={`w-7 h-7 rounded-full border transition-all cursor-pointer ${
                    active
                      ? 'ring-2 ring-offset-2 ring-[#0077B6] border-[#0077B6] scale-110'
                      : 'border-slate-300 hover:scale-105'
                  }`}
                  style={{ backgroundColor: c.hex_code }}
                />
              );
            })}
          </div>
        </div>
      )}

      {fabrics.length > 0 && (
        <div>
          <label className="block font-heading font-bold text-[#0F172A] mb-1.5">Material / Fabric</label>
          <select
            value={fabric}
            onChange={(e) => setFabric(e.target.value)}
            className="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 focus:bg-white focus:border-[#0284C7] focus:outline-none"
          >
            <option value="">All Materials</option>
            {fabrics.map((f) => (
              <option key={f.id} value={String(f.id)}>
                {f.name}{f.gsm ? ` (${f.gsm})` : ''}
              </option>
            ))}
          </select>
        </div>
      )}

      <label className="flex items-center gap-2.5 cursor-pointer py-1 font-medium text-slate-700">
        <input
          type="checkbox"
          checked={customizable}
          onChange={(e) => setCustomizable(e.target.checked)}
          className="w-4 h-4 rounded border-slate-300 text-[#DC2626]"
        />
        <span>Custom Logo Branding Only</span>
      </label>

      <div className="pt-2 flex flex-col gap-2">
        <button type="button" onClick={applyFilters} className={buttonClasses('primary', 'md', 'w-full')}>
          Apply Filters
        </button>
        <button type="button" onClick={resetFilters} className={buttonClasses('secondary', 'sm', 'w-full')}>
          Reset All
        </button>
      </div>
    </div>
  );

  return (
    <>
      {/* Mobile Filter Trigger */}
      <div className="lg:hidden mb-4">
        <button
          type="button"
          onClick={() => setMobileOpen(true)}
          className={buttonClasses('secondary', 'md', 'w-full justify-between px-4')}
        >
          <span className="inline-flex items-center gap-2">
            <SlidersHorizontal className="w-4 h-4 text-[#0284C7]" />
            <span>Filter &amp; Sort Catalog</span>
          </span>
          <span className="text-[11px] font-mono text-slate-500">Tap to open</span>
        </button>
      </div>

      {/* Desktop Sticky Sidebar */}
      <aside className="hidden lg:block bg-white border border-slate-200 rounded-2xl p-5 sticky top-28 space-y-4">
        <div className="flex items-center justify-between pb-3 border-b border-slate-100">
          <h2 className="font-heading font-bold text-sm text-[#0F172A] flex items-center gap-2">
            <SlidersHorizontal className="w-4 h-4 text-[#0284C7]" />
            <span>Filter Catalog</span>
          </h2>
        </div>
        {renderFormBody()}
      </aside>

      {/* Mobile Bottom-Sheet Drawer */}
      {mobileOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex items-end">
          <div className="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" onClick={() => setMobileOpen(false)} />
          <div className="relative w-full bg-white rounded-t-3xl p-6 max-h-[85vh] overflow-y-auto shadow-2xl space-y-4">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <h2 className="font-heading font-bold text-base text-[#0F172A]">Filter &amp; Sort</h2>
              <button
                type="button"
                onClick={() => setMobileOpen(false)}
                aria-label="Close filters"
                className="w-10 h-10 flex items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100"
              >
                <X className="w-5 h-5" />
              </button>
            </div>
            {renderFormBody()}
          </div>
        </div>
      )}
    </>
  );
}
