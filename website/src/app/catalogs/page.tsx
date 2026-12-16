import type { Metadata } from 'next';
import Link from 'next/link';
import { FolderOpen } from 'lucide-react';
import { getBootstrapData } from '@/lib/crm-api';
import { buttonClasses } from '@/components/ui/Button';

export const metadata: Metadata = {
  title: 'Download Corporate Gifting E-Catalogs',
  description:
    'Browse and download category-wise corporate gifting, branded apparel, drinkware, and festive hamper e-catalogs.',
  alternates: { canonical: '/catalogs' },
};

export default async function CatalogsPage() {
  const bootstrap = await getBootstrapData();
  const categories = bootstrap.categories;

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-10">
      <div className="border-b border-[#E2E4E7] pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div className="space-y-1.5">
          <p className="text-sm font-heading font-semibold text-[#0077B6]">Procurement Brochures</p>
          <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
            Corporate Gifting E-Catalogs
          </h1>
          <p className="text-sm sm:text-[15px] text-[#66686D]">
            Explore category-wise product lookbooks or request a customized PDF presentation for your internal approval team.
          </p>
        </div>
        <Link href="/quote-basket" className={buttonClasses('primary', 'md')}>
          Request Custom PDF Deck
        </Link>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        {categories.map((cat) => (
          <div key={cat.id} className="rounded-2xl border border-[#E2E4E7] bg-white p-6 flex flex-col justify-between gap-5">
            <div className="space-y-2">
              <div className="w-10 h-10 rounded-xl bg-[#E6F4FA] text-[#0077B6] flex items-center justify-center">
                <FolderOpen className="w-5 h-5" />
              </div>
              <h2 className="font-heading font-bold text-lg text-[#181A1C]">{cat.name}</h2>
              <p className="text-sm text-[#66686D] line-clamp-2">
                {cat.description || `Bulk corporate gifting & custom logo branding options in ${cat.name}.`}
              </p>
            </div>

            <div className="flex flex-wrap items-center gap-2 pt-3 border-t border-[#E2E4E7]">
              <Link href={`/categories/${cat.slug}`} className={buttonClasses('dark', 'sm')}>
                View Category SKUs
              </Link>
              <Link href="/quote-basket" className={buttonClasses('secondary', 'sm')}>
                Request Quote
              </Link>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
