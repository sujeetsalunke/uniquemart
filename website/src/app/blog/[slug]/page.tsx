import type { Metadata } from 'next';
import Image from 'next/image';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { getBlogBySlug, resolveCrmMediaUrl } from '@/lib/crm-api';
import { buttonClasses } from '@/components/ui/Button';

interface BlogArticlePageProps {
  params: Promise<{ slug: string }>;
}

export async function generateMetadata({ params }: BlogArticlePageProps): Promise<Metadata> {
  const { slug } = await params;
  const post = await getBlogBySlug(slug);
  if (!post) return { title: 'Article Not Found' };

  return {
    title: post.meta_title || post.title,
    description: post.meta_description || post.excerpt || undefined,
    alternates: { canonical: `/blog/${post.slug}` },
  };
}

export default async function BlogArticlePage({ params }: BlogArticlePageProps) {
  const { slug } = await params;
  const post = await getBlogBySlug(slug);
  if (!post) notFound();

  const cover = resolveCrmMediaUrl(post.featured_image);
  const articleJsonLd = {
    '@context': 'https://schema.org',
    '@type': 'Article',
    headline: post.title,
    description: post.excerpt || undefined,
    image: cover || undefined,
    datePublished: post.published_at || undefined,
    publisher: {
      '@type': 'Organization',
      name: 'Unique World',
    },
  };

  return (
    <article className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-8">
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(articleJsonLd) }} />

      <div className="space-y-4 border-b border-[#E2E4E7] pb-6">
        <Link href="/blog" className="text-xs font-heading font-semibold text-[#0077B6] hover:underline">
          ← Back to Gifting Insights
        </Link>
        <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C] leading-tight">
          {post.title}
        </h1>
        {post.published_at && (
          <p className="text-xs font-medium text-[#66686D] tabular-nums">
            Published on{' '}
            {new Date(post.published_at).toLocaleDateString('en-IN', {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
            })}
          </p>
        )}
      </div>

      {cover && (
        <div className="relative aspect-[16/9] rounded-2xl overflow-hidden border border-[#E2E4E7] bg-[#F3F5F7]">
          <Image src={cover} alt={post.title} fill priority className="object-cover" />
        </div>
      )}

      <div
        className="prose prose-slate max-w-none text-[#181A1C] leading-relaxed"
        dangerouslySetInnerHTML={{ __html: post.body_html }}
      />

      <div className="rounded-2xl bg-[#F3F5F7] border border-[#E2E4E7] p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div className="space-y-1">
          <h2 className="font-heading font-bold text-lg text-[#181A1C]">Planning a Bulk Corporate Order?</h2>
          <p className="text-sm text-[#5D5E61]">Get 24-hour logo mockups and wholesale GST pricing.</p>
        </div>
        <Link href="/quote-basket" className={buttonClasses('primary', 'md')}>
          Request Bulk Quote
        </Link>
      </div>
    </article>
  );
}
