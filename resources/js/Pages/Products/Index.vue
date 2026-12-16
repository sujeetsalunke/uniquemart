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

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <a
            v-if="can('products', 'export')"
            href="/products/catalog/pdf"
            target="_blank"
            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 font-bold rounded-xl text-xs border border-slate-200 shadow-2xs transition-all whitespace-nowrap"
          >
            <FileDown class="w-4 h-4 text-sky-600" />
            <span>Catalog PDF</span>
          </a>

          <Link
            v-if="can('products', 'create')"
            href="/products/create"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/25 font-heading whitespace-nowrap"
          >
            <Plus class="w-4 h-4" />
            <span>Add New Product</span>
          </Link>
        </div>
      </div>

      <!-- Filters & Search Toolbar -->
      <div class="bg-white border border-slate-200/90 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full max-w-2xl">
          <div class="relative flex-1">
            <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search merchandise by name, SKU..."
              class="w-full pl-10 pr-4 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 placeholder-slate-400 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
            />
          </div>

          <!-- Category Filter (Pillar 2 Master) -->
          <select
            v-if="categories && categories.length > 0"
            v-model="selectedCategory"
            class="px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-700 font-semibold focus:bg-white focus:border-emerald-500"
          >
            <option value="">All Categories</option>
            <template v-for="cat in categories" :key="cat.id">
              <optgroup v-if="cat.children && cat.children.length > 0" :label="cat.name">
                <option :value="`parent-${cat.id}`">All {{ cat.name }}</option>
                <option v-for="child in cat.children" :key="child.id" :value="child.id">
                  {{ child.name }}
                </option>
              </optgroup>
              <option v-else :value="cat.id">
                {{ cat.name }}
              </option>
            </template>
          </select>

          <select
            v-model="statusFilter"
            class="px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-700 font-semibold focus:bg-white focus:border-emerald-500"
          >
            <option value="all">All Status</option>
            <option value="active">Active Only</option>
            <option value="inactive">Inactive</option>
          </select>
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
              <div class="flex items-center gap-1.5">
                <span v-if="product.uom" class="px-2 py-0.5 bg-slate-100 text-slate-700 font-bold text-[10px] rounded-full">
                  {{ product.uom }}
                </span>
                <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-800 border border-emerald-200/70 font-bold text-[10px] rounded-full">
                  MOQ: {{ product.moq }} {{ product.uom || 'pcs' }}
                </span>
              </div>
            </div>

            <!-- Title, Thumbnail & Category -->
            <div class="flex items-start gap-3">
              <img
                v-if="primaryPhoto(product)"
                :src="primaryPhoto(product)"
                :alt="product.name"
                class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0"
              />
              <div class="min-w-0 flex-1">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading block truncate">
                  {{ product.category?.parent ? `${product.category.parent.name} → ` : '' }}{{ product.category?.name || 'General Merchandise' }}
                  <span v-if="product.fabric" class="text-slate-500 font-normal ml-1">
                    • {{ product.fabric.name }}
                  </span>
                </span>
                <h3 class="font-bold text-slate-900 text-sm mt-0.5 group-hover:text-emerald-700 transition-colors font-heading">
                  {{ product.name }}
                </h3>
                <p v-if="product.short_description" class="text-[11px] text-slate-500 line-clamp-2 mt-1">
                  {{ product.short_description }}
                </p>
              </div>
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
          <div class="pt-4 mt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
              <Link
                v-if="can('products', 'update')"
                :href="`/products/${product.id}/edit`"
                class="px-2.5 py-1 bg-slate-100 hover:bg-sky-50 text-slate-700 hover:text-sky-700 rounded-lg text-[11px] font-semibold transition-all"
              >
                Edit
              </Link>
              <button
                v-if="can('products', 'create')"
                type="button"
                @click="cloneProduct(product.id)"
                class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-all"
              >
                Clone
              </button>
              <button
                v-if="can('products', 'update')"
                type="button"
                @click="toggleStatus(product.id)"
                :class="[
                  'px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-all',
                  product.is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-rose-50 hover:text-rose-700' : 'bg-rose-50 text-rose-700 hover:bg-emerald-50 hover:text-emerald-700'
                ]"
              >
                {{ product.is_active ? 'Active' : 'Inactive' }}
              </button>
            </div>

            <Link
              v-if="product.is_active && can('quotations', 'create')"
              :href="`/quotations/create?product_id=${product.id}`"
              class="text-xs text-emerald-700 font-bold hover:underline inline-flex items-center gap-1 font-heading"
            >
              <span>Quote</span>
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
import { Link, router } from '@inertiajs/vue3';
import { Plus, Search, ArrowRight, PackageOpen, FileDown } from 'lucide-vue-next';
import { usePermissions } from '@/composables/usePermissions';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const { can } = usePermissions();

const props = defineProps({
  products: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
});

const searchQuery = ref('');
const selectedCategory = ref('');
const statusFilter = ref('all');

const primaryPhoto = (product) => {
  const media = product.media?.find(m => m.is_primary) || product.media?.[0];
  return media ? `/storage/${media.file_path}` : null;
};

const cloneProduct = (id) => {
  router.post(`/products/${id}/clone`);
};

const toggleStatus = (id) => {
  router.post(`/products/${id}/toggle-status`, {}, { preserveScroll: true });
};

const filteredProducts = computed(() => {
  return props.products.filter((p) => {
    const matchesSearch = !searchQuery.value ||
      p.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      p.sku.toLowerCase().includes(searchQuery.value.toLowerCase());

    const matchesStatus = statusFilter.value === 'all'
      || (statusFilter.value === 'active' && p.is_active)
      || (statusFilter.value === 'inactive' && !p.is_active);

    let matchesCategory = true;
    if (selectedCategory.value) {
      if (String(selectedCategory.value).startsWith('parent-')) {
        const parentId = Number(String(selectedCategory.value).replace('parent-', ''));
        const parent = props.categories.find(c => c.id === parentId);
        const childIds = parent?.children ? parent.children.map(c => c.id) : [];
        matchesCategory = p.category_id === parentId || childIds.includes(p.category_id);
      } else {
        matchesCategory = p.category_id === Number(selectedCategory.value);
      }
    }

    return matchesSearch && matchesStatus && matchesCategory;
  });
});
</script>
