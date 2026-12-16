'use client';

import Link from 'next/link';
import { buttonClasses } from '@/components/ui/Button';

export default function GlobalError({
  reset,
}: {
  error: Error & { digest?: string };
  reset: () => void;
}) {
  return (
    <div className="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-20 text-center space-y-5">
      <span className="inline-flex items-center px-3.5 py-1 rounded-full bg-[#FDECEC] text-[#8F1419] font-heading text-xs font-semibold">
        Temporary Issue
      </span>
      <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
        Something Went Wrong
      </h1>
      <p className="text-sm sm:text-base text-[#5D5E61]">
        Please try refreshing this page, or return to the catalog to continue your enquiry.
      </p>
      <div className="flex flex-wrap items-center justify-center gap-3 pt-2">
        <button type="button" onClick={reset} className={buttonClasses('primary', 'md')}>
          Try Again
        </button>
        <Link href="/products" className={buttonClasses('secondary', 'md')}>
          Browse Catalog
        </Link>
      </div>
    </div>
  );
}
