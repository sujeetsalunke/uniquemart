'use client';

import { useEffect, useRef, useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { Search, X } from 'lucide-react';
import type { SearchSuggestPayload } from '@/types/crm';

export function SearchBar({ className = '' }: { className?: string }) {
  const router = useRouter();
  const [query, setQuery] = useState('');
  const [results, setResults] = useState<SearchSuggestPayload | null>(null);
  const [isOpen, setIsOpen] = useState(false);
  const [loading, setLoading] = useState(false);
  const containerRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setIsOpen(false);
      }
    };
    const handleClickOutside = (e: MouseEvent) => {
      if (containerRef.current && !containerRef.current.contains(e.target as Node)) {
        setIsOpen(false);
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    document.addEventListener('mousedown', handleClickOutside);
    return () => {
      window.removeEventListener('keydown', handleKeyDown);
      document.removeEventListener('mousedown', handleClickOutside);
    };
  }, []);

  useEffect(() => {
    const trimmed = query.trim();
    if (trimmed.length < 2) {
      setResults(null);
      setIsOpen(false);
      return;
    }

    const timer = setTimeout(async () => {
      setLoading(true);
      try {
        const res = await fetch(`/api/search/suggest?q=${encodeURIComponent(trimmed)}`);
        if (res.ok) {
          const data = (await res.json()) as SearchSuggestPayload;
          setResults(data);
          setIsOpen(true);
        }
      } catch {
        setResults(null);
      } finally {
        setLoading(false);
      }
    }, 250);

    return () => clearTimeout(timer);
  }, [query]);

  const onSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const trimmed = query.trim();
    if (!trimmed) return;
    setIsOpen(false);
    router.push(`/search?q=${encodeURIComponent(trimmed)}`);
  };

  return (
    <div ref={containerRef} className={`relative ${className}`}>
      <form onSubmit={onSubmit} className="relative flex items-center">
        <Search className="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" />
        <input
          type="search"
          value={query}
          onChange={(e) => setQuery(e.target.value)}
          onFocus={() => {
            if (results && (results.products.length > 0 || results.categories.length > 0)) {
              setIsOpen(true);
            }
          }}
          placeholder="Search corporate gifts, apparel, SKU..."
          aria-label="Search corporate gifts and apparel"
          className="w-full h-11 pl-10 pr-9 rounded-lg border border-slate-200 bg-slate-50 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-[#0284C7] focus:outline-none transition-colors"
        />
        {query && (
          <button
            type="button"
            onClick={() => {
              setQuery('');
              setResults(null);
              setIsOpen(false);
            }}
            aria-label="Clear search"
            className="absolute right-2.5 p-1 text-slate-400 hover:text-slate-600"
          >
            <X className="w-4 h-4" />
          </button>
        )}
      </form>

      {isOpen && results && (
        <div className="absolute left-0 right-0 top-full mt-2 bg-white border border-slate-200 rounded-2xl shadow-xl z-50 overflow-hidden">
          {loading ? (
            <div className="p-4 text-xs text-slate-500">Searching catalog...</div>
          ) : results.products.length === 0 && results.categories.length === 0 ? (
            <div className="p-4 text-xs text-slate-500">No matching products found for &ldquo;{query}&rdquo;.</div>
          ) : (
            <div className="divide-y divide-slate-100 max-h-80 overflow-y-auto">
              {results.categories.length > 0 && (
                <div className="p-3">
                  <p className="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-2 mb-1.5">Categories</p>
                  <div className="flex flex-wrap gap-1.5 px-1">
                    {results.categories.map((cat) => (
                      <Link
                        key={cat.id}
                        href={`/categories/${cat.slug}`}
                        onClick={() => setIsOpen(false)}
                        className="px-2.5 py-1 rounded-lg bg-sky-50 text-[#0284C7] text-xs font-semibold hover:bg-sky-100"
                      >
                        {cat.name}
                      </Link>
                    ))}
                  </div>
                </div>
              )}

              {results.products.length > 0 && (
                <div className="p-2">
                  <p className="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-2 mb-1">Products</p>
                  {results.products.map((p) => (
                    <Link
                      key={p.id}
                      href={`/products/${p.slug}`}
                      onClick={() => setIsOpen(false)}
                      className="flex items-center justify-between gap-3 px-2.5 py-2 rounded-xl hover:bg-slate-50 transition-colors"
                    >
                      <div className="min-w-0">
                        <p className="text-xs font-semibold text-slate-900 truncate">{p.name}</p>
                        <p className="text-[11px] text-slate-500 font-mono">{p.sku} • MOQ {p.moq}</p>
                      </div>
                      <span className="text-xs font-bold text-[#0284C7] shrink-0">
                        {p.show_price !== false && p.selling_price !== null ? `₹${p.selling_price}` : 'Price on Request'}
                      </span>
                    </Link>
                  ))}
                </div>
              )}

              <Link
                href={`/search?q=${encodeURIComponent(query.trim())}`}
                onClick={() => setIsOpen(false)}
                className="block text-center py-2.5 text-xs font-semibold text-[#0284C7] bg-slate-50 hover:bg-slate-100"
              >
                View all results for &ldquo;{query.trim()}&rdquo; →
              </Link>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
