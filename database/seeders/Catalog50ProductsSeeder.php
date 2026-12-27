<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Fabric;
use App\Models\Product;
use App\Models\ProductBulkPricing;
use App\Models\ProductCategory;
use App\Models\ProductMedia;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class Catalog50ProductsSeeder extends Seeder
{
    public function run(): void
    {
        $companyId = Company::query()->value('id') ?? 1;

        $cats = ProductCategory::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('id', 'slug')
            ->all();

        $brands = Brand::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->pluck('id', 'slug')
            ->all();

        $defaultFabricId = Fabric::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->value('id');

        $products = [
            // 1. APPARELS & UNIFORMS
            [
                'cat' => 'polo-t-shirts', 'brand' => 'unique-world', 'sku' => 'UW-APP-001',
                'name' => 'Classic 240 GSM Cotton Pique Polo T-Shirt', 'price' => 349, 'cost' => 230, 'moq' => 25, 'uom' => 'PCS',
                'hsn' => '6105', 'gst' => 12, 'featured' => true, 'bestseller' => true, 'fabric' => $defaultFabricId,
                'colors' => ['Navy Blue', 'Crimson Red', 'Jet Black'], 'sizes' => ['S', 'M', 'L', 'XL', 'XXL'],
                'occasions' => ['Joining Kit', 'Conference & Events'],
                'desc' => 'Bio-washed 240 GSM combed cotton pique corporate polo with contrast collar tipping, 3-button placket, and crisp left-chest embroidery support.',
                'specs' => ['Fabric' => '240 GSM Combed Cotton Pique', 'Fit' => 'Regular Corporate Fit', 'Branding' => 'Embroidery / DTF / Screen Print'],
                'img' => 'categories/banners/cat-apparel.jpg',
            ],
            [
                'cat' => 'round-neck-t-shirts', 'brand' => 'unique-world', 'sku' => 'UW-APP-002',
                'name' => 'Dry-Fit 180 GSM Event Round Neck T-Shirt', 'price' => 219, 'cost' => 140, 'moq' => 50, 'uom' => 'PCS',
                'hsn' => '6109', 'gst' => 12, 'featured' => true, 'bestseller' => false, 'fabric' => $defaultFabricId,
                'colors' => ['Royal Blue', 'Jet Black', 'Pure White'], 'sizes' => ['S', 'M', 'L', 'XL', 'XXL'],
                'occasions' => ['Conference & Events', 'Annual Day'],
                'desc' => 'Breathable moisture-wicking micro-polyester round neck tee ideal for marathons, offsites, hackathons, and mass promotional events.',
                'specs' => ['Fabric' => '180 GSM Dry-Fit Micro Poly', 'Neck' => 'Ribbed Crew Neck', 'Branding' => 'Sublimation / Screen Print / DTF'],
                'img' => 'categories/banners/cat-apparel.jpg',
            ],
            [
                'cat' => 'corporate-formal-shirts', 'brand' => 'unique-world', 'sku' => 'UW-APP-003',
                'name' => 'Executive Oxford Cotton Formal Shirt', 'price' => 649, 'cost' => 450, 'moq' => 20, 'uom' => 'PCS',
                'hsn' => '6205', 'gst' => 12, 'featured' => false, 'bestseller' => true, 'fabric' => $defaultFabricId,
                'colors' => ['Pure White', 'Sky Blue', 'Navy Blue'], 'sizes' => ['M', 'L', 'XL', 'XXL'],
                'occasions' => ['Joining Kit', 'Annual Day'],
                'desc' => 'Wrinkle-resistant 100% cotton Oxford formal uniform shirt with tailored cuffs and discreet pocket embroidery.',
                'specs' => ['Fabric' => '100% Cotton Oxford Weave', 'Finish' => 'Easy-Care Anti-Wrinkle', 'Branding' => 'Fine Thread Embroidery'],
                'img' => 'categories/banners/cat-apparel.jpg',
            ],
            [
                'cat' => 'hoodies-sweatshirts', 'brand' => 'unique-world', 'sku' => 'UW-APP-004',
                'name' => '320 GSM Fleece Corporate Zipper Hoodie', 'price' => 799, 'cost' => 540, 'moq' => 20, 'uom' => 'PCS',
                'hsn' => '6110', 'gst' => 12, 'featured' => true, 'bestseller' => true, 'fabric' => $defaultFabricId,
                'colors' => ['Charcoal Grey', 'Navy Blue', 'Jet Black'], 'sizes' => ['S', 'M', 'L', 'XL', 'XXL'],
                'occasions' => ['Joining Kit', 'Work From Home'],
                'desc' => 'Heavyweight brushed fleece winter corporate hoodie with YKK front zip, kangaroo pockets, and bold chest/back branding.',
                'specs' => ['Fabric' => '320 GSM Cotton-Poly Fleece', 'Zipper' => 'Heavy-Duty Metal Zipper', 'Branding' => 'Embroidery / High-Density DTF'],
                'img' => 'categories/banners/cat-apparel.jpg',
            ],
            [
                'cat' => 'caps-headwear', 'brand' => 'unique-world', 'sku' => 'UW-APP-005',
                'name' => '6-Panel Brushed Cotton Corporate Cap', 'price' => 129, 'cost' => 75, 'moq' => 50, 'uom' => 'PCS',
                'hsn' => '6505', 'gst' => 12, 'featured' => false, 'bestseller' => false, 'fabric' => $defaultFabricId,
                'colors' => ['Navy Blue', 'Jet Black', 'Crimson Red'], 'sizes' => ['Free Size'],
                'occasions' => ['Conference & Events', 'Annual Day'],
                'desc' => 'Structured 6-panel heavy brushed cotton cap with brass buckle strap and 3D puff or flat front embroidery.',
                'specs' => ['Material' => 'Heavy Brushed Cotton Twill', 'Closure' => 'Adjustable Brass Buckle', 'Branding' => '3D Embroidery / Patch'],
                'img' => 'categories/banners/cat-apparel.jpg',
            ],

            // 2. DRINKWARE & FLASKS
            [
                'cat' => 'vacuum-flasks-thermosteel', 'brand' => 'milton', 'sku' => 'UW-DRK-001',
                'name' => 'Milton Thermosteel 500ml Vacuum Flask', 'price' => 549, 'cost' => 380, 'moq' => 25, 'uom' => 'PCS',
                'hsn' => '9617', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Navy Blue', 'Jet Black', 'Silver'], 'sizes' => ['500ml'],
                'occasions' => ['Joining Kit', 'Client Appreciation'],
                'desc' => 'Double-wall 304 grade stainless steel vacuum flask keeping beverages hot or cold for 24 hours with precision laser engraving.',
                'specs' => ['Capacity' => '500 ml', 'Material' => 'SS 304 Food-Grade Steel', 'Branding' => '360° Laser Engraving / UV Print'],
                'img' => 'categories/banners/cat-drinkware.jpg',
            ],
            [
                'cat' => 'ceramic-travel-mugs', 'brand' => 'cello', 'sku' => 'UW-DRK-002',
                'name' => 'Matte Insulated Coffee Travel Mug 380ml', 'price' => 399, 'cost' => 260, 'moq' => 25, 'uom' => 'PCS',
                'hsn' => '9617', 'gst' => 18, 'featured' => true, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Jet Black', 'Pure White', 'Forest Green'], 'sizes' => ['380ml'],
                'occasions' => ['Work From Home', 'Joining Kit'],
                'desc' => 'Spill-proof flip-lid insulated desk & commute coffee mug with powder-coated matte body for permanent laser-etched logos.',
                'specs' => ['Capacity' => '380 ml', 'Lid' => 'Leak-Proof Silicone Seal', 'Branding' => 'Laser Engraving / Screen Print'],
                'img' => 'categories/banners/cat-drinkware.jpg',
            ],
            [
                'cat' => 'copper-bottles', 'brand' => 'borosil', 'sku' => 'UW-DRK-003',
                'name' => 'Pure Hammered Copper Wellness Bottle 1L', 'price' => 699, 'cost' => 480, 'moq' => 20, 'uom' => 'PCS',
                'hsn' => '7418', 'gst' => 18, 'featured' => false, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Copper', 'Rose Gold'], 'sizes' => ['1000ml'],
                'occasions' => ['Diwali & Festive', 'Client Appreciation'],
                'desc' => '99.9% pure Ayurvedic copper bottle with leak-proof cap and lacquer-coated tarnish protection in an individual gift box.',
                'specs' => ['Capacity' => '1000 ml', 'Purity' => '99.9% Pure Copper', 'Branding' => 'Laser Engraving / Box Sleeve'],
                'img' => 'categories/banners/cat-drinkware.jpg',
            ],
            [
                'cat' => 'vacuum-flasks-thermosteel', 'brand' => 'unique-world', 'sku' => 'UW-DRK-004',
                'name' => 'LED Temperature Display Smart Vacuum Flask', 'price' => 429, 'cost' => 280, 'moq' => 30, 'uom' => 'PCS',
                'hsn' => '9617', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Jet Black', 'Navy Blue', 'Crimson Red'], 'sizes' => ['500ml'],
                'occasions' => ['Joining Kit', 'Conference & Events'],
                'desc' => 'Touch-cap digital LED temperature readout vacuum bottle with removable tea infuser strainer.',
                'specs' => ['Capacity' => '500 ml', 'Display' => 'Waterproof LED Touch Cap', 'Branding' => 'Laser Engraving / UV'],
                'img' => 'categories/banners/cat-drinkware.jpg',
            ],
            [
                'cat' => 'sports-sippers', 'brand' => 'milton', 'sku' => 'UW-DRK-005',
                'name' => 'Single-Wall Aluminium Sports Sipper 750ml', 'price' => 249, 'cost' => 155, 'moq' => 50, 'uom' => 'PCS',
                'hsn' => '7615', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Royal Blue', 'Crimson Red', 'Silver'], 'sizes' => ['750ml'],
                'occasions' => ['Conference & Events', 'Annual Day'],
                'desc' => 'Lightweight carabiner-clip aluminium sports sipper designed for corporate marathons, wellness drives, and outdoor events.',
                'specs' => ['Capacity' => '750 ml', 'Material' => 'BPA-Free Aluminium', 'Branding' => 'Sublimation / Screen Print'],
                'img' => 'categories/banners/cat-drinkware.jpg',
            ],

            // 3. CORPORATE BAGS & TRAVEL
            [
                'cat' => 'laptop-backpacks', 'brand' => 'wildcraft', 'sku' => 'UW-BAG-001',
                'name' => 'Wildcraft 28L Anti-Theft Executive Laptop Backpack', 'price' => 1199, 'cost' => 860, 'moq' => 15, 'uom' => 'PCS',
                'hsn' => '4202', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => $defaultFabricId,
                'colors' => ['Jet Black', 'Charcoal Grey', 'Navy Blue'], 'sizes' => ['15.6 Inch'],
                'occasions' => ['Joining Kit', 'Client Appreciation'],
                'desc' => 'Water-repellent ballistic nylon backpack with padded 15.6" laptop sleeve, hidden rear zip pocket, and USB charging port.',
                'specs' => ['Capacity' => '28 Litres', 'Laptop Fit' => 'Up to 15.6 Inch', 'Branding' => 'Metal Plate / Embroidery / DTF'],
                'img' => 'categories/banners/cat-bags.jpg',
            ],
            [
                'cat' => 'laptop-backpacks', 'brand' => 'american-tourister', 'sku' => 'UW-BAG-002',
                'name' => 'American Tourister Urban Work Backpack', 'price' => 1499, 'cost' => 1090, 'moq' => 15, 'uom' => 'PCS',
                'hsn' => '4202', 'gst' => 18, 'featured' => true, 'bestseller' => false, 'fabric' => $defaultFabricId,
                'colors' => ['Navy Blue', 'Jet Black'], 'sizes' => ['15.6 Inch'],
                'occasions' => ['Joining Kit', 'Annual Day'],
                'desc' => 'Ergonomic air-mesh back panel corporate backpack with 3 spacious compartments and trolley pass-through strap.',
                'specs' => ['Capacity' => '30 Litres', 'Warranty' => '1 Year Brand Warranty', 'Branding' => 'Custom Metal Badge / Embroidery'],
                'img' => 'categories/banners/cat-bags.jpg',
            ],
            [
                'cat' => 'eco-jute-tote-bags', 'brand' => 'unique-world', 'sku' => 'UW-BAG-003',
                'name' => 'Heavyweight Cotton Canvas & Jute Conference Tote', 'price' => 189, 'cost' => 115, 'moq' => 50, 'uom' => 'PCS',
                'hsn' => '4202', 'gst' => 18, 'featured' => false, 'bestseller' => true, 'fabric' => $defaultFabricId,
                'colors' => ['Natural Beige', 'Navy Blue', 'Jet Black'], 'sizes' => ['Standard'],
                'occasions' => ['Conference & Events', 'Work From Home'],
                'desc' => '12 oz laminated canvas and jute gusset tote bag with reinforced cotton webbing handles for seminars and trade shows.',
                'specs' => ['Material' => '12 oz Canvas + Jute Base', 'Dimensions' => '15 x 13 x 4 Inches', 'Branding' => 'Full-Color Screen / DTF Print'],
                'img' => 'categories/banners/cat-bags.jpg',
            ],
            [
                'cat' => 'duffle-travel-bags', 'brand' => 'samsonite', 'sku' => 'UW-BAG-004',
                'name' => 'Executive Weekender Cabin Duffle Bag', 'price' => 1699, 'cost' => 1220, 'moq' => 15, 'uom' => 'PCS',
                'hsn' => '4202', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => $defaultFabricId,
                'colors' => ['Jet Black', 'Charcoal Grey'], 'sizes' => ['40L'],
                'occasions' => ['Client Appreciation', 'Annual Day'],
                'desc' => 'Cabin-sized executive duffle with dedicated shoe compartment, detachable shoulder strap, and PU leather trim.',
                'specs' => ['Capacity' => '40 Litres', 'Material' => '1680D Ballistic Polyester', 'Branding' => 'Debossed PU Patch / Embroidery'],
                'img' => 'categories/banners/cat-bags.jpg',
            ],
            [
                'cat' => 'laptop-sleeves-folios', 'brand' => 'unique-world', 'sku' => 'UW-BAG-005',
                'name' => 'Vegan Leatherette Padded Laptop Sleeve 15.6"', 'price' => 449, 'cost' => 290, 'moq' => 25, 'uom' => 'PCS',
                'hsn' => '4202', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => $defaultFabricId,
                'colors' => ['Tan Brown', 'Jet Black', 'Navy Blue'], 'sizes' => ['15.6 Inch'],
                'occasions' => ['Joining Kit', 'Work From Home'],
                'desc' => 'Slim shock-absorbing microfiber-lined laptop folio with front accessory pocket and blind-debossed company logo.',
                'specs' => ['Material' => 'Premium PU Leatherette', 'Lining' => 'Soft Velvet Microfiber', 'Branding' => 'Blind Debossing / Foil Stamp'],
                'img' => 'categories/banners/cat-bags.jpg',
            ],

            // 4. OFFICE STATIONERY & WRITING
            [
                'cat' => 'executive-diaries-notebooks', 'brand' => 'unique-world', 'sku' => 'UW-STN-001',
                'name' => 'A5 Hardbound Leatherette Executive Diary', 'price' => 249, 'cost' => 155, 'moq' => 50, 'uom' => 'PCS',
                'hsn' => '4820', 'gst' => 12, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Jet Black', 'Navy Blue', 'Tan Brown'], 'sizes' => ['A5'],
                'occasions' => ['Joining Kit', 'Conference & Events'],
                'desc' => '192 ruled 80 GSM natural-shade pages with magnetic flap closure, ribbon bookmark, and crisp UV or blind debossed logo.',
                'specs' => ['Size' => 'A5 (148 x 210 mm)', 'Pages' => '192 Pages, 80 GSM', 'Branding' => 'Blind Deboss / Metal Plate / UV'],
                'img' => 'categories/banners/cat-stationery.jpg',
            ],
            [
                'cat' => 'metal-premium-pens', 'brand' => 'parker', 'sku' => 'UW-STN-002',
                'name' => 'Parker Jotter Stainless Steel GT Ball Pen', 'price' => 399, 'cost' => 285, 'moq' => 25, 'uom' => 'PCS',
                'hsn' => '9608', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Silver', 'Jet Black', 'Navy Blue'], 'sizes' => ['Standard'],
                'occasions' => ['Client Appreciation', 'Joining Kit'],
                'desc' => 'Iconic Parker Jotter stainless steel body with gold-plated arrow clip and smooth Quinkflow ink in official Parker gift box.',
                'specs' => ['Body' => 'Brushed Stainless Steel', 'Refill' => 'Parker Quinkflow Blue', 'Branding' => 'Precision Laser Engraving'],
                'img' => 'categories/banners/cat-stationery.jpg',
            ],
            [
                'cat' => 'mass-gifting-plastic-pens', 'brand' => 'unique-world', 'sku' => 'UW-STN-003',
                'name' => 'Matte Soft-Touch Promotional Click Pen', 'price' => 29, 'cost' => 16, 'moq' => 200, 'uom' => 'PCS',
                'hsn' => '9608', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Navy Blue', 'Crimson Red', 'Jet Black'], 'sizes' => ['Standard'],
                'occasions' => ['Conference & Events'],
                'desc' => 'Rubberized soft-touch ABS barrel click pen with chrome trim, ideal for large-scale exhibitions, campus drives, and conferences.',
                'specs' => ['Material' => 'Soft-Touch ABS', 'Ink' => 'German Dokumental Blue', 'Branding' => 'Screen / UV Barrel Print'],
                'img' => 'categories/banners/cat-stationery.jpg',
            ],
            [
                'cat' => 'desk-organizers', 'brand' => 'unique-world', 'sku' => 'UW-STN-004',
                'name' => 'Magnetic Wooden Desk Organizer & Phone Stand', 'price' => 499, 'cost' => 330, 'moq' => 25, 'uom' => 'PCS',
                'hsn' => '4420', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Natural Wood', 'Walnut Brown'], 'sizes' => ['Standard'],
                'occasions' => ['Work From Home', 'Client Appreciation'],
                'desc' => 'Handcrafted walnut-finish desk caddy featuring pen slots, visiting card bay, and angled smartphone docking cradle.',
                'specs' => ['Material' => 'Seasoned Engineered Wood', 'Finish' => 'Matte Walnut Polish', 'Branding' => 'Laser Engraving'],
                'img' => 'categories/banners/cat-stationery.jpg',
            ],
            [
                'cat' => 'sticky-notes-cubes', 'brand' => 'unique-world', 'sku' => 'UW-STN-005',
                'name' => 'Hardcover Memo Pad & Sticky Note Cube Set', 'price' => 139, 'cost' => 82, 'moq' => 100, 'uom' => 'PCS',
                'hsn' => '4820', 'gst' => 12, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Jet Black', 'Navy Blue'], 'sizes' => ['Standard'],
                'occasions' => ['Conference & Events', 'Work From Home'],
                'desc' => 'Compact desk memo box containing 400 white note sheets, neon page markers, and full-cover custom brand printing.',
                'specs' => ['Contents' => '400 Note Sheets + 5 Flag Pads', 'Cover' => 'Rigid Kappa Board', 'Branding' => 'Full-Color UV Cover Print'],
                'img' => 'categories/banners/cat-stationery.jpg',
            ],

            // 5. TECH & ELECTRONICS
            [
                'cat' => 'power-banks', 'brand' => 'portronics', 'sku' => 'UW-TEC-001',
                'name' => 'Portronics Luxcell 10000mAh MagSafe Power Bank', 'price' => 1149, 'cost' => 840, 'moq' => 20, 'uom' => 'PCS',
                'hsn' => '8507', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Jet Black', 'Pure White'], 'sizes' => ['10000mAh'],
                'occasions' => ['Joining Kit', 'Client Appreciation'],
                'desc' => '22.5W PD fast-charging 10000mAh wireless magnetic power bank with LED battery indicator and BIS-certified safety.',
                'specs' => ['Capacity' => '10000 mAh Li-Polymer', 'Output' => '22.5W Wired + 15W MagSafe', 'Branding' => 'UV LED Logo Print'],
                'img' => 'categories/banners/cat-tech.jpg',
            ],
            [
                'cat' => 'wireless-earbuds-speakers', 'brand' => 'boat', 'sku' => 'UW-TEC-002',
                'name' => 'boAt Airdopes ANC Wireless Earbuds', 'price' => 1399, 'cost' => 1020, 'moq' => 20, 'uom' => 'PCS',
                'hsn' => '8518', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Jet Black', 'Navy Blue', 'Pure White'], 'sizes' => ['Standard'],
                'occasions' => ['Joining Kit', 'Annual Day'],
                'desc' => 'Active Noise Cancellation TWS earbuds with 40-hour playback, ASAP fast charge, and crisp logo printing on charging case.',
                'specs' => ['Playback' => 'Up to 40 Hours', 'Connectivity' => 'Bluetooth v5.3', 'Branding' => 'UV Print / Sleeve Box'],
                'img' => 'categories/banners/cat-tech.jpg',
            ],
            [
                'cat' => 'wireless-earbuds-speakers', 'brand' => 'jbl', 'sku' => 'UW-TEC-003',
                'name' => 'JBL Go Portable Wireless Bluetooth Speaker', 'price' => 2299, 'cost' => 1780, 'moq' => 15, 'uom' => 'PCS',
                'hsn' => '8518', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Jet Black', 'Navy Blue', 'Crimson Red'], 'sizes' => ['Standard'],
                'occasions' => ['Client Appreciation', 'Diwali & Festive'],
                'desc' => 'IP67 waterproof & dustproof compact JBL speaker delivering signature rich bass with custom branded packaging sleeve.',
                'specs' => ['Protection' => 'IP67 Waterproof', 'Battery' => '5 Hours Playtime', 'Branding' => 'Pad Print / Custom Sleeve'],
                'img' => 'categories/banners/cat-tech.jpg',
            ],
            [
                'cat' => 'pendrives-usb-hubs', 'brand' => 'unique-world', 'sku' => 'UW-TEC-004',
                'name' => 'Metal Swivel 64GB USB 3.0 Corporate Pendrive', 'price' => 419, 'cost' => 295, 'moq' => 50, 'uom' => 'PCS',
                'hsn' => '8523', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Silver', 'Jet Black', 'Navy Blue'], 'sizes' => ['64GB'],
                'occasions' => ['Conference & Events', 'Joining Kit'],
                'desc' => 'High-speed 64GB USB 3.0 flash drive with 360° brushed metal clip ideal for pre-loaded brochures and laser logo engraving.',
                'specs' => ['Capacity' => '64 GB USB 3.0', 'Body' => 'Anodized Aluminium', 'Branding' => 'Laser Engraving / UV Print'],
                'img' => 'categories/banners/cat-tech.jpg',
            ],
            [
                'cat' => 'wireless-chargers-docks', 'brand' => 'portronics', 'sku' => 'UW-TEC-005',
                'name' => 'Foldable 3-in-1 Fast Wireless Charging Pad', 'price' => 1299, 'cost' => 920, 'moq' => 20, 'uom' => 'PCS',
                'hsn' => '8504', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Jet Black', 'Pure White'], 'sizes' => ['15W'],
                'occasions' => ['Work From Home', 'Client Appreciation'],
                'desc' => 'Magnetic travel-friendly 3-in-1 wireless charger powering phone, smartwatch, and earbuds simultaneously.',
                'specs' => ['Output' => '15W Qi Fast Charge', 'Design' => 'Tri-Fold Travel Stand', 'Branding' => 'UV LED Print'],
                'img' => 'categories/banners/cat-tech.jpg',
            ],

            // 6. EMPLOYEE JOINING & GIFT SETS
            [
                'cat' => 'new-joinee-welcome-kits', 'brand' => 'unique-world', 'sku' => 'UW-KIT-001',
                'name' => 'Day-1 Pro Employee Onboarding Welcome Box (5-in-1)', 'price' => 1499, 'cost' => 1040, 'moq' => 20, 'uom' => 'SET',
                'hsn' => '4202', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Navy Blue', 'Jet Black'], 'sizes' => ['Standard'],
                'occasions' => ['Joining Kit'],
                'desc' => 'Complete Day-1 onboarding kit in a custom magnetic rigid box: Vacuum Flask, A5 Diary, Metal Pen, Polo T-Shirt & Welcome Card.',
                'specs' => ['Contents' => '5 Branded Items + Rigid Box', 'Insert' => 'Custom Die-Cut EVA Foam', 'Branding' => 'All-Item Logo + Box Foil'],
                'img' => 'categories/banners/cat-kits.jpg',
            ],
            [
                'cat' => '3-in-1-executive-gift-sets', 'brand' => 'unique-world', 'sku' => 'UW-KIT-002',
                'name' => '3-in-1 Matte Black Diary, Pen & Vacuum Flask Set', 'price' => 799, 'cost' => 540, 'moq' => 25, 'uom' => 'SET',
                'hsn' => '4820', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Jet Black', 'Navy Blue', 'Tan Brown'], 'sizes' => ['Standard'],
                'occasions' => ['Joining Kit', 'Client Appreciation'],
                'desc' => 'Bestselling 3-piece corporate gift combo featuring a 500ml matte flask, A5 PU notebook, and metal roller pen in a presentation box.',
                'specs' => ['Contents' => 'Flask + A5 Diary + Metal Pen', 'Packaging' => 'Foam-Lined Gift Box', 'Branding' => 'Laser + Deboss + Box Print'],
                'img' => 'categories/banners/cat-kits.jpg',
            ],
            [
                'cat' => '4-in-1-5-in-1-gift-sets', 'brand' => 'cross', 'sku' => 'UW-KIT-003',
                'name' => '4-in-1 Executive Tech & Travel Gift Set', 'price' => 1899, 'cost' => 1360, 'moq' => 15, 'uom' => 'SET',
                'hsn' => '4202', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Jet Black', 'Tan Brown'], 'sizes' => ['Standard'],
                'occasions' => ['Client Appreciation', 'Annual Day'],
                'desc' => 'Leadership gift set pairing a 10000mAh power bank, insulated tumbler, metal pen, and card holder in a luxury rigid case.',
                'specs' => ['Contents' => 'Power Bank + Tumbler + Pen + Card Holder', 'Packaging' => 'Magnetic Luxury Box', 'Branding' => 'Laser & UV Branding'],
                'img' => 'categories/banners/cat-kits.jpg',
            ],
            [
                'cat' => 'leatherette-gift-sets', 'brand' => 'unique-world', 'sku' => 'UW-KIT-004',
                'name' => 'Executive Tan Leatherette 4-Piece Gift Set', 'price' => 649, 'cost' => 420, 'moq' => 25, 'uom' => 'SET',
                'hsn' => '4202', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Tan Brown', 'Jet Black'], 'sizes' => ['Standard'],
                'occasions' => ['Client Appreciation', 'Diwali & Festive'],
                'desc' => 'Coordinated vegan leatherette A5 diary, metal pen, card holder, and keychain presented in a satin-lined rigid gift box.',
                'specs' => ['Contents' => 'Diary + Pen + Card Holder + Keychain', 'Material' => 'Textured Vegan Leather', 'Branding' => 'Metal Plate / Laser'],
                'img' => 'categories/banners/cat-kits.jpg',
            ],
            [
                'cat' => 'new-joinee-welcome-kits', 'brand' => 'unique-world', 'sku' => 'UW-KIT-005',
                'name' => 'Remote Employee WFH Productivity Kit', 'price' => 1199, 'cost' => 830, 'moq' => 20, 'uom' => 'SET',
                'hsn' => '4202', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Charcoal Grey', 'Navy Blue'], 'sizes' => ['Standard'],
                'occasions' => ['Work From Home', 'Joining Kit'],
                'desc' => 'Designed for hybrid teams: insulated coffee mug, aluminum laptop stand, desk mat, A5 notebook, and direct-to-home courier dispatch.',
                'specs' => ['Contents' => 'Mug + Laptop Stand + Desk Mat + Diary', 'Fulfillment' => 'Pan-India Individual Dispatch', 'Branding' => 'Full Custom Kit'],
                'img' => 'categories/banners/cat-kits.jpg',
            ],

            // 7. FESTIVE & OCCASION HAMPERS
            [
                'cat' => 'diwali-gift-hampers', 'brand' => 'unique-world', 'sku' => 'UW-FST-001',
                'name' => 'Royal Diwali Brass Diya & Gourmet Hamper', 'price' => 1299, 'cost' => 890, 'moq' => 25, 'uom' => 'BOX',
                'hsn' => '2106', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Gold', 'Navy Blue'], 'sizes' => ['Standard'],
                'occasions' => ['Diwali & Festive', 'Client Appreciation'],
                'desc' => 'Festive luxury rigid box featuring 2 handcrafted brass diyas, roasted almonds & cashews in glass jars, scented candle, and greeting card.',
                'specs' => ['Contents' => '2 Brass Diyas + 2 Dry Fruit Jars + Candle', 'Box' => 'Gold-Foiled Festive Rigid Box', 'Branding' => 'Gold Foil Logo + Card'],
                'img' => 'categories/banners/cat-hampers.jpg',
            ],
            [
                'cat' => 'gourmet-dry-fruit-boxes', 'brand' => 'unique-world', 'sku' => 'UW-FST-002',
                'name' => 'Signature 4-Jar Dry Fruit & Copper Glass Box', 'price' => 999, 'cost' => 680, 'moq' => 25, 'uom' => 'BOX',
                'hsn' => '0813', 'gst' => 12, 'featured' => true, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Gold', 'Crimson Red'], 'sizes' => ['Standard'],
                'occasions' => ['Diwali & Festive'],
                'desc' => 'Airtight vacuum-sealed gourmet almonds, pistachios, cashews, and raisins paired with a hammered copper tumbler.',
                'specs' => ['Dry Fruits' => '400g Assorted Premium Nuts', 'Add-on' => 'Pure Copper Tumbler', 'Branding' => 'Custom Sleeve & Card'],
                'img' => 'categories/banners/cat-hampers.jpg',
            ],
            [
                'cat' => 'new-year-anniversary-kits', 'brand' => 'unique-world', 'sku' => 'UW-FST-003',
                'name' => 'New Year 2027 Desk Planner & Tumbler Hamper', 'price' => 849, 'cost' => 570, 'moq' => 25, 'uom' => 'BOX',
                'hsn' => '4820', 'gst' => 18, 'featured' => false, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Navy Blue', 'Jet Black'], 'sizes' => ['Standard'],
                'occasions' => ['Client Appreciation', 'Annual Day'],
                'desc' => 'Kickstart the year with a dated hardbound planner, desk calendar, steel tumbler, and metal pen in a branded gift box.',
                'specs' => ['Contents' => 'Dated Planner + Calendar + Tumbler + Pen', 'Packaging' => 'Matte Magnetic Box', 'Branding' => 'UV + Laser + Foil'],
                'img' => 'categories/banners/cat-hampers.jpg',
            ],
            [
                'cat' => 'womens-day-appreciation-gifts', 'brand' => 'unique-world', 'sku' => 'UW-FST-004',
                'name' => "Women's Day Wellness & Canvas Tote Hamper", 'price' => 749, 'cost' => 495, 'moq' => 25, 'uom' => 'BOX',
                'hsn' => '4202', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Rose Gold', 'Pure White'], 'sizes' => ['Standard'],
                'occasions' => ['Client Appreciation', 'Annual Day'],
                'desc' => 'Thoughtful appreciation hamper with a pastel insulated sipper, soy wax aromatic candle, herbal green tea tin, and canvas tote.',
                'specs' => ['Contents' => 'Sipper + Soy Candle + Tea + Tote', 'Theme' => 'Wellness & Appreciation', 'Branding' => 'Custom Tag & Print'],
                'img' => 'categories/banners/cat-hampers.jpg',
            ],
            [
                'cat' => 'diwali-gift-hampers', 'brand' => 'borosil', 'sku' => 'UW-FST-005',
                'name' => 'Borosil Glass Storage & Festive Mithai Hamper', 'price' => 1149, 'cost' => 790, 'moq' => 25, 'uom' => 'BOX',
                'hsn' => '7013', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Silver', 'Gold'], 'sizes' => ['Standard'],
                'occasions' => ['Diwali & Festive'],
                'desc' => 'Borosil borosilicate glass container set paired with artisanal festive cookies and decorative tealight holder.',
                'specs' => ['Contents' => '2 Borosil Containers + Cookies + Tealight', 'Material' => '100% Borosilicate Glass', 'Branding' => 'Custom Festive Sleeve'],
                'img' => 'categories/banners/cat-hampers.jpg',
            ],

            // 8. ECO-FRIENDLY & SUSTAINABLE
            [
                'cat' => 'seed-paper-bamboo-stationery', 'brand' => 'unique-world', 'sku' => 'UW-ECO-001',
                'name' => 'Bamboo Vacuum Flask 450ml with Tea Strainer', 'price' => 499, 'cost' => 335, 'moq' => 25, 'uom' => 'PCS',
                'hsn' => '9617', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Natural Wood'], 'sizes' => ['450ml'],
                'occasions' => ['Joining Kit', 'Work From Home'],
                'desc' => 'Sustainable natural bamboo exterior shell over 304 stainless steel vacuum core — zero plastic exterior, ideal for ESG gifting.',
                'specs' => ['Capacity' => '450 ml', 'Exterior' => '100% Natural Bamboo', 'Branding' => 'Dark Contrast Laser Engraving'],
                'img' => 'categories/banners/cat-eco.jpg',
            ],
            [
                'cat' => 'cork-recycled-products', 'brand' => 'unique-world', 'sku' => 'UW-ECO-002',
                'name' => 'Natural Cork Cover A5 Diary & Bamboo Pen Set', 'price' => 329, 'cost' => 210, 'moq' => 50, 'uom' => 'SET',
                'hsn' => '4820', 'gst' => 12, 'featured' => true, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Natural Wood'], 'sizes' => ['A5'],
                'occasions' => ['Conference & Events', 'Joining Kit'],
                'desc' => 'Biodegradable Portuguese cork cover notebook with 100% recycled kraft paper pages and matching bamboo click pen.',
                'specs' => ['Cover' => 'Natural Harvested Cork', 'Paper' => 'Recycled 80 GSM', 'Branding' => 'Laser Engraving / UV'],
                'img' => 'categories/banners/cat-eco.jpg',
            ],
            [
                'cat' => 'seed-paper-bamboo-stationery', 'brand' => 'unique-world', 'sku' => 'UW-ECO-003',
                'name' => 'Plantable Seed Paper Desk Calendar & Pencil Kit', 'price' => 199, 'cost' => 125, 'moq' => 100, 'uom' => 'SET',
                'hsn' => '4910', 'gst' => 12, 'featured' => false, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Forest Green', 'Natural Beige'], 'sizes' => ['Standard'],
                'occasions' => ['Conference & Events', 'Diwali & Festive'],
                'desc' => '12-month plantable seed paper calendar embedded with basil & marigold seeds plus 5 plantable newspaper pencils.',
                'specs' => ['Contents' => '12 Seed Pages + 5 Seed Pencils', 'Stand' => 'Recycled Pine Wood', 'Branding' => 'Soy-Ink Full Print'],
                'img' => 'categories/banners/cat-eco.jpg',
            ],
            [
                'cat' => 'wheat-straw-drinkware', 'brand' => 'unique-world', 'sku' => 'UW-ECO-004',
                'name' => 'Eco Wheat-Straw Bento Lunch Box & Cutlery', 'price' => 279, 'cost' => 175, 'moq' => 50, 'uom' => 'PCS',
                'hsn' => '3924', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Natural Beige', 'Forest Green'], 'sizes' => ['1000ml'],
                'occasions' => ['Work From Home', 'Joining Kit'],
                'desc' => 'BPA-free wheat-straw fiber microwave-safe bento box with integrated spoon/fork compartment and elastic strap.',
                'specs' => ['Material' => 'Natural Wheat Straw Fiber', 'Capacity' => '1000 ml Dual Tier', 'Branding' => 'Pad / UV Lid Print'],
                'img' => 'categories/banners/cat-eco.jpg',
            ],
            [
                'cat' => 'sustainable-welcome-kits', 'brand' => 'unique-world', 'sku' => 'UW-ECO-005',
                'name' => 'Earth-First Sustainable 4-in-1 Onboarding Kit', 'price' => 1099, 'cost' => 750, 'moq' => 25, 'uom' => 'SET',
                'hsn' => '4820', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Natural Wood', 'Forest Green'], 'sizes' => ['Standard'],
                'occasions' => ['Joining Kit'],
                'desc' => 'Zero-plastic corporate welcome box with bamboo flask, cork diary, bamboo pen, jute tote bag, and kraft gift box.',
                'specs' => ['Contents' => 'Bamboo Flask + Cork Diary + Pen + Jute Bag', 'Packaging' => '100% Recycled Kraft Box', 'Branding' => 'Laser & Screen Print'],
                'img' => 'categories/banners/cat-eco.jpg',
            ],

            // 9. AWARDS, TROPHIES & CLOCKS
            [
                'cat' => 'crystal-trophies', 'brand' => 'unique-world', 'sku' => 'UW-AWD-001',
                'name' => 'Faceted Optical Crystal Star Award Trophy', 'price' => 899, 'cost' => 590, 'moq' => 10, 'uom' => 'PCS',
                'hsn' => '7013', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Clear Crystal', 'Jet Black'], 'sizes' => ['8 Inch', '10 Inch'],
                'occasions' => ['Annual Day', 'Client Appreciation'],
                'desc' => 'K9 optical crystal star-peak trophy on a beveled black crystal pedestal with 3D subsurface laser or UV color etching.',
                'specs' => ['Material' => 'K9 Optical Crystal', 'Box' => 'Velvet-Lined Presentation Box', 'Branding' => 'Laser Etching / UV Print'],
                'img' => 'categories/banners/cat-awards.jpg',
            ],
            [
                'cat' => 'wooden-metal-plaques', 'brand' => 'unique-world', 'sku' => 'UW-AWD-002',
                'name' => 'Walnut Wood & Brushed Brass Appreciation Plaque', 'price' => 649, 'cost' => 420, 'moq' => 15, 'uom' => 'PCS',
                'hsn' => '4420', 'gst' => 18, 'featured' => false, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Walnut Brown', 'Gold'], 'sizes' => ['7x9 Inch'],
                'occasions' => ['Annual Day', 'Client Appreciation'],
                'desc' => 'Classic rosewood/walnut finish wooden memento with diamond-cut brushed gold brass plate for personalized awardee names.',
                'specs' => ['Base' => 'Seasoned Walnut MDF', 'Plate' => 'Anodized Brushed Brass', 'Branding' => 'Sublimation / Engraving'],
                'img' => 'categories/banners/cat-awards.jpg',
            ],
            [
                'cat' => 'desk-wall-clocks', 'brand' => 'titan', 'sku' => 'UW-AWD-003',
                'name' => 'Titan Executive Desk Clock & Pen Stand', 'price' => 1249, 'cost' => 890, 'moq' => 15, 'uom' => 'PCS',
                'hsn' => '9105', 'gst' => 18, 'featured' => true, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Walnut Brown', 'Silver'], 'sizes' => ['Standard'],
                'occasions' => ['Client Appreciation', 'Diwali & Festive'],
                'desc' => 'Precision Titan quartz analog table clock integrated into a wooden desk organizer with brass branding plate.',
                'specs' => ['Movement' => 'Titan Quartz Silent Sweep', 'Warranty' => '1 Year Manufacturer Warranty', 'Branding' => 'Engraved Brass Plate'],
                'img' => 'categories/banners/cat-awards.jpg',
            ],
            [
                'cat' => 'desk-wall-clocks', 'brand' => 'unique-world', 'sku' => 'UW-AWD-004',
                'name' => '12-Inch Metallic Rim Corporate Wall Clock', 'price' => 349, 'cost' => 220, 'moq' => 50, 'uom' => 'PCS',
                'hsn' => '9105', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Silver', 'Jet Black', 'Gold'], 'sizes' => ['12 Inch'],
                'occasions' => ['Diwali & Festive', 'Client Appreciation'],
                'desc' => 'Silent-sweep corporate wall clock with full-dial custom logo printing for dealer gifting, hospitals, and offices.',
                'specs' => ['Diameter' => '12 Inches', 'Movement' => 'Silent Sweep Quartz', 'Branding' => 'Full Dial Offset Print'],
                'img' => 'categories/banners/cat-awards.jpg',
            ],
            [
                'cat' => 'acrylic-mementos', 'brand' => 'unique-world', 'sku' => 'UW-AWD-005',
                'name' => '15mm Thick Acrylic Milestone Memento', 'price' => 449, 'cost' => 280, 'moq' => 20, 'uom' => 'PCS',
                'hsn' => '3926', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Clear Crystal', 'Navy Blue'], 'sizes' => ['7 Inch'],
                'occasions' => ['Annual Day', 'Conference & Events'],
                'desc' => 'Custom laser-cut 15mm cast acrylic award with vibrant reverse UV printing for years-of-service and speaker felicitation.',
                'specs' => ['Material' => '15mm Cast Clear Acrylic', 'Cut' => 'Custom Shape Laser Cut', 'Branding' => 'Reverse HD UV Print'],
                'img' => 'categories/banners/cat-awards.jpg',
            ],

            // 10. PROMOTIONAL & UTILITY GIFTS
            [
                'cat' => 'metal-leather-keychains', 'brand' => 'unique-world', 'sku' => 'UW-PRM-001',
                'name' => 'Leatherette & Gunmetal Hook Corporate Keychain', 'price' => 89, 'cost' => 52, 'moq' => 100, 'uom' => 'PCS',
                'hsn' => '7326', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Jet Black', 'Tan Brown', 'Navy Blue'], 'sizes' => ['Standard'],
                'occasions' => ['Joining Kit', 'Conference & Events'],
                'desc' => 'Zinc-alloy gunmetal carabiner keychain with stitched vegan leather strap and laser-engraved corporate logo.',
                'specs' => ['Material' => 'Zinc Alloy + PU Leather', 'Packaging' => 'Individual Black Box', 'Branding' => 'Laser Engraving'],
                'img' => 'categories/banners/cat-promotional.jpg',
            ],
            [
                'cat' => 'umbrellas-rainwear', 'brand' => 'unique-world', 'sku' => 'UW-PRM-002',
                'name' => 'Windproof 3-Fold Auto Open Corporate Umbrella', 'price' => 349, 'cost' => 230, 'moq' => 50, 'uom' => 'PCS',
                'hsn' => '6601', 'gst' => 18, 'featured' => true, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Navy Blue', 'Jet Black', 'Crimson Red'], 'sizes' => ['23 Inch'],
                'occasions' => ['Client Appreciation', 'Annual Day'],
                'desc' => '190T Pongee water-repellent canopy with fiberglass windproof ribs, one-touch auto open button, and multi-panel logo print.',
                'specs' => ['Canopy' => '190T Pongee UV Coated', 'Ribs' => '8 Fiberglass Windproof Ribs', 'Branding' => 'Screen / DTF Panel Print'],
                'img' => 'categories/banners/cat-promotional.jpg',
            ],
            [
                'cat' => 'lanyards-id-badges', 'brand' => 'unique-world', 'sku' => 'UW-PRM-003',
                'name' => '20mm Satin Sublimation Lanyard & Metal ID Holder', 'price' => 45, 'cost' => 24, 'moq' => 100, 'uom' => 'PCS',
                'hsn' => '6307', 'gst' => 12, 'featured' => false, 'bestseller' => true, 'fabric' => null,
                'colors' => ['Navy Blue', 'Crimson Red', 'Pure White'], 'sizes' => ['20mm'],
                'occasions' => ['Joining Kit', 'Conference & Events'],
                'desc' => 'Full-color double-sided dye-sublimation satin neck lanyard with dog-hook clasp and vertical/horizontal card holder.',
                'specs' => ['Width' => '20 mm Soft Satin', 'Hook' => 'Chrome Dog-Hook + Safety Breakaway', 'Branding' => 'Full-Color Sublimation'],
                'img' => 'categories/banners/cat-promotional.jpg',
            ],
            [
                'cat' => 'car-travel-utilities', 'brand' => 'victorinox', 'sku' => 'UW-PRM-004',
                'name' => 'Memory Foam Travel Neck Pillow & Eye Mask Pouch', 'price' => 399, 'cost' => 260, 'moq' => 30, 'uom' => 'SET',
                'hsn' => '9404', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Charcoal Grey', 'Navy Blue'], 'sizes' => ['Standard'],
                'occasions' => ['Client Appreciation', 'Joining Kit'],
                'desc' => 'Ergonomic slow-rebound memory foam neck pillow with washable velour cover and drawstring travel pouch.',
                'specs' => ['Core' => '100% Memory Foam', 'Cover' => 'Washable Micro-Velour', 'Branding' => 'Embroidery / Pouch Print'],
                'img' => 'categories/banners/cat-promotional.jpg',
            ],
            [
                'cat' => 'car-travel-utilities', 'brand' => 'unique-world', 'sku' => 'UW-PRM-005',
                'name' => '11-in-1 Stainless Steel Pocket Multi-Tool Card', 'price' => 99, 'cost' => 58, 'moq' => 100, 'uom' => 'PCS',
                'hsn' => '8211', 'gst' => 18, 'featured' => false, 'bestseller' => false, 'fabric' => null,
                'colors' => ['Jet Black', 'Silver'], 'sizes' => ['Credit Card'],
                'occasions' => ['Conference & Events'],
                'desc' => 'Credit-card sized hardened stainless steel multi-tool featuring bottle opener, screwdriver, ruler, and leatherette sleeve.',
                'specs' => ['Material' => '420 Stainless Steel', 'Functions' => '11 Utility Tools', 'Branding' => 'Laser Engraving'],
                'img' => 'categories/banners/cat-promotional.jpg',
            ],
        ];

        foreach ($products as $p) {
            $categoryId = $cats[$p['cat']] ?? ProductCategory::withoutGlobalScopes()->where('company_id', $companyId)->value('id');
            $brandId = $brands[$p['brand']] ?? null;

            $product = Product::withoutGlobalScopes()->updateOrCreate(
                [
                    'company_id' => $companyId,
                    'sku' => $p['sku'],
                ],
                [
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                    'name' => $p['name'],
                    'slug' => \Illuminate\Support\Str::slug($p['name']),
                    'hsn_code' => $p['hsn'],
                    'gst_rate' => $p['gst'],
                    'base_cost' => $p['cost'],
                    'selling_price' => $p['price'],
                    'show_price' => true,
                    'moq' => $p['moq'],
                    'uom' => $p['uom'],
                    'fabric_id' => $p['fabric'],
                    'short_description' => $p['desc'],
                    'specs_json' => $p['specs'],
                    'occasions_json' => $p['occasions'],
                    'is_featured' => $p['featured'],
                    'is_bestseller' => $p['bestseller'],
                    'is_active' => true,
                    'meta_title' => "{$p['name']} | Bulk Corporate Gifting — Unique World",
                    'meta_description' => $p['desc'],
                ]
            );

            // Seed Variants (Colors x Sizes)
            foreach ($p['colors'] as $cIdx => $colorName) {
                foreach ($p['sizes'] as $sIdx => $sizeName) {
                    $vSku = $p['sku'] . '-' . strtoupper(\Illuminate\Support\Str::slug($colorName)) . '-' . strtoupper(\Illuminate\Support\Str::slug($sizeName));
                    ProductVariant::withoutGlobalScopes()->updateOrCreate(
                        [
                            'company_id' => $companyId,
                            'product_id' => $product->id,
                            'variant_sku' => $vSku,
                        ],
                        [
                            'color' => $colorName,
                            'size' => $sizeName,
                            'price_modifier' => 0,
                            'stock_quantity' => 250,
                            'is_active' => true,
                        ]
                    );
                }
            }

            // Seed 3 Bulk Pricing Tiers
            $tiers = [
                ['min_qty' => max($p['moq'], 50), 'max_qty' => 199, 'discount_type' => 'percentage', 'discount_value' => 5],
                ['min_qty' => 200, 'max_qty' => 499, 'discount_type' => 'percentage', 'discount_value' => 10],
                ['min_qty' => 500, 'max_qty' => null, 'discount_type' => 'percentage', 'discount_value' => 15],
            ];
            ProductBulkPricing::withoutGlobalScopes()->where('product_id', $product->id)->delete();
            foreach ($tiers as $t) {
                ProductBulkPricing::create(array_merge($t, [
                    'company_id' => $companyId,
                    'product_id' => $product->id,
                ]));
            }

            // Attach fallback primary image if no media yet
            if (ProductMedia::withoutGlobalScopes()->where('product_id', $product->id)->count() === 0) {
                ProductMedia::create([
                    'company_id' => $companyId,
                    'product_id' => $product->id,
                    'file_type' => 'image',
                    'color_name' => $p['colors'][0] ?? null,
                    'file_path' => $p['img'],
                    'is_primary' => true,
                    'sort_order' => 1,
                ]);
            }
        }
    }
}
