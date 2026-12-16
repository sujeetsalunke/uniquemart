import Link from 'next/link';
import { buttonClasses } from '@/components/ui/Button';

export default function NotFoundPage() {
  return (
    <div className="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-20 text-center space-y-5">
      <span className="inline-flex items-center px-3.5 py-1 rounded-full bg-[#FDECEC] text-[#8F1419] font-heading text-xs font-semibold">
        404 — Page Not Found
      </span>
      <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
        We Could Not Find That Page
      </h1>
      <p className="text-sm sm:text-base text-[#5D5E61]">
        The corporate gift or page you are looking for may have moved. Explore our full catalog or request a custom quote.
      </p>
      <div className="flex flex-wrap items-center justify-center gap-3 pt-2">
        <Link href="/" className={buttonClasses('secondary', 'md')}>
          Back to Home
        </Link>
        <Link href="/products" className={buttonClasses('primary', 'md')}>
          Browse Catalog
        </Link>
      </div>
    </div>
  );
}
