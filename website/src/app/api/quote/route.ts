import { NextRequest, NextResponse } from 'next/server';

const CRM_API_URL = process.env.CRM_API_URL || 'http://127.0.0.1:8000/api/public';
const WEBSITE_API_TOKEN = process.env.WEBSITE_API_TOKEN || '';

export async function POST(request: NextRequest) {
  const origin = request.headers.get('origin');
  if (origin) {
    const allowedOrigins = new Set<string>([
      request.nextUrl.origin,
      process.env.NEXT_PUBLIC_SITE_URL || '',
    ].filter(Boolean));
    try {
      const originUrl = new URL(origin);
      const reqHost = request.headers.get('host');
      const sameHost = reqHost && originUrl.host === reqHost;
      if (!sameHost && !allowedOrigins.has(originUrl.origin)) {
        return NextResponse.json({ message: 'Forbidden origin.' }, { status: 403 });
      }
    } catch {
      return NextResponse.json({ message: 'Forbidden origin.' }, { status: 403 });
    }
  }

  if (!WEBSITE_API_TOKEN) {
    return NextResponse.json({ message: 'Quote service is not configured.' }, { status: 503 });
  }

  try {
    const contentType = request.headers.get('content-type') || '';

    if (contentType.includes('multipart/form-data')) {
      const formData = await request.formData();
      const honeypot = String(formData.get('website_url') || '').trim();
      if (honeypot) {
        return NextResponse.json({ message: 'Invalid submission.' }, { status: 422 });
      }
      formData.delete('website_url');

      const res = await fetch(`${CRM_API_URL.replace(/\/$/, '')}/website-leads`, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'X-Website-Token': WEBSITE_API_TOKEN,
        },
        body: formData,
      });

      const data = await res.json();
      return NextResponse.json(data, { status: res.status });
    }

    const body = (await request.json()) as Record<string, unknown>;
    if (typeof body.website_url === 'string' && body.website_url.trim() !== '') {
      return NextResponse.json({ message: 'Invalid submission.' }, { status: 422 });
    }
    delete body.website_url;

    const res = await fetch(`${CRM_API_URL.replace(/\/$/, '')}/website-leads`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Website-Token': WEBSITE_API_TOKEN,
      },
      body: JSON.stringify(body),
    });

    const data = await res.json();
    return NextResponse.json(data, { status: res.status });
  } catch {
    return NextResponse.json(
      { message: 'Unable to submit quotation right now. Please try again.' },
      { status: 502 }
    );
  }
}
