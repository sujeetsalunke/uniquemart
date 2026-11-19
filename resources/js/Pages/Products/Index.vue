<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Products Master Catalog</h1>
          <p class="text-sm text-slate-500 mt-1">Manage B2B merchandise products, MOQ rules, variants, and bulk tier pricing matrices.</p>
        </div>

        <Link href="/products/create" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-medium rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20">
          <span>+</span>
          <span>Add Product</span>
        </Link>
      </div>

      <!-- Products Grid -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div v-for="product in products" :key="product.id" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-3">
          <div class="flex items-center justify-between">
            <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 font-mono text-[10px] font-bold rounded-md">{{ product.sku }}</span>
            <span class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 font-bold text-[10px] rounded-full">MOQ: {{ product.moq }} pcs</span>
          </div>

          <div>
            <h3 class="font-bold text-slate-900 text-sm hover:text-emerald-600 transition-colors">{{ product.name }}</h3>
            <p class="text-xs text-slate-400 mt-0.5">Category: {{ product.category?.name || 'Uncategorized' }}</p>
          </div>

          <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-slate-100">
            <div>
              <span class="text-[10px] text-slate-400 font-semibold block">BASE PRICE</span>
              <span class="font-bold text-slate-900">₹{{ Number(product.selling_price).toLocaleString() }}</span>
            </div>
            <div>
              <span class="text-[10px] text-slate-400 font-semibold block">GST / HSN</span>
              <span class="font-semibold text-slate-700">{{ product.gst_rate }}% ({{ product.hsn_code }})</span>
            </div>
          </div>

          <div v-if="product.variants && product.variants.length" class="text-[11px] text-slate-500 bg-slate-50 p-2 rounded-xl border border-slate-200/80">
            <span class="font-bold text-slate-700">Variants:</span> {{ product.variants.length }} options (Colors/Sizes)
          </div>
        </div>

        <div v-if="!products.length" class="col-span-full bg-white border border-slate-200 rounded-2xl p-8 text-center text-slate-400 text-xs italic">
          No products added yet. Click "Add Product" to populate your catalog!
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
  products: { type: Array, default: () => [] },
});
</script>
