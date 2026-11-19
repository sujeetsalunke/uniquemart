<template>
  <AuthenticatedLayout>
    <div class="max-w-4xl mx-auto space-y-6 font-sans">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider font-heading">
              Catalog Creator
            </span>
            <span class="text-xs text-slate-400">• B2B Merchandise Item</span>
          </div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight font-heading mt-1">
            Add New Merchandise Product
          </h1>
          <p class="text-xs text-slate-500 mt-0.5">
            Define item specifications, taxation, variants matrix, and volume-based bulk discounts.
          </p>
        </div>

        <Link
          href="/products"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-xs border border-slate-200 shadow-2xs transition-all font-heading"
        >
          <ArrowLeft class="w-3.5 h-3.5 text-slate-400" />
          <span>Back to Catalog</span>
        </Link>
      </div>

      <!-- Main Form Card -->
      <div class="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-xs space-y-8">
        <form @submit.prevent="submitProduct" class="space-y-8 text-xs">
          <!-- Step 1: Basic Information -->
          <div class="space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
              <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs font-heading">
                1
              </div>
              <h3 class="font-bold text-slate-900 text-sm font-heading">Basic Product Information</h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Product Name *</label>
                <input
                  v-model="form.name"
                  type="text"
                  required
                  placeholder="e.g. Premium Cotton Polo T-Shirt"
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Base SKU Code *</label>
                <input
                  v-model="form.sku"
                  type="text"
                  required
                  placeholder="e.g. TSH-POLO-001"
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 font-mono"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Product Category *</label>
                <select
                  v-model="form.category_id"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                >
                  <option value="">-- Select Product Category --</option>
                  <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                    {{ cat.name }}
                  </option>
                </select>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Minimum Order Quantity (MOQ pcs) *</label>
                <input
                  v-model.number="form.moq"
                  type="number"
                  min="1"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 font-bold"
                />
              </div>

              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Short Product Description (Optional)</label>
                <textarea
                  v-model="form.short_description"
                  rows="2"
                  placeholder="e.g. 220 GSM bio-washed honeycomb cotton pique with ribbed collar."
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                ></textarea>
              </div>
            </div>
          </div>

          <!-- Step 2: Commercial Pricing, Margin & GST -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
              <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs font-heading">
                2
              </div>
              <h3 class="font-bold text-slate-900 text-sm font-heading">Commercial Pricing, Profit Margin & GST</h3>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Procurement Cost (₹) *</label>
                <input
                  v-model.number="form.base_cost"
                  type="number"
                  step="0.01"
                  min="0"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-bold"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Standard Selling Price (₹) *</label>
                <input
                  v-model.number="form.selling_price"
                  type="number"
                  step="0.01"
                  min="0"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-bold text-emerald-700"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">HSN Code *</label>
                <input
                  v-model="form.hsn_code"
                  type="text"
                  required
                  placeholder="e.g. 6105"
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-mono"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">GST Tax Rate (%) *</label>
                <select
                  v-model.number="form.gst_rate"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-bold"
                >
                  <option :value="5">5% (Fabrics / Basic)</option>
                  <option :value="12">12% (Leather / Paper)</option>
                  <option :value="18">18% (Apparel / Electronics)</option>
                  <option :value="28">28% (Luxury / Metal)</option>
                </select>
              </div>
            </div>

            <!-- Profit Margin Indicator -->
            <div class="p-3 bg-emerald-50/60 border border-emerald-100 rounded-2xl flex items-center justify-between text-xs">
              <span class="text-slate-600">Calculated Gross Profit Margin:</span>
              <span class="font-bold text-emerald-800 font-heading">
                {{ profitMargin.toFixed(1) }}% (₹{{ (form.selling_price - form.base_cost).toFixed(2) }}/pc)
              </span>
            </div>
          </div>

          <!-- Step 3: Product Variants Builder -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs font-heading">
                  3
                </div>
                <h3 class="font-bold text-slate-900 text-sm font-heading">Product Variants (Color / Size Matrix)</h3>
              </div>

              <button
                type="button"
                @click="addVariantRow"
                class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl text-xs font-heading transition-all"
              >
                <Plus class="w-3.5 h-3.5" />
                <span>Add Variant</span>
              </button>
            </div>

            <div class="space-y-2.5">
              <div
                v-for="(v, index) in form.variants"
                :key="index"
                class="p-3 bg-slate-50/80 border border-slate-200 rounded-2xl space-y-2"
              >
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Color Shade</label>
                    <input
                      v-model="v.color"
                      type="text"
                      placeholder="e.g. Navy Blue"
                      class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs"
                    />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Size Option</label>
                    <input
                      v-model="v.size"
                      type="text"
                      placeholder="e.g. XL"
                      class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs"
                    />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Variant SKU</label>
                    <input
                      v-model="v.variant_sku"
                      type="text"
                      placeholder="Auto or Custom"
                      class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-mono"
                    />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Price Modifier (+₹)</label>
                    <input
                      v-model.number="v.price_modifier"
                      type="number"
                      step="0.01"
                      placeholder="0.00"
                      class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-bold"
                    />
                  </div>
                  <div class="flex items-end justify-between gap-2">
                    <div class="flex-1">
                      <label class="block font-semibold text-slate-600 text-[11px] mb-1">Stock Qty</label>
                      <input
                        v-model.number="v.stock_quantity"
                        type="number"
                        min="0"
                        class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs"
                      />
                    </div>
                    <button
                      type="button"
                      @click="removeVariantRow(index)"
                      class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg"
                    >
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Step 4: Bulk Volume Tier Pricing Matrix -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs font-heading">
                  4
                </div>
                <div>
                  <h3 class="font-bold text-slate-900 text-sm font-heading">Bulk Volume Tier Pricing Matrix</h3>
                  <p class="text-[11px] text-slate-400">Offer automated quantity discount incentives for high-volume orders.</p>
                </div>
              </div>

              <button
                type="button"
                @click="addBulkRow"
                class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl text-xs font-heading transition-all"
              >
                <Plus class="w-3.5 h-3.5" />
                <span>Add Tier</span>
              </button>
            </div>

            <div class="space-y-2.5">
              <div
                v-for="(bp, index) in form.bulk_pricing"
                :key="index"
                class="p-3 bg-slate-50/80 border border-slate-200 rounded-2xl flex items-center justify-between gap-3 text-xs"
              >
                <div class="grid grid-cols-3 gap-3 flex-1">
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Min Qty (pcs)</label>
                    <input
                      v-model.number="bp.min_qty"
                      type="number"
                      min="1"
                      class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-bold"
                    />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Max Qty (or Leave Blank for +)</label>
                    <input
                      v-model.number="bp.max_qty"
                      type="number"
                      placeholder="Unlimited"
                      class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs"
                    />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Discount (% Off)</label>
                    <input
                      v-model.number="bp.discount_value"
                      type="number"
                      step="0.01"
                      min="0"
                      max="100"
                      class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-bold text-emerald-700"
                    />
                  </div>
                </div>

                <button
                  type="button"
                  @click="removeBulkRow(index)"
                  class="p-2 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg"
                >
                  <Trash2 class="w-4 h-4" />
                </button>
              </div>
            </div>
          </div>

          <!-- Form Actions Footer -->
          <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-100">
            <Link
              href="/products"
              class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs font-heading transition-all"
            >
              Cancel
            </Link>
            <button
              type="submit"
              :disabled="form.processing"
              class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/25 font-heading disabled:opacity-50"
            >
              {{ form.processing ? 'Saving Merchandise Item...' : 'Save Product to Master Catalog ➔' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  categories: { type: Array, default: () => [] },
  customizationOptions: { type: Array, default: () => [] },
});

