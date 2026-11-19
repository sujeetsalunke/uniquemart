<template>
  <AuthenticatedLayout>
    <div class="max-w-5xl mx-auto space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Interactive Quotation Builder & GST Calculator</h1>
          <p class="text-sm text-slate-500 mt-1">Select client, add line items with MOQ checks, branding printing options, and GST split calculation.</p>
        </div>

        <Link href="/quotations" class="text-xs font-semibold text-slate-600 hover:text-slate-900">← Back to Quotations</Link>
      </div>

      <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-6">
        <form @submit.prevent="submitQuotation" class="space-y-6 text-xs">
          <!-- 1. Select Client (Lead or Customer) -->
          <div class="space-y-4">
            <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2">1. Select Target Client</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Select Lead (In Pipeline)</label>
                <select v-model="form.lead_id" @change="onLeadSelect" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500">
                  <option :value="null">-- Select Lead --</option>
                  <option v-for="l in leads" :key="l.id" :value="l.id">{{ l.lead_code }} - {{ l.contact_name }} ({{ l.company_name || 'Individual' }})</option>
                </select>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Select Customer (Existing Client)</label>
                <select v-model="form.customer_id" @change="onCustomerSelect" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500">
                  <option :value="null">-- Select Customer --</option>
                  <option v-for="c in customers" :key="c.id" :value="c.id">{{ c.customer_code }} - {{ c.company_name }}</option>
                </select>
              </div>
            </div>
          </div>

          <!-- 2. Line Items Selector -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
              <h3 class="font-bold text-slate-900 text-sm">2. Quotation Line Items</h3>
              <button type="button" @click="addLineItem" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg text-xs">+ Add Product Item</button>
            </div>

            <div v-for="(item, index) in form.items" :key="index" class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
              <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div class="md:col-span-2">
                  <label class="block font-semibold text-slate-700 mb-1">Product *</label>
                  <select v-model="item.product_id" @change="onProductSelect(index)" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl">
                    <option value="">-- Select Product --</option>
                    <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }} (SKU: {{ p.sku }} | Base: ₹{{ p.selling_price }})</option>
                  </select>
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Quantity *</label>
                  <input v-model.number="item.quantity" type="number" min="1" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Unit Price (₹) *</label>
                  <input v-model.number="item.unit_price" type="number" step="0.01" min="0" required class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                </div>
              </div>

              <!-- Customization Branding & Variant Selection -->
              <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-slate-200/60">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Branding / Printing Method (Optional)</label>
                  <select v-model="item.customization_option_id" @change="onCustomizationSelect(index)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl">
                    <option :value="null">-- No Customization --</option>
                    <option v-for="opt in customizationOptions" :key="opt.id" :value="opt.id">{{ opt.name }} (Setup: ₹{{ opt.setup_cost }} | Unit: ₹{{ opt.unit_cost }}/pc)</option>
                  </select>
                </div>

                <div class="flex items-end justify-between gap-3">
                  <div class="flex-1">
                    <label class="block font-semibold text-slate-700 mb-1">Discount (%)</label>
                    <input v-model.number="item.discount_percent" type="number" step="0.01" min="0" max="100" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                  </div>
                  <button type="button" @click="removeLineItem(index)" class="px-3 py-2 text-rose-600 font-semibold hover:bg-rose-50 rounded-xl">Remove Item</button>
                </div>
              </div>

              <div class="text-[11px] text-slate-500 pt-1">
                HSN: <strong>{{ item.hsn_code }}</strong> | GST: <strong>{{ item.gst_rate }}%</strong>
                <span v-if="item.customization_setup_cost > 0" class="ml-2 text-emerald-700 font-semibold">
                  + Setup Fee: ₹{{ item.customization_setup_cost }} | Print: ₹{{ item.customization_unit_cost }}/pc
                </span>
              </div>
            </div>
          </div>

          <!-- Submit Buttons -->
          <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <Link href="/quotations" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</Link>
            <button type="submit" :disabled="form.processing" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md shadow-emerald-600/20">
              {{ form.processing ? 'Generating Quote...' : 'Generate GST Quotation' }}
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

const props = defineProps({
  leads: { type: Array, default: () => [] },
  customers: { type: Array, default: () => [] },
  products: { type: Array, default: () => [] },
  customizationOptions: { type: Array, default: () => [] },
});

const form = useForm({
  lead_id: null,
  customer_id: null,
  valid_until: new Date(Date.now() + 15 * 86400000).toISOString().split('T')[0],
  terms_and_conditions: '1. 50% Advance with PO, 50% before dispatch. 2. Delivery within 10-12 business days.',
  items: [
    {
      product_id: '',
      variant_id: null,
      customization_option_id: null,
      product_name_snapshot: '',
      sku_snapshot: '',
      quantity: 50,
      unit_price: 350,
      discount_percent: 0,
      customization_setup_cost: 0,
      customization_unit_cost: 0,
      hsn_code: '6105',
      gst_rate: 18.00,
    },
  ],
});

const onLeadSelect = () => {
  if (form.lead_id) form.customer_id = null;
};

const onCustomerSelect = () => {
  if (form.customer_id) form.lead_id = null;
};

const addLineItem = () => {
  form.items.push({
    product_id: '',
    variant_id: null,
    customization_option_id: null,
    product_name_snapshot: '',
    sku_snapshot: '',
    quantity: 50,
    unit_price: 0,
    discount_percent: 0,
    customization_setup_cost: 0,
    customization_unit_cost: 0,
    hsn_code: '6105',
    gst_rate: 18.00,
  });
};

const removeLineItem = (index) => {
  if (form.items.length > 1) {
    form.items.splice(index, 1);
  }
};

const onProductSelect = (index) => {
  const selectedProd = props.products.find(p => p.id === form.items[index].product_id);
  if (selectedProd) {
    form.items[index].product_name_snapshot = selectedProd.name;
    form.items[index].sku_snapshot = selectedProd.sku;
    form.items[index].unit_price = Number(selectedProd.selling_price);
    form.items[index].hsn_code = selectedProd.hsn_code;
    form.items[index].gst_rate = Number(selectedProd.gst_rate);
    form.items[index].quantity = Math.max(selectedProd.moq, form.items[index].quantity);
  }
};

const onCustomizationSelect = (index) => {
  const selectedOpt = props.customizationOptions.find(o => o.id === form.items[index].customization_option_id);
  if (selectedOpt) {
    form.items[index].customization_setup_cost = Number(selectedOpt.setup_cost);
    form.items[index].customization_unit_cost = Number(selectedOpt.unit_cost);
  } else {
    form.items[index].customization_setup_cost = 0;
    form.items[index].customization_unit_cost = 0;
  }
};

const submitQuotation = () => {
  form.post('/quotations');
};
</script>
