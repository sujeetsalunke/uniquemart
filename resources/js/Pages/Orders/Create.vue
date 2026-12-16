<template>
  <AuthenticatedLayout>
    <div class="max-w-5xl mx-auto space-y-6 font-sans">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-black text-slate-900 font-heading">Create Confirmed Order</h1>
          <p class="text-xs text-slate-500 mt-1">Convert an accepted quotation or enter a direct purchase order.</p>
        </div>
        <Link href="/orders" class="px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50">
          ← Back to Orders
        </Link>
      </div>

      <!-- Mode Switcher -->
      <div class="bg-white border border-slate-200 rounded-2xl p-2 inline-flex gap-2 shadow-2xs">
        <button
          type="button"
          @click="switchMode('quotation')"
          :class="['px-4 py-2 rounded-xl text-xs font-bold transition-all', mode === 'quotation' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100']"
        >
          Convert from Accepted Quotation
        </button>
        <button
          type="button"
          @click="switchMode('direct')"
          :class="['px-4 py-2 rounded-xl text-xs font-bold transition-all', mode === 'direct' ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100']"
        >
          Direct PO Entry
        </button>
      </div>

      <form @submit.prevent="submitOrder" class="space-y-6">
        <div v-if="Object.keys(form.errors).length" class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
          <p class="font-bold">Please fix the following order errors:</p>
          <p v-for="(msg, field) in form.errors" :key="field">• {{ msg }}</p>
        </div>
        <!-- Source Selection Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs space-y-4">
          <div v-if="mode === 'quotation'">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Select Accepted Quotation *</label>
            <select
              v-model="form.quotation_id"
              @change="onQuotationChange"
              class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
              required
            >
              <option value="">-- Choose Accepted Quotation --</option>
              <option v-for="q in availableQuotations" :key="q.id" :value="q.id">
                {{ q.quotation_number }} (v{{ q.version_number }}) — {{ q.customer?.company_name || q.lead?.company_name || q.lead?.contact_name }} — ₹{{ Number(q.total_amount).toLocaleString('en-IN') }}
              </option>
            </select>
            <p v-if="form.errors.quotation_id" class="text-xs text-rose-600 mt-1">{{ form.errors.quotation_id }}</p>
          </div>

          <div v-else>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Select Customer Account *</label>
            <select
              v-model="form.customer_id"
              @change="onCustomerChange"
              class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
              required
            >
              <option value="">-- Choose Active Customer --</option>
              <option v-for="c in customers" :key="c.id" :value="c.id">
                {{ c.customer_code }} — {{ c.company_name }} ({{ c.contact_person }})
              </option>
            </select>
            <p v-if="form.errors.customer_id" class="text-xs text-rose-600 mt-1">{{ form.errors.customer_id }}</p>
          </div>

          <!-- PO & Production Preferences -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Client PO Number</label>
              <input v-model="form.po_number" type="text" placeholder="e.g. PO/2026-27/104" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">PO Date</label>
              <input v-model="form.po_date" type="date" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Target Dispatch Date</label>
              <input v-model="form.target_dispatch_date" type="date" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 items-center">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Order Type</label>
              <select v-model="form.order_type" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                <option value="custom">Custom Branded Merchandise</option>
                <option value="stock">Plain Stock Order (Fast Track)</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Upload PO Copy (Optional PDF/Image)</label>
              <input type="file" @input="form.po_document = $event.target.files[0]" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-600" />
            </div>
            <div class="pt-4">
              <label class="inline-flex items-center gap-2 cursor-pointer">
                <input v-model="form.require_artwork_approval" type="checkbox" class="rounded border-slate-300 text-sky-600 focus:ring-sky-500" />
                <span class="text-xs font-semibold text-slate-700">Track Artwork Approval (Optional)</span>
              </label>
            </div>
          </div>
        </div>

        <!-- Direct Items Builder (only in Direct PO mode) -->
        <div v-if="mode === 'direct'" class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Order Line Items</h3>
            <button type="button" @click="addLineItem" class="px-3 py-1.5 bg-sky-50 text-sky-700 hover:bg-sky-100 rounded-lg text-xs font-bold">
              + Add Item
            </button>
          </div>

          <div v-for="(item, idx) in form.items" :key="idx" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end bg-slate-50 p-3 rounded-xl border border-slate-200/70">
            <div class="sm:col-span-4">
              <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Product *</label>
              <select v-model="item.product_id" @change="onProductSelect(item)" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-200 rounded-lg" required>
                <option value="">-- Select Product --</option>
                <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }} ({{ p.sku }})</option>
              </select>
            </div>
            <div class="sm:col-span-3">
              <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Print Position</label>
              <select v-model="item.print_position_name" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-200 rounded-lg">
                <option value="">None / Plain</option>
                <option v-for="pos in printPositions" :key="pos.id" :value="pos.name">{{ pos.name }}</option>
              </select>
            </div>
            <div class="sm:col-span-2">
              <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Qty *</label>
              <input v-model.number="item.quantity" type="number" min="1" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-200 rounded-lg" required />
            </div>
            <div class="sm:col-span-2">
              <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Rate (₹) *</label>
              <input v-model.number="item.unit_price" type="number" step="0.01" min="0" class="w-full px-2.5 py-2 text-xs bg-white border border-slate-200 rounded-lg" required />
            </div>
            <div class="sm:col-span-1 text-right">
              <button v-if="form.items.length > 1" type="button" @click="form.items.splice(idx, 1)" class="px-2 py-2 text-rose-600 hover:bg-rose-50 rounded-lg text-xs font-bold">
                ✕
              </button>
            </div>
          </div>
        </div>

        <!-- Delivery Address -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs space-y-4">
          <h3 class="text-sm font-bold text-slate-900">Delivery & Special Instructions</h3>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
              <label class="block text-xs font-bold text-slate-700 mb-1">Delivery Address</label>
              <input v-model="form.delivery_address" type="text" placeholder="Auto-filled from Customer / Quotation if left blank" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Delivery Pincode</label>
              <input v-model="form.delivery_pincode" type="text" maxlength="10" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Special Production / Packing Instructions</label>
            <textarea v-model="form.special_instructions" rows="2" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl"></textarea>
          </div>
        </div>

        <div class="flex justify-end">
          <button
            type="submit"
            :disabled="form.processing"
            class="px-6 py-3 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs shadow-md shadow-sky-600/20 transition-all disabled:opacity-50"
          >
            {{ form.processing ? 'Creating Order...' : 'Confirm & Generate Order →' }}
          </button>
        </div>
      </form>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  acceptedQuotations: { type: Array, default: () => [] },
  customers: { type: Array, default: () => [] },
  products: { type: Array, default: () => [] },
  printPositions: { type: Array, default: () => [] },
  initialQuotation: { type: Object, default: null },
});

