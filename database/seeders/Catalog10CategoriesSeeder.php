<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class Catalog10CategoriesSeeder extends Seeder
{
    public function run(): void
    {
        $companyId = Company::query()->value('id') ?? 1;

        $tree = [
            [
                'name' => 'Apparels & Uniforms',
                'slug' => 'apparels-uniforms',
                'description' => 'Custom embroidered and printed corporate polo t-shirts, round neck tees, formal shirts, hoodies, jackets, and branded caps.',
                'default_uom' => 'PCS',
                'show_fabric_spec' => true,
                'variant_dimension_label' => 'Size',
                'default_hsn_code' => '6105',
                'default_gst_rate' => 12,
                'is_kit' => false,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'Polo T-Shirts', 'slug' => 'polo-t-shirts'],
                    ['name' => 'Round Neck T-Shirts', 'slug' => 'round-neck-t-shirts'],
                    ['name' => 'Corporate Formal Shirts', 'slug' => 'corporate-formal-shirts'],
                    ['name' => 'Hoodies & Sweatshirts', 'slug' => 'hoodies-sweatshirts'],
                    ['name' => 'Corporate Jackets', 'slug' => 'corporate-jackets'],
                    ['name' => 'Caps & Headwear', 'slug' => 'caps-headwear'],
                ],
            ],
            [
                'name' => 'Drinkware & Flasks',
                'slug' => 'drinkware-flasks',
                'description' => 'Laser-engraved and UV-printed vacuum flasks, thermosteel bottles, travel mugs, copper bottles, and sports sippers.',
                'default_uom' => 'PCS',
                'show_fabric_spec' => false,
                'variant_dimension_label' => 'Capacity',
                'default_hsn_code' => '9617',
                'default_gst_rate' => 18,
                'is_kit' => false,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'Vacuum Flasks & Thermosteel', 'slug' => 'vacuum-flasks-thermosteel'],
                    ['name' => 'Ceramic & Travel Mugs', 'slug' => 'ceramic-travel-mugs'],
                    ['name' => 'Sports Sippers', 'slug' => 'sports-sippers'],
                    ['name' => 'Copper Bottles', 'slug' => 'copper-bottles'],
                    ['name' => 'Gift Tumblers', 'slug' => 'gift-tumblers'],
                ],
            ],
            [
                'name' => 'Corporate Bags & Travel',
                'slug' => 'corporate-bags-travel',
                'description' => 'Branded laptop backpacks, anti-theft office bags, eco jute & canvas totes, duffle bags, and padded laptop sleeves.',
                'default_uom' => 'PCS',
                'show_fabric_spec' => true,
                'variant_dimension_label' => 'Capacity',
                'default_hsn_code' => '4202',
                'default_gst_rate' => 18,
                'is_kit' => false,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'Laptop Backpacks', 'slug' => 'laptop-backpacks'],
                    ['name' => 'Eco Jute & Tote Bags', 'slug' => 'eco-jute-tote-bags'],
                    ['name' => 'Duffle & Travel Bags', 'slug' => 'duffle-travel-bags'],
                    ['name' => 'Laptop Sleeves & Folios', 'slug' => 'laptop-sleeves-folios'],
                    ['name' => 'Messenger Bags', 'slug' => 'messenger-bags'],
                ],
            ],
            [
                'name' => 'Office Stationery & Writing',
                'slug' => 'office-stationery-writing',
                'description' => 'Debossed executive diaries, engraved Parker & metal pens, mass gifting promotional pens, desk organizers, and sticky note cubes.',
                'default_uom' => 'PCS',
                'show_fabric_spec' => false,
                'variant_dimension_label' => 'Format',
                'default_hsn_code' => '4820',
                'default_gst_rate' => 12,
                'is_kit' => false,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'Executive Diaries & Notebooks', 'slug' => 'executive-diaries-notebooks'],
                    ['name' => 'Metal & Premium Pens', 'slug' => 'metal-premium-pens'],
                    ['name' => 'Mass Gifting Plastic Pens', 'slug' => 'mass-gifting-plastic-pens'],
                    ['name' => 'Desk Organizers', 'slug' => 'desk-organizers'],
                    ['name' => 'Sticky Notes & Cubes', 'slug' => 'sticky-notes-cubes'],
                ],
            ],
            [
                'name' => 'Tech & Electronics',
                'slug' => 'tech-electronics',
                'description' => 'Logo-branded MagSafe power banks, wireless earbuds, Bluetooth speakers, custom pendrives, and wireless charging pads.',
                'default_uom' => 'PCS',
                'show_fabric_spec' => false,
                'variant_dimension_label' => 'Capacity',
                'default_hsn_code' => '8507',
                'default_gst_rate' => 18,
                'is_kit' => false,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'Power Banks', 'slug' => 'power-banks'],
                    ['name' => 'Wireless Earbuds & Speakers', 'slug' => 'wireless-earbuds-speakers'],
                    ['name' => 'Pendrives & USB Hubs', 'slug' => 'pendrives-usb-hubs'],
                    ['name' => 'Wireless Chargers & Docks', 'slug' => 'wireless-chargers-docks'],
                    ['name' => 'Smart Gadgets', 'slug' => 'smart-gadgets'],
                ],
            ],
            [
                'name' => 'Employee Joining & Gift Sets',
                'slug' => 'employee-joining-gift-sets',
                'description' => 'Curated Day-1 new joinee welcome boxes, 3-in-1 and 4-in-1 executive gift sets, and leatherette onboarding kits.',
                'default_uom' => 'SET',
                'show_fabric_spec' => false,
                'variant_dimension_label' => 'Edition',
                'default_hsn_code' => '4202',
                'default_gst_rate' => 18,
                'is_kit' => true,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'New Joinee Welcome Kits', 'slug' => 'new-joinee-welcome-kits'],
                    ['name' => '3-in-1 Executive Gift Sets', 'slug' => '3-in-1-executive-gift-sets'],
                    ['name' => '4-in-1 & 5-in-1 Gift Sets', 'slug' => '4-in-1-5-in-1-gift-sets'],
                    ['name' => 'Leatherette Gift Sets', 'slug' => 'leatherette-gift-sets'],
                ],
            ],
            [
                'name' => 'Festive & Occasion Hampers',
                'slug' => 'festive-occasion-hampers',
                'description' => 'Luxury Diwali gift hampers, gourmet dry fruit boxes, New Year corporate kits, and milestone appreciation boxes.',
                'default_uom' => 'BOX',
                'show_fabric_spec' => false,
                'variant_dimension_label' => 'Pack Size',
                'default_hsn_code' => '2106',
                'default_gst_rate' => 18,
                'is_kit' => true,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'Diwali Gift Hampers', 'slug' => 'diwali-gift-hampers'],
                    ['name' => 'New Year & Anniversary Kits', 'slug' => 'new-year-anniversary-kits'],
                    ['name' => 'Gourmet & Dry Fruit Boxes', 'slug' => 'gourmet-dry-fruit-boxes'],
                    ['name' => "Women's Day & Appreciation Gifts", 'slug' => 'womens-day-appreciation-gifts'],
                ],
            ],
            [
                'name' => 'Eco-Friendly & Sustainable',
                'slug' => 'eco-friendly-sustainable',
                'description' => 'Bamboo flasks, cork diaries, seed paper stationery, wheat straw lunch boxes, and recycled PET felt corporate bags.',
                'default_uom' => 'PCS',
                'show_fabric_spec' => false,
                'variant_dimension_label' => 'Format',
                'default_hsn_code' => '4820',
                'default_gst_rate' => 12,
                'is_kit' => false,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'Seed Paper & Bamboo Stationery', 'slug' => 'seed-paper-bamboo-stationery'],
                    ['name' => 'Cork & Recycled Products', 'slug' => 'cork-recycled-products'],
                    ['name' => 'Sustainable Welcome Kits', 'slug' => 'sustainable-welcome-kits'],
                    ['name' => 'Wheat Straw Drinkware', 'slug' => 'wheat-straw-drinkware'],
                ],
            ],
            [
                'name' => 'Awards, Trophies & Clocks',
                'slug' => 'awards-trophies-clocks',
                'description' => 'Laser-etched crystal trophies, walnut wood & brass plaques, Titan executive desk clocks, and acrylic milestone mementos.',
                'default_uom' => 'PCS',
                'show_fabric_spec' => false,
                'variant_dimension_label' => 'Size',
                'default_hsn_code' => '8306',
                'default_gst_rate' => 18,
                'is_kit' => false,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'Crystal Trophies', 'slug' => 'crystal-trophies'],
                    ['name' => 'Wooden & Metal Plaques', 'slug' => 'wooden-metal-plaques'],
                    ['name' => 'Desk & Wall Clocks', 'slug' => 'desk-wall-clocks'],
                    ['name' => 'Acrylic Mementos', 'slug' => 'acrylic-mementos'],
                ],
            ],
            [
                'name' => 'Promotional & Utility Gifts',
                'slug' => 'promotional-utility-gifts',
                'description' => 'High-recall corporate keychains, windproof branded umbrellas, satin sublimation lanyards, and travel utility kits.',
                'default_uom' => 'PCS',
                'show_fabric_spec' => false,
                'variant_dimension_label' => 'Size',
                'default_hsn_code' => '6601',
                'default_gst_rate' => 18,
                'is_kit' => false,
                'is_customizable' => true,
                'show_print_position' => true,
                'is_featured' => true,
                'children' => [
                    ['name' => 'Metal & Leather Keychains', 'slug' => 'metal-leather-keychains'],
                    ['name' => 'Umbrellas & Rainwear', 'slug' => 'umbrellas-rainwear'],
                    ['name' => 'Lanyards & ID Badges', 'slug' => 'lanyards-id-badges'],
                    ['name' => 'Car & Travel Utilities', 'slug' => 'car-travel-utilities'],
                ],
            ],
        ];

        foreach ($tree as $idx => $catData) {
            $children = $catData['children'];
            unset($catData['children']);

            $parent = ProductCategory::withoutGlobalScopes()->updateOrCreate(
                [
                    'company_id' => $companyId,
                    'slug' => $catData['slug'],
                ],
                array_merge($catData, [
                    'parent_id' => null,
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                    'meta_title' => "{$catData['name']} | Custom Corporate Gifting — Unique World",
                    'meta_description' => $catData['description'],
                ])
            );

            foreach ($children as $cIdx => $childData) {
                ProductCategory::withoutGlobalScopes()->updateOrCreate(
                    [
                        'company_id' => $companyId,
                        'slug' => $childData['slug'],
                    ],
                    [
                        'parent_id' => $parent->id,
                        'name' => $childData['name'],
                        'description' => "{$childData['name']} with custom corporate logo branding and pan-India bulk delivery.",
                        'default_uom' => $catData['default_uom'],
                        'show_fabric_spec' => $catData['show_fabric_spec'],
                        'variant_dimension_label' => $catData['variant_dimension_label'],
                        'default_hsn_code' => $catData['default_hsn_code'],
                        'default_gst_rate' => $catData['default_gst_rate'],
                        'is_kit' => $catData['is_kit'],
                        'is_customizable' => true,
                        'show_print_position' => true,
                        'is_featured' => false,
                        'is_active' => true,
                        'sort_order' => $cIdx + 1,
                        'meta_title' => "{$childData['name']} | {$catData['name']} — Unique World",
                    ]
                );
            }
        }
    }
}
