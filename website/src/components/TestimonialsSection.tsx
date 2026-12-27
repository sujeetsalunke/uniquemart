import Image from 'next/image';
import Link from 'next/link';
import { Star } from 'lucide-react';
import type { WebBlogItem, WebTestimonialItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/crm-api';

interface TestimonialsSectionProps {
  testimonials: WebTestimonialItem[];
  blogs: WebBlogItem[];
}

export function TestimonialsSection({ testimonials, blogs }: TestimonialsSectionProps) {
  if (testimonials.length === 0 && blogs.length === 0) return null;

  return (
    <div className="space-y-14 py-14 sm:py-16">
      {/* Testimonials */}
      {testimonials.length > 0 && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
          <div className="space-y-2 text-center">
            <div className="flex items-center justify-center gap-4">
              <span className="h-[1.5px] flex-1 max-w-[100px] bg-[#F5B800]" aria-hidden="true" />
              <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#0B192C]">
                What Procurement &amp; HR Teams Say
              </h2>
              <span className="h-[1.5px] flex-1 max-w-[100px] bg-[#F5B800]" aria-hidden="true" />
            </div>
            <p className="text-sm text-[#66686D]">
              Feedback from corporate buyers who order welcome kits, apparel, and festive hampers.
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {testimonials.slice(0, 6).map((item) => (
              <blockquote
                key={item.id}
                className="bg-white border border-[#E2E4E7] hover:border-[#F5B800] transition-colors rounded-2xl p-6 flex flex-col justify-between gap-4"
              >
                <div className="space-y-3">
                  <div className="flex gap-1 text-[#F5B800]" aria-label={`${item.rating} out of 5 stars`}>
                    {Array.from({ length: item.rating || 5 }).map((_, i) => (
                      <Star key={i} className="w-4 h-4 fill-current" />
                    ))}
                  </div>
                  <p className="text-sm sm:text-[15px] text-[#5D5E61] leading-relaxed">&ldquo;{item.quote}&rdquo;</p>
                </div>
                <footer className="pt-3 border-t border-[#E2E4E7]">
                  <p className="font-heading font-bold text-sm text-[#0B192C]">{item.client_name}</p>
                  <p className="text-[13px] text-[#66686D]">
                    {[item.designation, item.company_name].filter(Boolean).join(', ')}
                  </p>
                </footer>
              </blockquote>
            ))}
          </div>
        </section>
      )}

      {/* Blog Strip */}
      {blogs.length > 0 && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
          <div className="flex items-end justify-between gap-4">
            <div className="space-y-1">
              <h2 className="font-heading text-2xl sm:text-[28px] font-bold text-[#0F172A]">Guides &amp; Procurement Tips</h2>
              <p className="text-sm sm:text-[15px] text-slate-600">Practical checklists for bulk gifting, branding, and onboarding kits.</p>
            </div>
            <Link href="/blog" className="text-sm font-heading font-semibold text-[#DC2626] hover:underline">
              All Articles →
            </Link>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            {blogs.slice(0, 3).map((post) => {
              const cover = resolveCrmMediaUrl(post.featured_image);
              return (
                <Link
                  key={post.id}
                  href={`/blog/${post.slug}`}
                  className="group bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col hover:shadow-md transition-all"
                >
                  {cover && (
                    <div className="relative aspect-[16/9] bg-slate-100 overflow-hidden">
                      <Image
                        src={cover}
                        alt={post.title}
                        fill
                        sizes="(max-width: 768px) 100vw, 33vw"
                        className="object-cover group-hover:scale-105 transition-transform duration-300"
                      />
                    </div>
                  )}
                  <div className="p-5 space-y-2">
                    <h3 className="font-heading font-bold text-base text-[#0F172A] group-hover:text-[#0284C7] line-clamp-2">
                      {post.title}
                    </h3>
                    {post.excerpt && (
                      <p className="text-xs text-slate-600 line-clamp-2">{post.excerpt}</p>
                    )}
                  </div>
                </Link>
              );
            })}
          </div>
        </section>
      )}
    </div>
  );
}
