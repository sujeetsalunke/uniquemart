import type {
  BootstrapPayload,
  HomePayload,
  PaginatedProducts,
  ProductCategoryItem,
  ProductDetailPayload,
  WebBlogItem,
  WebCityPageItem,
  WebClientItem,
  WebFaqItem,
} from '@/types/crm';

import { resolveCrmMediaUrl } from './media';
export { resolveCrmMediaUrl };

const CRM_API_URL = process.env.CRM_API_URL || 'http://127.0.0.1:8000/api/public';
const WEBSITE_API_TOKEN = process.env.WEBSITE_API_TOKEN || '';

async function fetchFromCrm<T>(
  endpoint: string,
  options: { revalidate?: number; fallback: T; unwrapData?: boolean }
): Promise<T> {
  if (!WEBSITE_API_TOKEN) {
    return options.fallback;
  }

  try {
    const url = `${CRM_API_URL.replace(/\/$/, '')}${endpoint.startsWith('/') ? endpoint : `/${endpoint}`}`;
    const res = await fetch(url, {
      headers: {
        Accept: 'application/json',
        'X-Website-Token': WEBSITE_API_TOKEN,
      },
      next: { revalidate: options.revalidate ?? 60 },
    });

    if (!res.ok) {
      return options.fallback;
    }

    const json = (await res.json()) as { data?: T } | T;
    if (options.unwrapData !== false && json && typeof json === 'object' && 'data' in json && json.data !== undefined && !('meta' in json)) {
      return json.data;
    }
    return json as T;
  } catch {
    return options.fallback;
  }
}

export async function getBootstrapData(): Promise<BootstrapPayload> {
  return fetchFromCrm<BootstrapPayload>('/bootstrap', {
    revalidate: 120,
    fallback: {
      company: {
        id: 1,
        name: 'Unique World',
        trade_name: 'Unique World Corporate Gifting & Apparel',
        tagline: 'Custom Corporate Gifting & Branded Merchandise at Scale',
        email: 'sales@uniqueworldstore.in',
        phone: '+91 98765 43210',
        whatsapp: '919876543210',
        address: 'Pune, Maharashtra, India',
        city: 'Pune',
        state: 'Maharashtra',
        pincode: '411001',
        gst_number: null,
        logo_url: '/images/unique-world-logo.jpg',
      },
      categories: [],
      featured_categories: [],
      occasions: [
        { slug: 'diwali-gifts', label: 'Diwali Gifts' },
        { slug: 'welcome-kits', label: 'Welcome Kits' },
        { slug: 'annual-day', label: 'Annual Day' },
        { slug: 'client-appreciation', label: 'Client Appreciation' },
      ],
      customization_options: [],
    },
  });
}

export async function getHomeData(): Promise<HomePayload> {
  return fetchFromCrm<HomePayload>('/home', {
    revalidate: 60,
    fallback: {
      banners: [],
      featured_categories: [],
      trending_products: [],
      bestseller_products: [],
      clients: [],
      testimonials: [],
      latest_blogs: [],
    },
  });
}

export async function getCategories(): Promise<ProductCategoryItem[]> {
  const res = await fetchFromCrm<{ categories?: ProductCategoryItem[] } | ProductCategoryItem[]>('/categories', {
    revalidate: 120,
    unwrapData: false,
    fallback: [],
  });
  if (Array.isArray(res)) return res;
  return Array.isArray(res?.categories) ? res.categories : [];
}

export async function getProducts(params: Record<string, string | number | undefined> = {}): Promise<PaginatedProducts> {
  const qs = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) {
    if (v !== undefined && v !== '') {
      qs.set(k, String(v));
    }
  }
  const query = qs.toString() ? `?${qs.toString()}` : '';

  const raw = await fetchFromCrm<{
    data: PaginatedProducts['data'];
    meta?: { current_page: number; last_page: number; per_page: number; total: number };
  }>(`/products${query}`, {
    revalidate: 30,
    unwrapData: false,
    fallback: {
      data: [],
      meta: { current_page: 1, last_page: 1, per_page: 24, total: 0 },
    },
  });

  return {
    data: raw.data || [],
    current_page: raw.meta?.current_page ?? 1,
    last_page: raw.meta?.last_page ?? 1,
    per_page: raw.meta?.per_page ?? 24,
    total: raw.meta?.total ?? (raw.data?.length || 0),
  };
}

export async function getProductBySlug(slug: string): Promise<ProductDetailPayload | null> {
  return fetchFromCrm<ProductDetailPayload | null>(`/products/${encodeURIComponent(slug)}`, {
    revalidate: 60,
    fallback: null,
  });
}

export async function getFaqs(): Promise<WebFaqItem[]> {
  const res = await fetchFromCrm<{ faqs?: WebFaqItem[] } | WebFaqItem[]>('/cms/faqs', {
    revalidate: 300,
    unwrapData: false,
    fallback: [],
  });
  if (Array.isArray(res)) return res;
  return Array.isArray(res?.faqs) ? res.faqs : [];
}

export async function getClients(): Promise<WebClientItem[]> {
  const res = await fetchFromCrm<{ clients?: WebClientItem[] } | WebClientItem[]>('/cms/clients', {
    revalidate: 300,
    unwrapData: false,
    fallback: [],
  });
  if (Array.isArray(res)) return res;
  return Array.isArray(res?.clients) ? res.clients : [];
}

export async function getBlogs(): Promise<WebBlogItem[]> {
  const res = await fetchFromCrm<{ data?: WebBlogItem[] } | WebBlogItem[]>('/cms/blogs', {
    revalidate: 120,
    unwrapData: false,
    fallback: [],
  });
  if (Array.isArray(res)) return res;
  return Array.isArray(res?.data) ? res.data : [];
}

export async function getBlogBySlug(slug: string): Promise<WebBlogItem | null> {
  return fetchFromCrm<WebBlogItem | null>(`/cms/blogs/${encodeURIComponent(slug)}`, {
    revalidate: 120,
    fallback: null,
  });
}

export async function getCityPageBySlug(slug: string): Promise<WebCityPageItem | null> {
  return fetchFromCrm<WebCityPageItem | null>(`/cms/city/${encodeURIComponent(slug)}`, {
    revalidate: 300,
    fallback: null,
  });
}

export async function getSitemapData(): Promise<{
  categories: Array<{ slug: string; updated_at: string | null }>;
  products: Array<{ slug: string; updated_at: string | null }>;
  cities: Array<{ slug: string; updated_at: string | null }>;
  blogs: Array<{ slug: string; updated_at: string | null }>;
}> {
  return fetchFromCrm('/cms/sitemap-data', {
    revalidate: 3600,
    fallback: { categories: [], products: [], cities: [], blogs: [] },
  });
}
