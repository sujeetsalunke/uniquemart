import type { MetadataRoute } from 'next';
import { getSitemapData } from '@/lib/crm-api';

const BASE_URL = (process.env.NEXT_PUBLIC_SITE_URL || 'https://uniqueworldmart.com').replace(/\/$/, '');

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const dynamic = await getSitemapData();

  const staticRoutes = [
    '',
    '/products',
    '/categories',
    '/bulk-branding',
    '/about',
    '/clients',
    '/catalogs',
    '/contact',
    '/faqs',
    '/blog',
    '/track-order',
    '/quote-basket',
    '/privacy-policy',
    '/terms',
  ].map((path) => ({
    url: `${BASE_URL}${path}`,
    changeFrequency: 'weekly' as const,
    priority: path === '' ? 1.0 : 0.7,
  }));

  const categoryEntries = dynamic.categories.map((c) => ({
    url: `${BASE_URL}/categories/${c.slug}`,
    lastModified: c.updated_at ? new Date(c.updated_at) : undefined,
    changeFrequency: 'weekly' as const,
    priority: 0.8,
  }));

  const productEntries = dynamic.products.map((p) => ({
    url: `${BASE_URL}/products/${p.slug}`,
    lastModified: p.updated_at ? new Date(p.updated_at) : undefined,
    changeFrequency: 'weekly' as const,
    priority: 0.9,
  }));

  const citySlugs =
    dynamic.cities.length > 0
      ? dynamic.cities
      : ['pune', 'mumbai', 'bengaluru', 'delhi-ncr', 'hyderabad'].map((slug) => ({ slug, updated_at: null }));

  const cityEntries = citySlugs.map((c) => ({
    url: `${BASE_URL}/corporate-gifts-supplier-in-${c.slug}`,
    lastModified: c.updated_at ? new Date(c.updated_at) : undefined,
    changeFrequency: 'monthly' as const,
    priority: 0.75,
  }));

  const blogEntries = dynamic.blogs.map((b) => ({
    url: `${BASE_URL}/blog/${b.slug}`,
    lastModified: b.updated_at ? new Date(b.updated_at) : undefined,
    changeFrequency: 'monthly' as const,
    priority: 0.7,
  }));

  return [...staticRoutes, ...categoryEntries, ...productEntries, ...cityEntries, ...blogEntries];
}
