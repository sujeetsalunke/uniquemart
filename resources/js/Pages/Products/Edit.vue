<template>
  <AuthenticatedLayout>
    <div class="max-w-4xl mx-auto space-y-6 font-sans">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 uppercase tracking-wider font-heading">
            Edit Catalog Item
          </span>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight font-heading mt-1">
            {{ product.name }}
          </h1>
          <p class="text-xs text-slate-500 mt-0.5 font-mono">SKU: {{ product.sku }}</p>
        </div>

        <Link
          href="/products"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-xs border border-slate-200 shadow-2xs transition-all font-heading"
        >
          <ArrowLeft class="w-3.5 h-3.5 text-slate-400" />
          <span>Back to Catalog</span>
        </Link>
      </div>

      <div class="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-xs space-y-8">
        <form @submit.prevent="submitUpdate" class="space-y-8 text-xs">
          <div v-if="Object.keys(form.errors).length" class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p class="font-bold">Please fix the following validation errors:</p>
            <p v-for="(msg, field) in form.errors" :key="field">• {{ msg }}</p>
          </div>
          <!-- Step 1 -->
          <div class="space-y-4">
            <h3 class="font-bold text-slate-900 text-sm font-heading border-b border-slate-100 pb-3">1. Product Details</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Product Category *</label>
                <select v-model="form.category_id" @change="onCategoryChange" required class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs">
                  <option value="">-- Choose Category --</option>
                  <template v-for="cat in categories" :key="cat.id">
                    <optgroup v-if="cat.children && cat.children.length > 0" :label="cat.name">
                      <option v-for="child in cat.children" :key="child.id" :value="child.id">{{ child.name }}</option>
                    </optgroup>
                    <option v-else :value="cat.id">{{ cat.name }}</option>
                  </template>
                </select>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Brand (Optional)</label>
                <select v-model="form.brand_id" class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs">
                  <option :value="null">-- Unbranded / Generic --</option>
                  <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Product Name *</label>
                <input v-model="form.name" type="text" required class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs" />
                <p v-if="form.errors.name" class="text-rose-600 text-[11px] mt-1">{{ form.errors.name }}</p>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">SKU Code *</label>
                <input v-model="form.sku" type="text" required class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-mono" />
                <p v-if="form.errors.sku" class="text-rose-600 text-[11px] mt-1">{{ form.errors.sku }}</p>
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Unit (UOM)</label>
                  <select v-model="form.uom" class="w-full px-3 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-bold">
                    <option v-for="u in uoms" :key="u.id" :value="u.code">{{ u.name }} ({{ u.code }})</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Min. Order Qty *</label>
                  <input v-model.number="form.moq" type="number" min="1" required class="w-full px-3 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-bold" />
                </div>
              </div>

              <div v-if="activeProfile.show_fabric_spec">
                <label class="block font-semibold text-slate-700 mb-1">Fabric / Material Specification</label>
                <select v-model="form.fabric_id" class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs">
                  <option :value="null">-- Optional --</option>
                  <option v-for="fab in fabrics" :key="fab.id" :value="fab.id">{{ fab.name }} ({{ fab.gsm }})</option>
                </select>
              </div>

              <div :class="activeProfile.show_fabric_spec ? '' : 'sm:col-span-2'">
                <label class="block font-semibold text-slate-700 mb-1">Upload New Primary Photo (Optional)</label>
                <div class="flex items-center gap-3">
                  <input type="file" accept=".jpg,.jpeg,.png,.webp" @change="onPhotoSelect" class="w-full text-xs text-slate-600" />
                  <img v-if="photoPreview || primaryPhotoUrl" :src="photoPreview || primaryPhotoUrl" alt="Product" class="w-11 h-11 rounded-xl object-cover border border-slate-200 shrink-0" />
                </div>
                <div v-if="form.photo" class="mt-2">
                  <label class="block font-semibold text-slate-600 text-[11px] mb-1">New Photo Color Tag</label>
                  <select v-model="form.photo_color" class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs">
                    <option :value="null">-- All Colors / Default --</option>
                    <option v-for="c in colors" :key="c.id" :value="c.name">{{ c.name }}</option>
                  </select>
                </div>
              </div>

              <div v-if="product.media && product.media.length" class="sm:col-span-2 bg-slate-50/80 border border-slate-200 rounded-xl p-3">
                <p class="font-semibold text-slate-700 text-xs mb-2">Gallery Media Color Tags</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                  <div v-for="m in product.media" :key="m.id" class="flex items-center gap-2 bg-white border border-slate-200 rounded-lg p-2">
                    <img :src="m.file_path.startsWith('http') || m.file_path.startsWith('/') ? m.file_path : `/storage/${m.file_path}`" alt="Media" class="w-10 h-10 rounded object-cover shrink-0 border border-slate-100" />
                    <select v-model="form.media_colors[m.id]" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px]">
                      <option value="">-- Default / All --</option>
                      <option v-for="c in colors" :key="c.id" :value="c.name">{{ c.name }}</option>
                    </select>
                  </div>
                </div>
              </div>

              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Specifications / Description</label>
                <textarea v-model="form.short_description" rows="2" class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs"></textarea>
              </div>
            </div>
          </div>

          <!-- Step 2 -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <h3 class="font-bold text-slate-900 text-sm font-heading border-b border-slate-100 pb-3">2. Price & GST</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Purchase Cost (₹) *</label>
                <input v-model.number="form.base_cost" type="number" step="0.01" min="0" required class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-bold" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Selling Price (₹) *</label>
                <input v-model.number="form.selling_price" type="number" step="0.01" min="0" required class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-bold text-emerald-700" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">HSN Code *</label>
                <input v-model="form.hsn_code" type="text" required class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-mono" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">GST Rate (%) *</label>
                <input v-model.number="form.gst_rate" type="number" step="0.01" min="0" max="28" required class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-bold" />
              </div>
            </div>
          </div>

          <!-- Step 3: Variants & Bulk Pricing -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <h3 class="font-bold text-slate-900 text-sm font-heading border-b border-slate-100 pb-3">3. Optional Variants & Bulk Discounts</h3>

            <datalist id="edit-variant-suggestions">
              <option v-for="s in sizes" :key="s.id" :value="s.code">{{ s.name }}</option>
            </datalist>

            <div class="p-4 bg-slate-50/80 border border-slate-200 rounded-2xl space-y-3">
              <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 cursor-pointer font-bold text-slate-800 text-xs">
                  <input v-model="hasVariants" @change="() => { if (hasVariants && !form.variants.length) addVariantRow(); }" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                  <span>Multiple Options (Color / {{ activeProfile.variant_dimension_label || 'Size / Spec' }})</span>
                </label>
                <button v-if="hasVariants" type="button" @click="addVariantRow" class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-bold">+ Add Option</button>
              </div>

              <div v-if="hasVariants" class="space-y-2">
                <div v-for="(v, index) in form.variants" :key="index" class="p-3 bg-white border border-slate-200 rounded-xl grid grid-cols-2 sm:grid-cols-5 gap-2.5 items-end">
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Color</label>
                    <select v-if="colors.length > 0" v-model="v.color" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                      <option value="">Any / Standard</option>
                      <option v-for="c in colors" :key="c.id" :value="c.name">{{ c.name }}</option>
                    </select>
                    <input v-else v-model="v.color" type="text" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">{{ activeProfile.variant_dimension_label || 'Size / Spec' }}</label>
                    <input v-model="v.size" type="text" list="edit-variant-suggestions" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Variant SKU</label>
                    <input v-model="v.variant_sku" type="text" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Extra Price (+₹)</label>
                    <input v-model.number="v.price_modifier" type="number" step="0.01" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold" />
                  </div>
                  <div class="flex items-end gap-2">
                    <div class="flex-1">
                      <label class="block font-semibold text-slate-600 text-[11px] mb-1">Stock</label>
                      <input v-model.number="v.stock_quantity" type="number" min="0" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs" />
                    </div>
                    <button type="button" @click="form.variants.splice(index, 1)" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg">
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <div class="p-4 bg-slate-50/80 border border-slate-200 rounded-2xl space-y-3">
              <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 cursor-pointer font-bold text-slate-800 text-xs">
                  <input v-model="hasBulkPricing" @change="() => { if (hasBulkPricing && !form.bulk_pricing.length) addBulkTierRow(); }" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                  <span>Bulk Quantity Discounts</span>
                </label>
                <button v-if="hasBulkPricing" type="button" @click="addBulkTierRow" class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-bold">+ Add Tier</button>
              </div>

              <div v-if="hasBulkPricing" class="space-y-2">
                <div v-for="(bp, index) in form.bulk_pricing" :key="index" class="p-3 bg-white border border-slate-200 rounded-xl grid grid-cols-2 sm:grid-cols-4 gap-3 items-end">
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Min Qty *</label>
                    <input v-model.number="bp.min_qty" type="number" min="1" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Max Qty</label>
                    <input v-model.number="bp.max_qty" type="number" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Type</label>
                    <select v-model="bp.discount_type" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                      <option value="percentage">Percentage (%)</option>
                      <option value="flat_price">Flat Price (₹)</option>
                    </select>
                  </div>
                  <div class="flex items-end gap-2">
                    <div class="flex-1">
                      <label class="block font-semibold text-slate-600 text-[11px] mb-1">Value *</label>
                      <input v-model.number="bp.discount_value" type="number" step="0.01" min="0" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold" />
                    </div>
                    <button type="button" @click="form.bulk_pricing.splice(index, 1)" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg">
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Website Storefront, Technical Specs & SEO -->
          <div class="p-4 sm:p-5 bg-sky-50/40 border border-sky-200/80 rounded-2xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-sky-100 pb-3">
              <div>
                <h3 class="text-xs font-bold text-sky-900 uppercase tracking-wider">Website Storefront, Specifications &amp; SEO</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Configure occasions, key-value specifications, and search engine metadata for uniqueworldmart.com.</p>
              </div>
              <button
                v-if="activeProfile?.default_spec_labels_json?.length"
                type="button"
                @click="prefillCategorySpecs"
                class="px-3 py-1.5 bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 rounded-xl text-[11px] font-semibold transition-all self-start sm:self-center"
              >
                + Load Category Spec Template
              </button>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 text-xs mb-2">Gifting Occasions</label>
              <div class="flex flex-wrap gap-3">
                <label
                  v-for="occ in occasionOptions"
                  :key="occ"
                  class="inline-flex items-center gap-2 px-3 py-1.5 bg-white border border-slate-200 rounded-xl cursor-pointer text-xs font-medium text-slate-700 hover:border-sky-300"
                >
                  <input type="checkbox" :value="occ" v-model="form.occasions_json" class="rounded border-slate-300 text-sky-600" />
                  <span>{{ occ }}</span>
                </label>
              </div>
            </div>

            <div class="space-y-2">
              <div class="flex items-center justify-between">
                <label class="block font-semibold text-slate-700 text-xs">Technical Specifications</label>
                <button type="button" @click="addSpecRow" class="inline-flex items-center gap-1 px-2.5 py-1 bg-sky-600 hover:bg-sky-500 text-white rounded-lg text-[11px] font-semibold">
                  <Plus class="w-3.5 h-3.5" /> Add Spec
                </button>
              </div>
              <div v-if="specRows.length" class="space-y-2">
                <div v-for="(row, idx) in specRows" :key="idx" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                  <input v-model="row.key" type="text" placeholder="Label (e.g. Capacity, GSM, Material)" class="sm:col-span-5 px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
                  <input v-model="row.value" type="text" placeholder="Value (e.g. 500 ml, 220 GSM, Stainless Steel)" class="sm:col-span-6 px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
                  <button type="button" @click="specRows.splice(idx, 1)" class="sm:col-span-1 p-2 text-rose-500 hover:bg-rose-50 rounded-xl flex items-center justify-center">
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </div>
              <p v-else class="text-[11px] text-slate-400 italic">No custom specifications added yet. Click "Add Spec" to add key-value rows.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-sky-100">
              <div>
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">Website Price Visibility</label>
                <select v-model="form.show_price" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs">
                  <option :value="null">Inherit Global Website Setting</option>
                  <option :value="true">Always Show Price</option>
                  <option :value="false">Hide Price (Show "Price on Request")</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">SEO Meta Title</label>
                <input v-model="form.meta_title" type="text" maxlength="191" placeholder="Custom Printed Corporate Bottle | Unique World" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">SEO Meta Keywords</label>
                <input v-model="form.meta_keywords" type="text" maxlength="255" placeholder="corporate bottle, laser engraved flask, bulk gift" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
              </div>
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">SEO Meta Description</label>
                <textarea v-model="form.meta_description" rows="2" maxlength="500" placeholder="Short search engine description for this product..." class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs"></textarea>
              </div>
            </div>
          </div>

          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <Link href="/products" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs">Cancel</Link>
            <button type="submit" :disabled="form.processing" class="px-6 py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs shadow-md disabled:opacity-50">
              {{ form.processing ? 'Updating...' : 'Save Changes' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Plus, Trash2 } from 'lucide-vue-next';

const props = defineProps({
  product: { type: Object, required: true },
  categories: { type: Array, default: () => [] },
  brands: { type: Array, default: () => [] },
  fabrics: { type: Array, default: () => [] },
  sizes: { type: Array, default: () => [] },
  colors: { type: Array, default: () => [] },
  uoms: { type: Array, default: () => [] },
});

const hasVariants = ref((props.product.variants?.length || 0) > 0);
const hasBulkPricing = ref((props.product.bulk_pricing?.length || 0) > 0);
const photoPreview = ref(null);
const occasionOptions = [
  'Joining Kit',
  'Diwali & Festive',
  'Annual Day',
  'Client Appreciation',
  'Conference & Events',
  'Work From Home',
];
const specRows = ref(
  props.product.specs_json && typeof props.product.specs_json === 'object'
    ? Object.entries(props.product.specs_json).map(([key, value]) => ({ key, value: String(value ?? '') }))
    : []
);

const primaryPhotoUrl = computed(() => {
  const media = props.product.media?.find(m => m.is_primary) || props.product.media?.[0];
  return media ? `/storage/${media.file_path}` : null;
});

const form = useForm({
  _method: 'put',
  name: props.product.name || '',
  sku: props.product.sku || '',
  category_id: props.product.category_id || '',
  brand_id: props.product.brand_id || null,
  hsn_code: props.product.hsn_code || '',
  gst_rate: Number(props.product.gst_rate ?? 18),
  base_cost: Number(props.product.base_cost ?? 0),
  selling_price: Number(props.product.selling_price ?? 0),
  show_price: props.product.show_price === null || props.product.show_price === undefined ? null : Boolean(props.product.show_price),
  moq: Number(props.product.moq ?? 1),
  uom: props.product.uom || 'PCS',
  fabric_id: props.product.fabric_id || null,
  short_description: props.product.short_description || '',
  photo: null,
  photo_color: null,
  media_colors: Object.fromEntries((props.product.media || []).map(m => [m.id, m.color_name || ''])),
  variants: (props.product.variants || []).map(v => ({
    id: v.id,
    variant_sku: v.variant_sku,
    color: v.color || '',
    size: v.size || '',
    price_modifier: Number(v.price_modifier ?? 0),
    stock_quantity: Number(v.stock_quantity ?? 100),
  })),
  bulk_pricing: (props.product.bulk_pricing || []).map(bp => ({
    min_qty: Number(bp.min_qty),
    max_qty: bp.max_qty ? Number(bp.max_qty) : null,
    discount_type: bp.discount_type || 'percentage',
    discount_value: Number(bp.discount_value),
  })),
  specs_json: props.product.specs_json || {},
  occasions_json: Array.isArray(props.product.occasions_json) ? props.product.occasions_json : [],
  meta_title: props.product.meta_title || '',
  meta_description: props.product.meta_description || '',
  meta_keywords: props.product.meta_keywords || '',
});

const activeProfile = computed(() => {
  const targetId = Number(form.category_id);
  for (const parent of props.categories) {
    if (parent.id === targetId) return parent;
    if (parent.children) {
      const child = parent.children.find(c => c.id === targetId);
      if (child) {
        return {
          default_uom: child.default_uom || parent.default_uom || 'PCS',
          show_fabric_spec: child.show_fabric_spec ?? parent.show_fabric_spec ?? false,
          variant_dimension_label: child.variant_dimension_label || parent.variant_dimension_label || 'Size / Spec',
        };
      }
    }
  }
  return { default_uom: 'PCS', show_fabric_spec: false, variant_dimension_label: 'Size / Spec' };
});

const onCategoryChange = () => {
  if (!activeProfile.value.show_fabric_spec) form.fabric_id = null;
};

const onPhotoSelect = (event) => {
  const file = event.target.files[0];
  form.photo = file || null;
  photoPreview.value = file ? URL.createObjectURL(file) : null;
};

const addVariantRow = () => {
  form.variants.push({ variant_sku: '', color: '', size: '', price_modifier: 0, stock_quantity: 100 });
};

const addBulkTierRow = () => {
  form.bulk_pricing.push({ min_qty: 100, max_qty: null, discount_type: 'percentage', discount_value: 5 });
};

const addSpecRow = () => {
  specRows.value.push({ key: '', value: '' });
};

const prefillCategorySpecs = () => {
  const labels = activeProfile.value?.default_spec_labels_json || [];
  const existingKeys = new Set(specRows.value.map(r => r.key.trim().toLowerCase()));
  for (const label of labels) {
    if (!existingKeys.has(String(label).trim().toLowerCase())) {
      specRows.value.push({ key: String(label), value: '' });
    }
  }
};

const submitUpdate = () => {
  if (!hasVariants.value) form.variants = [];
  if (!hasBulkPricing.value) form.bulk_pricing = [];

  const specsObj = {};
  for (const row of specRows.value) {
    const k = (row.key || '').trim();
    const v = (row.value || '').trim();
    if (k && v) specsObj[k] = v;
  }
  form.specs_json = specsObj;

  form.post(`/products/${props.product.id}`, {
    forceFormData: true,
  });
};
</script>
