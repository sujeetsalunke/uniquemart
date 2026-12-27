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
        hostname: 'uniqueworld.co.in',
        pathname: '/storage/**',
      },
      {
        protocol: 'https',
        hostname: 'uniqueworldmart.com',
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
          {
            key: 'Content-Security-Policy',
            value:
              "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https://uniqueworld.co.in https://uniqueworldmart.com http://127.0.0.1:8000 http://localhost:8000; font-src 'self' data:; connect-src 'self' https://uniqueworld.co.in https://uniqueworldmart.com http://127.0.0.1:8000 http://localhost:8000; frame-ancestors 'self';",
          },
        ],
      },
    ];
  },
};

export default nextConfig;