const mode = ref(props.initialQuotation || props.acceptedQuotations.length > 0 ? 'quotation' : 'direct');

const availableQuotations = computed(() => {
  if (props.initialQuotation && !props.acceptedQuotations.some(q => q.id === props.initialQuotation.id)) {
    return [props.initialQuotation, ...props.acceptedQuotations];
  }
  return props.acceptedQuotations;
});

const form = useForm({
  quotation_id: props.initialQuotation?.id || '',
  customer_id: props.initialQuotation?.customer_id || '',
  po_number: '',
  po_date: new Date().toISOString().slice(0, 10),
  po_document: null,
  order_type: 'custom',
  require_artwork_approval: false,
  target_dispatch_date: '',
  delivery_address: props.initialQuotation?.customer?.shipping_address || props.initialQuotation?.customer?.billing_address || '',
  delivery_city: props.initialQuotation?.customer?.city || '',
  delivery_pincode: props.initialQuotation?.customer?.pincode || '',
  special_instructions: '',
  items: [
    { product_id: '', product_name_snapshot: '', sku_snapshot: '', uom: 'PCS', print_position_name: '', quantity: 50, unit_price: 0, hsn_code: '6105', gst_rate: 18 },
  ],
});

const switchMode = (newMode) => {
  mode.value = newMode;
  if (newMode === 'direct') {
    form.quotation_id = '';
  } else {
    form.customer_id = '';
  }
};

const onQuotationChange = () => {
  const q = availableQuotations.value.find(item => item.id === Number(form.quotation_id));
  if (q && q.customer) {
    form.delivery_address = q.customer.shipping_address || q.customer.billing_address || '';
    form.delivery_city = q.customer.city || '';
    form.delivery_pincode = q.customer.pincode || '';
  }
};

const onCustomerChange = () => {
  const c = props.customers.find(item => item.id === Number(form.customer_id));
  if (c) {
    form.delivery_address = c.shipping_address || c.billing_address || '';
    form.delivery_city = c.city || '';
    form.delivery_pincode = c.pincode || '';
  }
};

const addLineItem = () => {
  form.items.push({ product_id: '', product_name_snapshot: '', sku_snapshot: '', uom: 'PCS', print_position_name: '', quantity: 50, unit_price: 0, hsn_code: '6105', gst_rate: 18 });
};

const onProductSelect = (item) => {
  const p = props.products.find(prod => prod.id === Number(item.product_id));
  if (p) {
    item.product_name_snapshot = p.name;
    item.sku_snapshot = p.sku;
    item.uom = p.uom || 'PCS';
    item.unit_price = Number(p.selling_price || 0);
    item.hsn_code = p.hsn_code || '6105';
    item.gst_rate = Number(p.gst_rate || 18);
  }
};

const submitOrder = () => {
  form
    .transform((data) => {
      if (mode.value === 'quotation') {
        const { items, ...rest } = data;
        return rest;
      }
      return data;
    })
    .post('/orders', {
      forceFormData: true,
    });
};
</script>
