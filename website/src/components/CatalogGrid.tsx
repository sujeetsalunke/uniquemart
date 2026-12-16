import Link from 'next/link';
import { PackageSearch } from 'lucide-react';
import type { ProductItem } from '@/types/crm';
import { ProductCard } from './ProductCard';
import { buttonClasses } from './ui/Button';

interface CatalogGridProps {
  products: ProductItem[];
  clearHref?: string;
}

export function CatalogGrid({ products, clearHref = '/products' }: CatalogGridProps) {
  if (products.length === 0) {
    return (
      <div className="bg-white border border-slate-200 rounded-3xl p-12 text-center space-y-4">
        <div className="w-14 h-14 mx-auto rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
          <PackageSearch className="w-7 h-7" />
        </div>
        <div className="space-y-1">
          <h3 className="font-heading font-bold text-lg text-[#0F172A]">No matching products found</h3>
          <p className="text-sm text-slate-500 max-w-md mx-auto">
            Try adjusting your budget range, MOQ limit, or category filters to see more corporate merchandise.
          </p>
        </div>
        <Link href={clearHref} className={buttonClasses('primary', 'md')}>
          Clear Filters
        </Link>
      </div>
    );
  }

  return (
    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
      {products.map((product) => (
        <ProductCard key={product.id} product={product} />
      ))}
    </div>
  );
}
