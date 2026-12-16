import type { Metadata } from 'next';
import Script from 'next/script';
import { Figtree, JetBrains_Mono } from 'next/font/google';
import './globals.css';
import { getBootstrapData } from '@/lib/crm-api';
import { QuoteBasketProvider } from '@/context/QuoteBasketContext';
import { Header } from '@/components/Header';
import { QuoteDrawer } from '@/components/QuoteDrawer';
import { Footer } from '@/components/Footer';
import { WhatsAppFloat } from '@/components/WhatsAppFloat';
import { UtmTracker } from '@/components/UtmTracker';
import { JsonLd } from '@/components/JsonLd';

const figtree = Figtree({
  subsets: ['latin'],
  weight: ['400', '500', '600', '700'],
  variable: '--font-figtree',
  display: 'swap',
});

const jetbrainsMono = JetBrains_Mono({
  subsets: ['latin'],
  weight: ['500', '600'],
  variable: '--font-jetbrains-mono',
  display: 'swap',
});

export const metadata: Metadata = {
  title: {
    default: 'Unique World | B2B Corporate Gifting & Custom Branded Apparel',
    template: '%s | Unique World',
  },
  description:
    'Pan-India B2B corporate gifting, custom logo apparel, employee joining kits, and festive hampers with 100% GST invoicing.',
  icons: {
    icon: '/images/unique-world-icon.png',
  },
};

export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  const bootstrap = await getBootstrapData();
  const gaId = process.env.NEXT_PUBLIC_GA_MEASUREMENT_ID;
  const siteUrl = (process.env.NEXT_PUBLIC_SITE_URL || 'https://uniqueworldmart.com').replace(/\/$/, '');

  const orgJsonLd = {
    '@context': 'https://schema.org',
    '@type': 'Organization',
    name: bootstrap.company?.name || 'Unique World',
    url: siteUrl,
    logo: `${siteUrl}/images/unique-world-logo.jpg`,
    contactPoint: bootstrap.company?.phone
      ? {
          '@type': 'ContactPoint',
          telephone: bootstrap.company.phone,
          contactType: 'sales',
          areaServed: 'IN',
        }
      : undefined,
  };

  return (
    <html lang="en" className={`${figtree.variable} ${jetbrainsMono.variable}`}>
      <body className="min-h-screen flex flex-col bg-white text-[#181A1C] antialiased">
        <JsonLd data={orgJsonLd} />
        <UtmTracker />
        {gaId && (
          <>
            <Script src={`https://www.googletagmanager.com/gtag/js?id=${gaId}`} strategy="afterInteractive" />
            <Script id="ga4-init" strategy="afterInteractive">
              {`window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','${gaId}');`}
            </Script>
          </>
        )}
        <QuoteBasketProvider>
          <Header company={bootstrap.company} categories={bootstrap.categories} budgetBands={bootstrap.budget_bands} />
          <main className="flex-1">{children}</main>
          <Footer company={bootstrap.company} categories={bootstrap.categories} />
          <QuoteDrawer />
          <WhatsAppFloat whatsapp={bootstrap.company?.whatsapp || bootstrap.company?.phone || null} />
        </QuoteBasketProvider>
      </body>
    </html>
  );
}
