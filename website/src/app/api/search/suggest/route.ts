import { NextRequest, NextResponse } from 'next/server';

const CRM_API_URL = process.env.CRM_API_URL || 'http://127.0.0.1:8000/api/public';
const WEBSITE_API_TOKEN = process.env.WEBSITE_API_TOKEN || '';

export async function GET(request: NextRequest) {
  const q = request.nextUrl.searchParams.get('q')?.trim() || '';
  if (q.length < 2 || !WEBSITE_API_TOKEN) {
    return NextResponse.json({ products: [], categories: [] });
  }

  try {
    const res = await fetch(
      `${CRM_API_URL.replace(/\/$/, '')}/products/search-suggest?q=${encodeURIComponent(q)}`,
      {
        headers: {
          Accept: 'application/json',
          'X-Website-Token': WEBSITE_API_TOKEN,
        },
        cache: 'no-store',
      }
    );

    if (!res.ok) {
      return NextResponse.json({ products: [], categories: [] });
    }

    const json = await res.json();
    const payload = json.data ?? json;

    if (Array.isArray(payload?.products) && Array.isArray(payload?.categories)) {
      return NextResponse.json(payload);
    }

    const suggestions = Array.isArray(payload?.suggestions) ? payload.suggestions : [];
    const seenCatIds = new Set<number>();
    const categories: Array<{ id: number; name: string; slug: string }> = [];

    for (const item of suggestions) {
      if (item?.category?.id && item?.category?.slug && !seenCatIds.has(item.category.id)) {
        seenCatIds.add(item.category.id);
        categories.push({
          id: item.category.id,
          name: item.category.name,
          slug: item.category.slug,
        });
      }
    }

    return NextResponse.json({ products: suggestions, categories });
  } catch {
    return NextResponse.json({ products: [], categories: [] });
  }
}
