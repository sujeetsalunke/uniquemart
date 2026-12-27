export interface CompanyProfile {
  id: number;
  name: string;
  trade_name: string | null;
  tagline: string | null;
  email: string | null;
  phone: string | null;
  whatsapp: string | null;
  address: string | null;
  city: string | null;
  state: string | null;
  pincode: string | null;
  gst_number: string | null;
  logo_url: string | null;
}

export interface ProductCategoryItem {
  id: number;
  parent_id: number | null;
  name: string;
  slug: string;
  description: string | null;
  default_uom: string;
  show_fabric_spec: boolean;
  variant_dimension_label: string | null;
  is_kit: boolean;
  is_customizable: boolean;
  show_print_position: boolean;
  default_spec_labels_json?: string[] | null;
  banner_path?: string | null;
  banner_url?: string | null;
  is_featured: boolean;
  meta_title: string | null;
  meta_description: string | null;
  meta_keywords: string | null;
  products_count?: number;
  children?: ProductCategoryItem[];
}

export interface ProductVariantItem {
  id: number;
  variant_sku: string;
  color: string | null;
  size: string | null;
  price_modifier: number;
  stock_quantity: number;
}

export interface ProductBulkTier {
  id: number;
  min_qty: number;
  max_qty: number | null;
  discount_type: 'percentage' | 'flat_price';
  discount_value: number;
}

export interface BrandItem {
  id: number;
  name: string;
  slug: string;
  logo_url?: string | null;
  products_count?: number;
}

export interface ColorItem {
  id: number;
  name: string;
  hex_code: string;
}

export interface FabricItem {
  id: number;
  name: string;
  gsm?: string | null;
}

export interface ProductMediaItem {
  id: number;
  file_type: string;
  color_name?: string | null;
  file_path: string;
  url?: string | null;
  is_primary: boolean;
  sort_order: number;
}

export interface ProductFabricItem {
  id?: number;
  name: string;
  gsm?: string | number | null;
  composition?: string | null;
}

export interface ProductItem {
  id: number;
  category_id?: number;
  sku: string;
  name: string;
  slug: string;
  hsn_code?: string | null;
  gst_rate?: number;
  show_price?: boolean;
  selling_price: number | null;
  moq: number;
  uom: string;
  short_description: string | null;
  long_description?: string | null;
  specs_json?: Record<string, string> | null;
  occasions_json: string[] | null;
  meta_title?: string | null;
  meta_description?: string | null;
  meta_keywords?: string | null;
  is_active?: boolean;
  is_featured?: boolean;
  is_bestseller?: boolean;
  fabric?: ProductFabricItem | null;
  brand?: BrandItem | null;
  colors?: string[];
  category?: ProductCategoryItem | null;
  media?: ProductMediaItem[];
  variants?: ProductVariantItem[];
  bulk_pricing?: ProductBulkTier[];
  primary_image_url?: string | null;
  image_url?: string | null;
}

export interface CustomizationOptionItem {
  id: number;
  name: string;
  type?: string | null;
  category?: string | null;
  unit_cost?: number | string;
  setup_cost?: number | string;
  additional_cost?: number;
  setup_fee?: number;
  min_qty?: number;
}

export interface WebBannerItem {
  id: number;
  title: string;
  subtitle: string | null;
  cta_text: string | null;
  cta_url: string | null;
  image_path?: string | null;
  image_url?: string | null;
  sort_order?: number;
}

export interface WebClientItem {
  id: number;
  name: string;
  logo_path?: string | null;
  logo_url?: string | null;
  website_url: string | null;
  sort_order?: number;
}

export interface WebTestimonialItem {
  id: number;
  client_name: string;
  designation: string | null;
  company_name: string | null;
  quote: string;
  rating: number;
}

export interface WebFaqItem {
  id: number;
  category: string;
  question: string;
  answer: string;
  sort_order: number;
}

export interface WebCityPageItem {
  id: number;
  city_name: string;
  slug: string;
  h1_title: string;
  meta_title: string | null;
  meta_description: string | null;
  intro_html: string | null;
}

export interface WebBlogItem {
  id: number;
  title: string;
  slug: string;
  excerpt: string | null;
  body_html: string;
  featured_image: string | null;
  meta_title: string | null;
  meta_description: string | null;
  published_at: string | null;
}

export interface OccasionItem {
  slug: string;
  label: string;
}

export interface BudgetBandItem {
  slug: string;
  label: string;
  min: number;
  max: number | null;
}

export interface BootstrapPayload {
  company: CompanyProfile | null;
  categories: ProductCategoryItem[];
  featured_categories?: ProductCategoryItem[];
  brands?: BrandItem[];
  colors?: ColorItem[];
  fabrics?: FabricItem[];
  occasions: OccasionItem[];
  budget_bands?: BudgetBandItem[];
  industries?: Array<{ slug: string; label: string }>;
  customization_options?: CustomizationOptionItem[];
}

export interface HomePayload {
  banners: WebBannerItem[];
  featured_categories: ProductCategoryItem[];
  trending_products: ProductItem[];
  bestseller_products: ProductItem[];
  clients: WebClientItem[];
  testimonials: WebTestimonialItem[];
  latest_blogs: WebBlogItem[];
}

export interface PaginatedProducts {
  data: ProductItem[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface SearchSuggestPayload {
  products: Array<{
    id: number;
    name: string;
    slug: string;
    sku: string;
    show_price?: boolean;
    selling_price: number | null;
    moq: number;
    primary_image_url: string | null;
  }>;
  categories: Array<{
    id: number;
    name: string;
    slug: string;
  }>;
}

export interface ProductDetailPayload {
  product: ProductItem;
  customization_options?: CustomizationOptionItem[];
  print_positions?: string[];
  related_products: ProductItem[];
}

export interface QuoteBasketItem {
  product_id: number;
  sku: string;
  name: string;
  slug: string;
  image_url: string | null;
  uom: string;
  moq: number;
  qty: number;
  unit_price: number;
  estimated_total: number;
  selected_color: string | null;
  selected_size: string | null;
  branding_type: string | null;
  print_position: string | null;
  notes: string | null;
}

export interface PublicOrderTrackResponse {
  reference_number: string;
  status: string;
  customer_name: string;
  city: string | null;
  total_items: number;
  estimated_dispatch_date: string | null;
  milestones: Array<{
    key: string;
    label: string;
    completed: boolean;
    completed_at: string | null;
  }>;
}
