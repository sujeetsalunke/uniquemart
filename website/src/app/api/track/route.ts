import { NextRequest, NextResponse } from 'next/server';

const CRM_API_URL = process.env.CRM_API_URL || 'http://127.0.0.1:8000/api/public';
const WEBSITE_API_TOKEN = process.env.WEBSITE_API_TOKEN || '';

export async function POST(request: NextRequest) {
  if (!WEBSITE_API_TOKEN) {
    return NextResponse.json({ message: 'Order tracking is not configured.' }, { status: 503 });
  }

  try {
    const body = (await request.json()) as Record<string, unknown>;
    if (typeof body.website_url === 'string' && body.website_url.trim() !== '') {
      return NextResponse.json({ message: 'Invalid request.' }, { status: 422 });
    }

    const res = await fetch(`${CRM_API_URL.replace(/\/$/, '')}/track-status`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Website-Token': WEBSITE_API_TOKEN,
      },
      body: JSON.stringify({
        reference_number: body.reference_number,
        phone: body.phone,
      }),
    });

    const data = await res.json();
    return NextResponse.json(data, { status: res.status });
  } catch {
    return NextResponse.json({ message: 'Unable to check order status right now.' }, { status: 502 });
  }
}