const form = useForm({
  name: '',
  sku: '',
  category_id: props.categories[0]?.id || '',
  hsn_code: '6105',
  gst_rate: 18,
  base_cost: 180,
  selling_price: 320,
  moq: 50,
  short_description: '',
  variants: [
    { variant_sku: '', color: 'White', size: 'M', price_modifier: 0, stock_quantity: 100 },
    { variant_sku: '', color: 'White', size: 'L', price_modifier: 0, stock_quantity: 100 },
  ],
  bulk_pricing: [
    { min_qty: 100, max_qty: 499, discount_type: 'percentage', discount_value: 8 },
    { min_qty: 500, max_qty: null, discount_type: 'percentage', discount_value: 15 },
  ],
});

const profitMargin = computed(() => {
  if (!form.selling_price || form.selling_price <= 0) return 0;
  return ((form.selling_price - form.base_cost) / form.selling_price) * 100;
});

const addVariantRow = () => {
  form.variants.push({
    variant_sku: '',
    color: '',
    size: 'M',
    price_modifier: 0,
    stock_quantity: 50,
  });
};

const removeVariantRow = (index) => {
  form.variants.splice(index, 1);
};

const addBulkRow = () => {
  form.bulk_pricing.push({
    min_qty: 100,
    max_qty: null,
    discount_type: 'percentage',
    discount_value: 10,
  });
};

const removeBulkRow = (index) => {
  form.bulk_pricing.splice(index, 1);
};

const submitProduct = () => {
  form.post('/products');
};
</script>
