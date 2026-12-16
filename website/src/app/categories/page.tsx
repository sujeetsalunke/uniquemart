import type { Metadata } from 'next';
import Link from 'next/link';
import Image from 'next/image';
import { ChevronRight } from 'lucide-react';
import { getCategories, resolveCrmMediaUrl } from '@/lib/crm-api';

export const metadata: Metadata = {
  title: 'All Corporate Gifting & Apparel Categories',
  description: 'Explore all parent and sub-categories of corporate gifts, custom apparel, drinkware, bags, and onboarding kits.',
  alternates: { canonical: '/categories' },
};

export default async function CategoriesDirectoryPage() {
  const categories = await getCategories();

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-10">
      <div className="space-y-2 border-b border-slate-200 pb-6">
        <p className="text-xs font-heading font-bold uppercase tracking-wider text-[#0284C7]">Catalog Taxonomy</p>
        <h1 className="font-heading text-3xl sm:text-4xl font-extrabold text-[#0F172A]">
          All Merchandise Categories
        </h1>
        <p className="text-sm text-slate-600 max-w-2xl">
          Browse our full corporate gifting and custom apparel taxonomy. Every category supports custom logo branding and bulk GST billing.
        </p>
      </div>

      {categories.length === 0 ? (
        <div className="bg-white border border-slate-200 rounded-xl p-12 text-center text-sm text-slate-500">
          Categories will appear here once synced with the CRM catalog.
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {categories.map((parent) => {
            const thumb = resolveCrmMediaUrl(parent.banner_url || parent.banner_path);
            return (
              <div key={parent.id} className="bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col hover:shadow-md transition-shadow">
                <Link href={`/categories/${parent.slug}`} className="relative aspect-[16/9] bg-slate-100 overflow-hidden border-b border-slate-100 block group">
                  {thumb ? (
                    <Image
                      src={thumb}
                      alt={parent.name}
                      fill
                      sizes="(max-width: 768px) 100vw, 33vw"
                      className="object-cover group-hover:scale-105 transition-transform duration-300"
                    />
                  ) : (
                    <div className="w-full h-full flex items-center justify-center font-heading font-bold text-2xl text-slate-400">
                      {parent.name.slice(0, 2).toUpperCase()}
                    </div>
                  )}
                </Link>

                <div className="p-5 space-y-4 flex-1">
                  <div className="flex items-start justify-between gap-3">
                    <div>
                      <Link href={`/categories/${parent.slug}`} className="font-heading font-bold text-lg text-[#0F172A] hover:text-[#DC2626] transition-colors">
                        {parent.name}
                      </Link>
                      {parent.description && (
                        <p className="text-xs text-slate-500 mt-1 line-clamp-2">{parent.description}</p>
                      )}
                    </div>
                    {parent.products_count !== undefined && (
                      <span className="px-2.5 py-1 rounded-lg bg-slate-100 text-[11px] font-semibold text-slate-700 tabular-nums shrink-0">
                        {parent.products_count} items
                      </span>
                    )}
                  </div>

                  {parent.children && parent.children.length > 0 && (
                    <ul className="space-y-1.5 pt-3 border-t border-slate-100">
                      {parent.children.map((child) => (
                        <li key={child.id}>
                          <Link
                            href={`/categories/${child.slug}`}
                            className="flex items-center justify-between text-xs font-medium text-slate-700 hover:text-[#0284C7] py-1"
                          >
                            <span className="inline-flex items-center gap-1.5">
                              <ChevronRight className="w-3.5 h-3.5 text-slate-400" />
                              {child.name}
                            </span>
                            {child.products_count !== undefined && (
                              <span className="text-[11px] text-slate-400 tabular-nums">{child.products_count}</span>
                            )}
                          </Link>
                        </li>
                      ))}
                    </ul>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}
