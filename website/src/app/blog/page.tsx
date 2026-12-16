import type { Metadata } from 'next';
import Image from 'next/image';
import Link from 'next/link';
import { getBlogs, resolveCrmMediaUrl } from '@/lib/crm-api';
import { buttonClasses } from '@/components/ui/Button';

export const metadata: Metadata = {
  title: 'Corporate Gifting Insights & Procurement Blog',
  description:
    'Guides, checklists, and ideas for employee onboarding kits, Diwali corporate hampers, and custom logo apparel.',
  alternates: { canonical: '/blog' },
};

export default async function BlogListingPage() {
  const blogs = await getBlogs();

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-10">
      <div className="border-b border-[#E2E4E7] pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div className="space-y-1.5">
          <p className="text-sm font-heading font-semibold text-[#0077B6]">Gifting Insights</p>
          <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
            Corporate Gifting Guides &amp; Procurement Tips
          </h1>
          <p className="text-sm sm:text-[15px] text-[#66686D]">
            Practical playbooks for HR, Admin, and Procurement teams planning bulk merchandise orders.
          </p>
        </div>
        <Link href="/quote-basket" className={buttonClasses('primary', 'md')}>
          Request Bulk Quote
        </Link>
      </div>

      {blogs.length === 0 ? (
        <div className="rounded-2xl border border-[#E2E4E7] bg-[#F3F5F7] p-12 text-center space-y-4">
          <h2 className="font-heading text-xl font-bold text-[#181A1C]">New Guides Coming Soon</h2>
          <p className="text-sm text-[#5D5E61] max-w-md mx-auto">
            Browse our corporate gifting catalog or speak with our team for curated onboarding and festive hamper ideas.
          </p>
          <Link href="/products" className={buttonClasses('primary', 'md')}>
            Explore Catalog
          </Link>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {blogs.map((post) => {
            const cover = resolveCrmMediaUrl(post.featured_image);
            return (
              <Link
                key={post.id}
                href={`/blog/${post.slug}`}
                className="group rounded-2xl border border-[#E2E4E7] bg-white overflow-hidden flex flex-col hover:border-[#AAABAE] hover:shadow-md transition-all"
              >
                <div className="relative aspect-[16/9] bg-[#F3F5F7] border-b border-[#E2E4E7] overflow-hidden">
                  {cover ? (
                    <Image
                      src={cover}
                      alt={post.title}
                      fill
                      sizes="(max-width: 768px) 100vw, 33vw"
                      className="object-cover group-hover:scale-105 transition-transform duration-300"
                    />
                  ) : (
                    <div className="w-full h-full flex items-center justify-center text-xs font-heading font-semibold text-[#66686D]">
                      Unique World Insights
                    </div>
                  )}
                </div>
                <div className="p-5 flex-1 flex flex-col justify-between gap-3">
                  <div className="space-y-2">
                    {post.published_at && (
                      <p className="text-xs font-medium text-[#66686D] tabular-nums">
                        {new Date(post.published_at).toLocaleDateString('en-IN', {
                          day: 'numeric',
                          month: 'short',
                          year: 'numeric',
                        })}
                      </p>
                    )}
                    <h2 className="font-heading font-bold text-lg text-[#181A1C] group-hover:text-[#D32027] line-clamp-2">
                      {post.title}
                    </h2>
                    {post.excerpt && (
                      <p className="text-sm text-[#5D5E61] line-clamp-3 leading-relaxed">{post.excerpt}</p>
                    )}
                  </div>
                  <span className="text-xs font-heading font-semibold text-[#0077B6]">Read Article →</span>
                </div>
              </Link>
            );
          })}
        </div>
      )}
    </div>
  );
}
