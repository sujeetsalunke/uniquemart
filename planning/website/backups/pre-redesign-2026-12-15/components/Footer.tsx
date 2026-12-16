import Link from 'next/link';
import Image from 'next/image';
import type { CompanyProfile, ProductCategoryItem } from '@/types/crm';
import { UniqueStripe } from './UniqueStripe';

interface FooterProps {
  company: CompanyProfile | null;
  categories: ProductCategoryItem[];
}

export function Footer({ company, categories }: FooterProps) {
  const brandName = company?.name || 'Unique World';
  const phone = company?.phone || '+91 98765 43210';
  const email = company?.email || 'sales@uniqueworldstore.in';
  const rawAddress = company?.address || '';
  const cityStatePin = [company?.city, company?.state, company?.pincode].filter(Boolean).join(', ');
  const address = rawAddress
    ? (company?.city && rawAddress.toLowerCase().includes(company.city.toLowerCase()) ? rawAddress : [rawAddress, cityStatePin].filter(Boolean).join(', '))
    : (cityStatePin || 'Pune, Maharashtra, India');

  const cities = [
    { name: 'Pune', slug: 'pune' },
    { name: 'Mumbai', slug: 'mumbai' },
    { name: 'Bengaluru', slug: 'bengaluru' },
    { name: 'Delhi NCR', slug: 'delhi-ncr' },
    { name: 'Hyderabad', slug: 'hyderabad' },
  ];

  return (
    <footer className="bg-slate-950 text-slate-300 mt-16">
      <UniqueStripe />
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
        <div className="space-y-3">
          <Image
            src="/images/unique-world-logo.jpg"
            alt={brandName}
            width={150}
            height={44}
            className="h-10 w-auto object-contain rounded-lg bg-white p-1"
          />
          <p className="text-xs text-slate-400 leading-relaxed">
            {company?.tagline || 'Custom Corporate Gifting, Employee Welcome Kits & Branded Apparel delivered Pan-India with 100% GST invoicing.'}
          </p>
          <div className="text-xs space-y-1 pt-1">
            <p><strong className="text-white">Phone:</strong> {phone}</p>
            <p><strong className="text-white">Email:</strong> {email}</p>
            <p className="text-slate-400">{address}</p>
          </div>
        </div>

        <div>
          <h3 className="font-heading font-bold text-white text-sm mb-3">Categories</h3>
          <ul className="space-y-2 text-xs">
            <li><Link href="/products" className="hover:text-white transition-colors">All Products</Link></li>
            {categories.slice(0, 6).map((cat) => (
              <li key={cat.id}>
                <Link href={`/categories/${cat.slug}`} className="hover:text-white transition-colors">
                  {cat.name}
                </Link>
              </li>
            ))}
          </ul>
        </div>

        <div>
          <h3 className="font-heading font-bold text-white text-sm mb-3">Quick Links</h3>
          <ul className="space-y-2 text-xs">
            <li><Link href="/quote" className="hover:text-white transition-colors">Request Bulk Quote</Link></li>
            <li><Link href="/track-order" className="hover:text-white transition-colors">Track Your Order</Link></li>
            <li><Link href="/catalogs" className="hover:text-white transition-colors">Download E-Catalogs</Link></li>
            <li><Link href="/faq" className="hover:text-white transition-colors">FAQs</Link></li>
            <li><Link href="/blog" className="hover:text-white transition-colors">Gifting Insights Blog</Link></li>
            <li><Link href="/about" className="hover:text-white transition-colors">About Us</Link></li>
            <li><Link href="/contact" className="hover:text-white transition-colors">Contact Us</Link></li>
          </ul>
        </div>

        <div>
          <h3 className="font-heading font-bold text-white text-sm mb-3">Corporate Gifting Cities</h3>
          <ul className="space-y-2 text-xs">
            {cities.map((c) => (
              <li key={c.slug}>
                <Link href={`/corporate-gifts/${c.slug}`} className="hover:text-white transition-colors">
                  Corporate Gifts in {c.name}
                </Link>
              </li>
            ))}
          </ul>
          <div className="pt-4 mt-4 border-t border-slate-800 space-y-1.5 text-[11px] text-slate-400">
            <Link href="/privacy-policy" className="block hover:text-white">Privacy Policy</Link>
            <Link href="/terms" className="block hover:text-white">Terms &amp; Conditions</Link>
          </div>
        </div>
      </div>

      <div className="border-t border-slate-900 py-4 text-center text-[11px] text-slate-500">
        © {new Date().getFullYear()} {brandName}. All rights reserved.
      </div>
    </footer>
  );
}
