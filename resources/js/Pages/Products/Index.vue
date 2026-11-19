<template>
  <AuthenticatedLayout>
    <div class="space-y-6 font-sans">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider font-heading">
              Merchandise Master
            </span>
            <span class="text-xs text-slate-400">• B2B Corporate Gifting Catalog</span>
          </div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight font-heading mt-1">
            Products & Customization Catalog
          </h1>
          <p class="text-xs text-slate-500 mt-0.5">
            Manage B2B merchandise products, MOQ rules, variants, and bulk tier pricing matrices.
          </p>
        </div>

        <Link
          href="/products/create"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/25 font-heading"
        >
          <Plus class="w-4 h-4" />
          <span>Add New Product</span>
        </Link>
      </div>

      <!-- Filters & Search Toolbar -->
      <div class="bg-white border border-slate-200/90 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="relative max-w-sm w-full">
          <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search merchandise by name, SKU..."
            class="w-full pl-10 pr-4 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 placeholder-slate-400 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
          />
        </div>

        <div class="text-xs text-slate-500">
          Showing <strong class="text-slate-900">{{ filteredProducts.length }}</strong> products
        </div>
      </div>

      <!-- Products Grid (3 Columns) -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div
          v-for="product in filteredProducts"
          :key="product.id"
          class="bg-white border border-slate-200/90 rounded-3xl p-5 shadow-xs hover:shadow-md transition-all flex flex-col justify-between group hover:border-emerald-200"
        >
          <div class="space-y-3.5">
            <!-- Header Badges -->
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 font-mono text-[10px] font-bold rounded-md">
                {{ product.sku }}
              </span>
              <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-800 border border-emerald-200/70 font-bold text-[10px] rounded-full">
                MOQ: {{ product.moq }} pcs
              </span>
            </div>

            <!-- Title & Category -->
            <div>
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading">
                {{ product.category?.name || 'General Merchandise' }}
              </span>
              <h3 class="font-bold text-slate-900 text-sm mt-0.5 group-hover:text-emerald-700 transition-colors font-heading">
                {{ product.name }}
              </h3>
              <p v-if="product.short_description" class="text-[11px] text-slate-500 line-clamp-2 mt-1">
                {{ product.short_description }}
              </p>
            </div>

            <!-- Price & Tax Box -->
            <div class="p-3 bg-slate-50/70 rounded-2xl border border-slate-200/80 grid grid-cols-2 gap-2 text-xs">
              <div>
                <span class="text-[10px] text-slate-400 font-semibold block uppercase">Selling Price</span>
                <span class="font-black text-slate-900 text-sm font-heading">
                  ₹{{ Number(product.selling_price).toLocaleString('en-IN') }}
                </span>
              </div>
              <div class="text-right">
                <span class="text-[10px] text-slate-400 font-semibold block uppercase">GST / HSN</span>
                <span class="font-bold text-slate-700">
                  {{ product.gst_rate }}% ({{ product.hsn_code }})
                </span>
              </div>
            </div>

            <!-- Variants Pills -->
            <div v-if="product.variants && product.variants.length" class="space-y-1.5 pt-1">
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-heading">
                Available Variants ({{ product.variants.length }})
              </span>
              <div class="flex flex-wrap gap-1.5">
                <span
                  v-for="v in product.variants"
                  :key="v.id"
                  class="px-2 py-0.5 bg-white border border-slate-200 text-slate-700 text-[10px] font-semibold rounded-lg shadow-2xs"
                >
                  {{ v.color || '' }} {{ v.size ? `• ${v.size}` : '' }}
                </span>
              </div>
            </div>

            <!-- Bulk Volume Tier Pricing Tags -->
            <div v-if="product.bulk_pricing && product.bulk_pricing.length" class="space-y-1.5 pt-1">
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-heading">
                Bulk Tier Discounts
              </span>
              <div class="flex flex-wrap gap-1.5">
                <span
                  v-for="bp in product.bulk_pricing"
                  :key="bp.id"
                  class="px-2 py-0.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold rounded-lg"
                >
                  {{ bp.min_qty }}{{ bp.max_qty ? `-${bp.max_qty}` : '+' }} pcs: -{{ bp.discount_value }}%
                </span>
              </div>
            </div>
          </div>

          <!-- Bottom Action -->
          <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
            <span class="text-[11px] text-slate-400 font-medium">In Stock</span>
            <Link
              href="/quotations/create"
              class="text-xs text-emerald-700 font-bold hover:underline inline-flex items-center gap-1 font-heading"
            >
              <span>Quote this Item</span>
              <ArrowRight class="w-3.5 h-3.5" />
            </Link>
          </div>
        </div>

        <!-- Empty State -->
        <div
          v-if="!filteredProducts.length"
          class="col-span-full bg-white border border-slate-200/90 rounded-3xl p-12 text-center text-slate-400 text-xs italic space-y-2"
        >
          <PackageOpen class="w-8 h-8 text-slate-300 mx-auto" />
          <p>No products found matching your search. Click "Add New Product" to populate your catalog.</p>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Plus, Search, ArrowRight, PackageOpen } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  products: { type: Array, default: () => [] },
});

const searchQuery = ref('');

const filteredProducts = computed(() => {
  if (!searchQuery.value) return props.products;
  const q = searchQuery.value.toLowerCase();
  return props.products.filter((p) => {
    return p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q);
  });
});
</script>
