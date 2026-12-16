import Image from 'next/image';
import Link from 'next/link';
import { Star } from 'lucide-react';
import type { WebBlogItem, WebClientItem, WebTestimonialItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/crm-api';

interface TestimonialsSectionProps {
  clients: WebClientItem[];
  testimonials: WebTestimonialItem[];
  blogs: WebBlogItem[];
}

export function TestimonialsSection({ clients, testimonials, blogs }: TestimonialsSectionProps) {
  return (
    <div className="space-y-16 sm:space-y-20 py-16 sm:py-20">
      {/* Client Logos */}
      {clients.length > 0 && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
          <p className="text-center text-xs font-heading font-bold uppercase tracking-widest text-slate-500">
            Trusted by Leading Corporate Teams
          </p>
          <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            {clients.map((client) => {
              const logo = resolveCrmMediaUrl(client.logo_path);
              return (
                <div
                  key={client.id}
                  className="h-20 bg-white border border-slate-200 rounded-2xl flex items-center justify-center p-4"
                >
                  {logo ? (
                    <Image
                      src={logo}
                      alt={client.name}
                      width={120}
                      height={48}
                      className="max-h-12 w-auto object-contain grayscale hover:grayscale-0 transition-all"
                    />
                  ) : (
                    <span className="text-xs font-heading font-bold text-slate-600">{client.name}</span>
                  )}
                </div>
              );
            })}
          </div>
        </section>
      )}

      {/* Testimonials */}
      {testimonials.length > 0 && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
          <div className="text-center space-y-2">
            <p className="text-xs font-heading font-bold uppercase tracking-widest text-[#16A34A]">Client Stories</p>
            <h2 className="font-heading text-2xl sm:text-3xl font-bold text-[#0F172A]">
              What Procurement &amp; HR Teams Say
            </h2>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {testimonials.slice(0, 6).map((item) => (
              <blockquote
                key={item.id}
                className="bg-white border border-slate-200 rounded-2xl p-6 flex flex-col justify-between gap-4 shadow-2xs"
              >
                <div className="space-y-3">
                  <div className="flex gap-1 text-[#F59E0B]" aria-label={`${item.rating} out of 5 stars`}>
                    {Array.from({ length: item.rating || 5 }).map((_, i) => (
                      <Star key={i} className="w-4 h-4 fill-current" />
                    ))}
                  </div>
                  <p className="text-sm text-[#334155] leading-relaxed">&ldquo;{item.quote}&rdquo;</p>
                </div>
                <footer className="pt-3 border-t border-slate-100">
                  <p className="font-heading font-bold text-sm text-[#0F172A]">{item.client_name}</p>
                  <p className="text-xs text-slate-500">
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
              <p className="text-xs font-heading font-bold uppercase tracking-widest text-[#0284C7]">Gifting Insights</p>
              <h2 className="font-heading text-2xl sm:text-3xl font-bold text-[#0F172A]">Guides &amp; Procurement Tips</h2>
            </div>
            <Link href="/blog" className="text-xs font-heading font-semibold text-[#DC2626] hover:underline">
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
                  className="group bg-white border border-slate-200 rounded-2xl overflow-hidden flex flex-col hover:shadow-lg transition-all"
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
