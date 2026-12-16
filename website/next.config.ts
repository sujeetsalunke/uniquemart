import type { NextConfig } from 'next';
import path from 'node:path';

const crmMediaUrl = process.env.NEXT_PUBLIC_CRM_MEDIA_URL || 'http://127.0.0.1:8000';
let crmHostname = '127.0.0.1';
try {
  crmHostname = new URL(crmMediaUrl).hostname;
} catch {
  crmHostname = '127.0.0.1';
}

const nextConfig: NextConfig = {
  outputFileTracingRoot: path.join(__dirname),
  images: {
    unoptimized: true,
    remotePatterns: [
      {
        protocol: 'https',
        hostname: 'uniqueworldstore.in',
        pathname: '/storage/**',
      },
      {
        protocol: 'http',
        hostname: crmHostname,
        pathname: '/storage/**',
      },
    ],
  },
  async rewrites() {
    return [
      {
        source: '/corporate-gifts-supplier-in-:city',
        destination: '/corporate-gifts/:city',
      },
    ];
  },
  async headers() {
    return [
      {
        source: '/(.*)',
        headers: [
          { key: 'X-Frame-Options', value: 'SAMEORIGIN' },
          { key: 'X-Content-Type-Options', value: 'nosniff' },
          { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
          { key: 'Permissions-Policy', value: 'camera=(), microphone=(), geolocation=()' },
        ],
      },
    ];
  },
};

export default nextConfig;
