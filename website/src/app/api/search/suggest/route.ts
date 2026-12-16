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
    return NextResponse.json(json.data ?? json);
  } catch {
    return NextResponse.json({ products: [], categories: [] });
  }
}
