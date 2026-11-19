<template>
  <AuthenticatedLayout>
    <div class="max-w-4xl mx-auto space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Add New Merchandise Product</h1>
          <p class="text-sm text-slate-500 mt-1">Fill specs, taxation, bulk pricing tiers, and variant options.</p>
        </div>

        <Link href="/products" class="text-xs font-semibold text-slate-600 hover:text-slate-900">← Back to Products</Link>
      </div>

      <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-6">
        <form @submit.prevent="submitProduct" class="space-y-6 text-xs">
          <!-- Step 1: Basic Information -->
          <div class="space-y-4">
            <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2">1. Basic Information</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Product Name *</label>
                <input v-model="form.name" type="text" required placeholder="e.g. Premium Cotton Polo T-Shirt" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">SKU Code *</label>
                <input v-model="form.sku" type="text" required placeholder="e.g. TSH-POLO-001" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Category *</label>
              <select v-model="form.category_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500">
                <option value="">-- Select Category --</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
              </select>
            </div>
          </div>

          <!-- Step 2: Pricing & GST -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2">2. Pricing, HSN & GST</h3>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Base Cost (₹) *</label>
                <input v-model.number="form.base_cost" type="number" step="0.01" min="0" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Selling Price (₹) *</label>
                <input v-model.number="form.selling_price" type="number" step="0.01" min="0" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">MOQ (pcs) *</label>
                <input v-model.number="form.moq" type="number" min="1" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">HSN Code *</label>
                <input v-model="form.hsn_code" type="text" required placeholder="e.g. 6105" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>
            </div>
          </div>

          <!-- Step 3: Product Variants Builder -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
              <h3 class="font-bold text-slate-900 text-sm">3. Product Variants (Color / Size Options)</h3>
              <button type="button" @click="addVariantRow" class="px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-[11px]">+ Add Variant</button>
            </div>

            <div v-for="(v, index) in form.variants" :key="index" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
              <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                <div>
                  <label class="block font-semibold text-slate-700 mb-0.5">Color</label>
                  <input v-model="v.color" type="text" placeholder="e.g. Navy Blue" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-0.5">Size</label>
                  <input v-model="v.size" type="text" placeholder="e.g. XL" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-0.5">Variant SKU</label>
                  <input v-model="v.variant_sku" type="text" placeholder="e.g. TSH-POLO-NAVY-XL" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-0.5">Price Modifier (+₹)</label>
                  <input v-model.number="v.price_modifier" type="number" step="0.01" placeholder="0.00" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg" />
                </div>
                <div class="flex items-end justify-between gap-2">
                  <div class="flex-1">
                    <label class="block font-semibold text-slate-700 mb-0.5">Stock Qty</label>
                    <input v-model.number="v.stock_quantity" type="number" min="0" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg" />
                  </div>
                  <button type="button" @click="removeVariantRow(index)" class="p-1.5 text-rose-600 font-bold hover:bg-rose-50 rounded-lg">✕</button>
                </div>
              </div>
            </div>
            <div v-if="!form.variants.length" class="text-slate-400 italic text-[11px]">No variants added yet. Click "+ Add Variant" if this product has size/color options.</div>
          </div>

          <!-- Step 4: Bulk Quantity Tier Pricing Matrix -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
              <h3 class="font-bold text-slate-900 text-sm">4. Bulk Quantity Tier Pricing Matrix</h3>
              <button type="button" @click="addBulkPricingRow" class="px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-[11px]">+ Add Discount Tier</button>
            </div>

            <div v-for="(bp, index) in form.bulk_pricing" :key="index" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
              <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                <div>
                  <label class="block font-semibold text-slate-700 mb-0.5">Min Qty *</label>
                  <input v-model.number="bp.min_qty" type="number" min="1" required class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-0.5">Max Qty (Blank = ∞)</label>
                  <input v-model.number="bp.max_qty" type="number" min="1" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-0.5">Discount Type</label>
                  <select v-model="bp.discount_type" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">
                    <option value="percentage">Percentage (%)</option>
                    <option value="flat_price">Flat Price (₹/pc)</option>
                  </select>
                </div>
                <div class="flex items-end justify-between gap-2">
                  <div class="flex-1">
                    <label class="block font-semibold text-slate-700 mb-0.5">Discount Value *</label>
                    <input v-model.number="bp.discount_value" type="number" step="0.01" min="0" required class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg" />
                  </div>
                  <button type="button" @click="removeBulkPricingRow(index)" class="p-1.5 text-rose-600 font-bold hover:bg-rose-50 rounded-lg">✕</button>
                </div>
              </div>
            </div>
            <div v-if="!form.bulk_pricing.length" class="text-slate-400 italic text-[11px]">No bulk tier discounts added yet. Click "+ Add Discount Tier" for wholesale pricing.</div>
          </div>

          <!-- Submit Buttons -->
          <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <Link href="/products" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</Link>
            <button type="submit" :disabled="form.processing" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md shadow-emerald-600/20">
              {{ form.processing ? 'Creating Product...' : 'Save Product' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
  categories: { type: Array, default: () => [] },
  customizationOptions: { type: Array, default: () => [] },
});

const form = useForm({
  name: '',
  sku: '',
  category_id: '',
  hsn_code: '6105',
  gst_rate: 18.00,
  base_cost: 150,
  selling_price: 350,
  moq: 50,
  short_description: '',
  variants: [],
  bulk_pricing: [],
});

const addVariantRow = () => {
  form.variants.push({
    color: '',
    size: '',
    variant_sku: '',
    price_modifier: 0.00,
    stock_quantity: 100,
  });
};

const removeVariantRow = (index) => {
  form.variants.splice(index, 1);
};

const addBulkPricingRow = () => {
  form.bulk_pricing.push({
    min_qty: 100,
    max_qty: 500,
    discount_type: 'percentage',
    discount_value: 10.00,
  });
};

const removeBulkPricingRow = (index) => {
  form.bulk_pricing.splice(index, 1);
};

const submitProduct = () => {
  form.post('/products');
};
</script>
