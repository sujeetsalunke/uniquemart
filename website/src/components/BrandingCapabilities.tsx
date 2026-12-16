import Link from 'next/link';
import { Award, PackageCheck, Palette, Printer } from 'lucide-react';
import { buttonClasses } from './ui/Button';

const BRANDING_METHODS = [
  { name: 'Computerized Embroidery', desc: 'High-stitch logo embroidery for polos, jackets, caps & backpacks.', Icon: Award },
  { name: 'Fiber Laser Engraving', desc: 'Permanent precision etching on steel flasks, metal pens & plaques.', Icon: Printer },
  { name: 'UV Flatbed Printing', desc: 'Full-color raised branding on diaries, powerbanks & gift boxes.', Icon: Palette },
  { name: 'Custom Kit Packaging', desc: 'Die-cut foam inserts, magnetic rigid boxes & welcome sleeves.', Icon: PackageCheck },
];

const PROCUREMENT_STEPS = [
  { step: '01', title: 'Select Merchandise', detail: 'Choose products, variants & bulk quantity slabs (MOQ 25+).' },
  { step: '02', title: 'Upload Logo & Proof', detail: 'Share your artwork; receive a digital mockup within 24 hrs.' },
  { step: '03', title: 'Bulk Production & QC', detail: 'In-house branding with multi-point quality & stitch inspection.' },
  { step: '04', title: 'Pan-India GST Dispatch', detail: 'Tracked door-step delivery to offices or employee homes.' },
];

export function BrandingCapabilities() {
  return (
    <section className="bg-[#F8FAFC] border-y border-slate-200 py-14 sm:py-16">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        <div className="space-y-6">
          <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-200 pb-5">
            <div className="space-y-1">
              <p className="text-xs font-heading font-semibold uppercase tracking-widest text-[#0284C7]">In-House Production</p>
              <h2 className="font-heading text-2xl sm:text-3xl font-bold text-[#0F172A]">
                Custom Logo Branding &amp; Bulk Process
              </h2>
            </div>
            <Link href="/quote" className={buttonClasses('primary', 'sm')}>
              Request Sample &amp; Mockup
            </Link>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {BRANDING_METHODS.map(({ name, desc, Icon }) => (
              <div key={name} className="p-5 rounded-xl bg-white border border-slate-200 space-y-2.5">
                <div className="w-10 h-10 rounded-lg bg-[#F8FAFC] border border-slate-200 flex items-center justify-center text-[#0284C7]">
                  <Icon className="w-5 h-5" />
                </div>
                <h3 className="font-heading font-bold text-sm sm:text-base text-[#0F172A]">{name}</h3>
                <p className="text-xs text-slate-600 leading-relaxed">{desc}</p>
              </div>
            ))}
          </div>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-2">
          {PROCUREMENT_STEPS.map((item) => (
            <div key={item.step} className="p-5 rounded-xl bg-white border border-slate-200 space-y-1.5">
              <span className="text-xs font-heading font-bold text-[#16A34A]">STEP {item.step}</span>
              <p className="font-heading font-bold text-sm text-[#0F172A]">{item.title}</p>
              <p className="text-xs text-slate-600 leading-relaxed">{item.detail}</p>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}
