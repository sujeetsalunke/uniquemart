import Link from 'next/link';
import { X } from 'lucide-react';

interface ActiveFilterChipsProps {
  basePath: string;
  filters: Record<string, string | undefined>;
}

const LABELS: Record<string, string> = {
  category: 'Category',
  occasion: 'Occasion',
  min_price: 'Min ₹',
  max_price: 'Max ₹',
  moq_max: 'Max MOQ',
  customizable: 'Custom Branding',
  sort: 'Sort',
};

export function ActiveFilterChips({ basePath, filters }: ActiveFilterChipsProps) {
  const activeEntries = Object.entries(filters).filter(
    ([k, v]) => Boolean(v) && k !== 'page' && !(k === 'sort' && v === 'popular')
  );

  if (activeEntries.length === 0) return null;

  const buildWithout = (removeKey: string) => {
    const qs = new URLSearchParams();
    for (const [k, v] of Object.entries(filters)) {
      if (v && k !== removeKey && k !== 'page') qs.set(k, v);
    }
    const query = qs.toString();
    return query ? `${basePath}?${query}` : basePath;
  };

  return (
    <div className="flex flex-wrap items-center gap-2 mb-4">
      <span className="text-xs font-heading font-semibold text-slate-500">Active Filters:</span>
      {activeEntries.map(([key, value]) => (
        <Link
          key={key}
          href={buildWithout(key)}
          className="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-sky-50 border border-[#0284C7]/30 text-xs font-heading font-semibold text-[#0284C7] hover:bg-sky-100 transition-colors"
        >
          <span>
            {LABELS[key] || key}: {key === 'customizable' ? 'Yes' : value}
          </span>
          <X className="w-3.5 h-3.5" />
        </Link>
      ))}
      <Link href={basePath} className="text-xs font-heading font-semibold text-[#DC2626] hover:underline ms-1">
        Clear All
      </Link>
    </div>
  );
}
