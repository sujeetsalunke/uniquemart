import Link from 'next/link';
import { ChevronLeft, ChevronRight } from 'lucide-react';

interface PaginationProps {
  currentPage: number;
  lastPage: number;
  basePath: string;
  searchParams: Record<string, string | undefined>;
}

export function Pagination({ currentPage, lastPage, basePath, searchParams }: PaginationProps) {
  if (lastPage <= 1) return null;

  const buildUrl = (page: number) => {
    const qs = new URLSearchParams();
    for (const [k, v] of Object.entries(searchParams)) {
      if (v && k !== 'page') qs.set(k, v);
    }
    if (page > 1) qs.set('page', String(page));
    const query = qs.toString();
    return query ? `${basePath}?${query}` : basePath;
  };

  const pages: number[] = [];
  const start = Math.max(1, currentPage - 2);
  const end = Math.min(lastPage, currentPage + 2);
  for (let i = start; i <= end; i++) pages.push(i);

  return (
    <nav aria-label="Pagination" className="flex items-center justify-center gap-2 pt-8">
      {currentPage > 1 && (
        <Link
          href={buildUrl(currentPage - 1)}
          className="inline-flex items-center gap-1 px-3.5 h-10 rounded-lg border border-slate-200 bg-white text-xs font-heading font-semibold text-slate-700 hover:border-[#0284C7] hover:text-[#0284C7]"
        >
          <ChevronLeft className="w-4 h-4" />
          <span>Prev</span>
        </Link>
      )}

      {pages.map((p) => (
        <Link
          key={p}
          href={buildUrl(p)}
          aria-current={p === currentPage ? 'page' : undefined}
          className={`w-10 h-10 rounded-lg flex items-center justify-center text-xs font-mono font-semibold transition-colors ${
            p === currentPage
              ? 'bg-[#DC2626] text-white shadow-sm'
              : 'bg-white border border-slate-200 text-slate-700 hover:border-[#0284C7] hover:text-[#0284C7]'
          }`}
        >
          {p}
        </Link>
      ))}

      {currentPage < lastPage && (
        <Link
          href={buildUrl(currentPage + 1)}
          className="inline-flex items-center gap-1 px-3.5 h-10 rounded-lg border border-slate-200 bg-white text-xs font-heading font-semibold text-slate-700 hover:border-[#0284C7] hover:text-[#0284C7]"
        >
          <span>Next</span>
          <ChevronRight className="w-4 h-4" />
        </Link>
      )}
    </nav>
  );
}
