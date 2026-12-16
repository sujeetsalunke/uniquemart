<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\ProductCategory;
use App\Models\WebBanner;
use App\Models\WebCityPage;
use App\Models\WebClient;
use App\Models\WebFaq;
use App\Models\WebTestimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WebsiteContentSeeder extends Seeder
{
    /**
     * Seed baseline website CMS data and backfill category storefront flags idempotently.
     */
    public function run(): void
    {
        $company = Company::first();
        if (! $company) {
            return;
        }

        // 1. Backfill show_print_position = true on apparel & bag categories
        ProductCategory::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where(function ($q) {
                $q->where('show_fabric_spec', true)
                    ->orWhere('name', 'like', '%Bag%')
                    ->orWhere('name', 'like', '%Apparel%')
                    ->orWhere('name', 'like', '%T-Shirt%')
                    ->orWhere('name', 'like', '%Polo%')
                    ->orWhere('name', 'like', '%Jacket%')
                    ->orWhere('name', 'like', '%Uniform%');
            })
            ->update(['show_print_position' => true]);

        // 2. Ensure 'Website' exists in masters_lead_sources
        $hasWebsiteSource = DB::table('masters_lead_sources')
            ->where('company_id', $company->id)
            ->where('name', 'Website')
            ->exists();

        if (! $hasWebsiteSource) {
            DB::table('masters_lead_sources')->insert([
                'company_id' => $company->id,
                'name' => 'Website',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Seed Starter Hero Banners
        $banners = [
            [
                'title' => 'Custom Corporate Gifting & Branded Apparel at Scale',
                'subtitle' => 'Employee welcome kits, polo t-shirts, drinkware, and executive hampers with in-house logo branding and pan-India delivery.',
                'cta_text' => 'Explore Catalog',
                'cta_url' => '/categories',
                'image_path' => 'website/banners/banner-1.jpg',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Curated Employee Onboarding & Festival Hampers',
                'subtitle' => 'Flexible MOQ, transparent bulk tier pricing, and sample dispatch before mass production.',
                'cta_text' => 'View Welcome Kits',
                'cta_url' => '/occasions/welcome-kits',
                'image_path' => 'website/banners/banner-2.jpg',
                'sort_order' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($banners as $banner) {
            WebBanner::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $company->id, 'title' => $banner['title']],
                $banner
            );
        }

        // 4. Seed Starter FAQs
        $faqs = [
            [
                'category' => 'ordering',
                'question' => 'What is the Minimum Order Quantity (MOQ) for customized corporate gifts?',
                'answer' => 'MOQ varies by product category — typically 25 to 50 pieces for apparel and gift kits, and 50 to 100 pieces for pens and desk accessories.',
                'sort_order' => 1,
            ],
            [
                'category' => 'branding',
                'question' => 'Which logo branding options do you offer?',
                'answer' => 'We provide in-house Embroidery, Screen Printing, Laser Engraving, UV Printing, and Embossing depending on the product material.',
                'sort_order' => 2,
            ],
            [
                'category' => 'samples',
                'question' => 'Can we request a physical sample before placing a bulk order?',
                'answer' => 'Yes. You can toggle Request Sample on any product page or quote basket before confirming bulk production.',
                'sort_order' => 3,
            ],
            [
                'category' => 'delivery',
                'question' => 'Do you deliver pan-India and provide GST invoices?',
                'answer' => 'Yes, we ship across India (Pune, Mumbai, Bangalore, Delhi NCR, Hyderabad, and all major hubs) with 100% GST-compliant invoicing.',
                'sort_order' => 4,
            ],
        ];

        foreach ($faqs as $faq) {
            WebFaq::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $company->id, 'question' => $faq['question']],
                array_merge($faq, ['is_active' => true])
            );
        }

        // 5. Seed Starter City SEO Landing Pages
        $cities = [
            [
                'city_name' => 'Pune',
                'slug' => 'pune',
                'h1_title' => 'Corporate Gifts & Custom Apparel Supplier in Pune',
                'meta_title' => 'Corporate Gifts Supplier in Pune | Custom Logo & Bulk MOQ — Unique World',
                'meta_description' => 'Leading B2B corporate gifting, employee onboarding kits, and branded apparel supplier in Pune with in-house printing and fast dispatch.',
                'intro_html' => '<p>Serving IT parks in Hinjewadi, Kharadi, Magarpatta, and manufacturing hubs across Chakan and Pimpri-Chinchwad with customized corporate gifts and uniforms.</p>',
            ],
            [
                'city_name' => 'Mumbai',
                'slug' => 'mumbai',
                'h1_title' => 'Corporate Gifts & Branded Merchandise Supplier in Mumbai',
                'meta_title' => 'Corporate Gifts Supplier in Mumbai | Bulk Promotional Gifts — Unique World',
                'meta_description' => 'Bulk corporate gifts, executive hampers, and custom logo merchandise delivered across Mumbai, BKC, Andheri, and Navi Mumbai.',
                'intro_html' => '<p>Trusted corporate gifting partner for Mumbai enterprises, financial institutions, and event agencies with GST billing and reliable logistics.</p>',
            ],
            [
                'city_name' => 'Thane',
                'slug' => 'thane',
                'h1_title' => 'Corporate Gifts & Uniforms Supplier in Thane',
                'meta_title' => 'Corporate Gifts Supplier in Thane | Custom Gifting — Unique World',
                'meta_description' => 'Customized corporate gifts, branded t-shirts, bags, and festival hampers in Thane with bulk tier pricing.',
                'intro_html' => '<p>End-to-end corporate gifting and branded workwear solutions for companies and industrial estates across Thane.</p>',
            ],
        ];

        foreach ($cities as $city) {
            WebCityPage::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $company->id, 'slug' => $city['slug']],
                array_merge($city, ['is_active' => true])
            );
        }

        // 6. Seed Starter Testimonials
        $testimonials = [
            [
                'client_name' => 'Priya Kulkarni',
                'designation' => 'HR Manager',
                'company_name' => 'TechVista Systems Pvt Ltd',
                'quote' => 'Unique World delivered 350 customized onboarding welcome kits on schedule with crisp embroidery and premium packaging.',
                'rating' => 5,
                'sort_order' => 1,
            ],
            [
                'client_name' => 'Rohan Deshmukh',
                'designation' => 'Procurement Lead',
                'company_name' => 'Apex Precision Engineering',
                'quote' => 'Transparent bulk pricing, quick sample turnaround, and consistent quality across our annual corporate gifting orders.',
                'rating' => 5,
                'sort_order' => 2,
            ],
        ];

        foreach ($testimonials as $t) {
            WebTestimonial::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $company->id, 'client_name' => $t['client_name'], 'company_name' => $t['company_name']],
                array_merge($t, ['is_active' => true])
            );
        }

        // 7. Seed Starter Client Logos
        $clients = [
            ['name' => 'TechVista Systems', 'logo_path' => 'website/clients/client-techvista.png', 'sort_order' => 1],
            ['name' => 'Apex Engineering', 'logo_path' => 'website/clients/client-apex.png', 'sort_order' => 2],
            ['name' => 'FinBridge Capital', 'logo_path' => 'website/clients/client-finbridge.png', 'sort_order' => 3],
            ['name' => 'MedCore Pharma', 'logo_path' => 'website/clients/client-medcore.png', 'sort_order' => 4],
            ['name' => 'GreenGrid Energy', 'logo_path' => 'website/clients/client-greengrid.png', 'sort_order' => 5],
            ['name' => 'NovaCloud Solutions', 'logo_path' => 'website/clients/client-novacloud.png', 'sort_order' => 6],
        ];

        foreach ($clients as $client) {
            WebClient::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $company->id, 'name' => $client['name']],
                array_merge($client, ['is_active' => true])
            );
        }
    }
}
