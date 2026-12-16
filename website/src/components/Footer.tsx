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
    <footer className="bg-white text-[#5D5E61] border-t border-[#E2E4E7] mt-16">
      <UniqueStripe />
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
        <div className="space-y-3">
          <Image
            src="/images/unique-world-logo.jpg"
            alt={brandName}
            width={150}
            height={44}
            loading="eager"
            className="h-10 w-auto object-contain rounded-lg"
          />
          <p className="text-[13px] text-[#66686D] leading-relaxed">
            {company?.tagline || 'Custom Corporate Gifting, Employee Welcome Kits & Branded Apparel delivered Pan-India with 100% GST invoicing.'}
          </p>
          <div className="text-[13px] space-y-1.5 pt-1 text-[#5D5E61]">
            <p><strong className="text-[#181A1C]">Phone:</strong> {phone}</p>
            <p><strong className="text-[#181A1C]">Email:</strong> {email}</p>
            <p className="text-[#66686D]">{address}</p>
          </div>
        </div>

        <div>
          <h3 className="font-heading font-bold text-[#181A1C] text-[15px] mb-3">Categories</h3>
          <ul className="space-y-2 text-[13px]">
            <li><Link href="/products" className="hover:text-[#D32027] transition-colors">All Products</Link></li>
            {categories.slice(0, 6).map((cat) => (
              <li key={cat.id}>
                <Link href={`/categories/${cat.slug}`} className="hover:text-[#D32027] transition-colors">
                  {cat.name}
                </Link>
              </li>
            ))}
          </ul>
        </div>

        <div>
          <h3 className="font-heading font-bold text-[#181A1C] text-[15px] mb-3">Quick Links</h3>
          <ul className="space-y-2 text-[13px]">
            <li><Link href="/quote" className="hover:text-[#D32027] transition-colors">Request Bulk Quote</Link></li>
            <li><Link href="/bulk-branding" className="hover:text-[#D32027] transition-colors">Bulk &amp; Branding</Link></li>
            <li><Link href="/track-order" className="hover:text-[#D32027] transition-colors">Track Your Order</Link></li>
            <li><Link href="/catalogs" className="hover:text-[#D32027] transition-colors">Download E-Catalogs</Link></li>
            <li><Link href="/faq" className="hover:text-[#D32027] transition-colors">FAQs</Link></li>
            <li><Link href="/blog" className="hover:text-[#D32027] transition-colors">Gifting Insights Blog</Link></li>
            <li><Link href="/about" className="hover:text-[#D32027] transition-colors">About Us</Link></li>
            <li><Link href="/contact" className="hover:text-[#D32027] transition-colors">Contact Us</Link></li>
          </ul>
        </div>

        <div>
          <h3 className="font-heading font-bold text-[#181A1C] text-[15px] mb-3">Corporate Gifting Cities</h3>
          <ul className="space-y-2 text-[13px]">
            {cities.map((c) => (
              <li key={c.slug}>
                <Link href={`/corporate-gifts/${c.slug}`} className="hover:text-[#D32027] transition-colors">
                  Corporate Gifts in {c.name}
                </Link>
              </li>
            ))}
          </ul>
          <div className="pt-4 mt-4 border-t border-[#E2E4E7] space-y-1.5 text-xs text-[#66686D]">
            <Link href="/privacy-policy" className="block hover:text-[#181A1C]">Privacy Policy</Link>
            <Link href="/terms" className="block hover:text-[#181A1C]">Terms &amp; Conditions</Link>
          </div>
        </div>
      </div>

      <div className="border-t border-[#E2E4E7] py-4 text-center text-xs text-[#66686D]">
        © {new Date().getFullYear()} {brandName}. All rights reserved.
      </div>
    </footer>
  );
}
