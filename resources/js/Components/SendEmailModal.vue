<template>
  <UiModal :modelValue="show" @update:modelValue="(val) => { if (!val) $emit('close'); }" title="Send Email" maxWidth="2xl">
    <form @submit.prevent="submit" class="space-y-4 text-xs">
      <p v-if="form.errors.quotation_id" role="alert" class="text-rose-700">{{ form.errors.quotation_id }}</p>
      <p v-if="form.errors.send" role="alert" class="text-rose-700">{{ form.errors.send }}</p>
      <!-- Template Quick Select -->
      <div v-if="templates.length || centerTemplate || publishedTemplates.length">
        <label class="block font-semibold text-slate-700 mb-1">Choose Email Template (Optional)</label>
        <select
          v-model="selectedTemplateId"
          @change="applyTemplate"
          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:border-sky-500"
        >
          <option value="">-- Custom Email --</option>
          <option v-if="centerTemplate" value="center">Email Center: Published Quotation PDF</option>
          <option v-for="t in publishedTemplates" :key="t.version_id" :value="'center:' + t.version_id">
            Email Center: {{ t.key.replaceAll('_', ' ') }}
          </option>
          <option v-for="t in templates" :key="t.id" :value="t.id">
            {{ t.name }} ({{ t.category }})
          </option>
        </select>
      </div>
      <p v-if="centerLoading" class="text-slate-500">Checking published quotation template…</p>
      <p v-if="form.email_center_version_id" class="text-slate-600">This email is queued. Check Email Center for its status.</p>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">To Email *</label>
          <input
            v-model="form.to_email"
            type="email"
            required
            placeholder="client@company.com"
            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-sky-500"
          />
          <p v-if="form.errors.to_email" class="text-[11px] text-rose-600 mt-0.5">{{ form.errors.to_email }}</p>
        </div>

        <div>
          <label class="block font-semibold text-slate-700 mb-1">CC Email (Optional)</label>
          <input
            v-model="form.cc_email"
            type="email"
            placeholder="manager@company.com"
            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-sky-500"
          />
        </div>
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Subject *</label>
        <input
          v-model="form.subject"
          type="text"
          required
          placeholder="Email subject..."
          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-sky-500 font-semibold"
        />
      </div>

      <div>
        <label class="block font-semibold text-slate-700 mb-1">Message Body *</label>
        <textarea
          v-model="form.body_html"
          rows="7"
          required
          placeholder="Write your message..."
          class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-sky-500 leading-relaxed"
        ></textarea>
        <p class="text-[10px] text-slate-400 mt-1">Supports simple HTML tags (&lt;p&gt;, &lt;strong&gt;, &lt;br&gt;) or plain text.</p>
      </div>

      <!-- PDF Attachments -->
      <div class="p-3 bg-sky-50/70 border border-sky-200/80 rounded-xl flex flex-wrap items-center gap-4">
        <span class="font-bold text-slate-800 text-[11px]">Attachments:</span>
        <label v-if="quotationId" class="flex items-center gap-2 cursor-pointer text-slate-700 font-medium">
          <input v-model="form.attach_quotation_pdf" type="checkbox" disabled class="w-4 h-4 text-sky-600 rounded" />
          <span>Attach Quotation PDF</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer text-slate-700 font-medium">
          <input v-model="form.attach_catalog_pdf" type="checkbox" :disabled="publishedTemplates.some(t => t.key === 'catalog_pdf' && t.version_id === form.email_center_version_id)" class="w-4 h-4 text-sky-600 rounded" />
          <span>Attach Product Catalog PDF</span>
        </label>
      </div>

      <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
        <button
          type="button"
          @click="$emit('close')"
          class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50"
        >
          Cancel
        </button>
        <button
          type="submit"
          :disabled="form.processing || centerLoading"
          class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-bold shadow-sm disabled:opacity-50"
        >
          {{ form.processing ? 'Sending Email...' : 'Send Email Now' }}
        </button>
      </div>
    </form>
  </UiModal>
</template>

<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import axios from 'axios';
import UiModal from '@/Components/Ui/UiModal.vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  templates: { type: Array, default: () => [] },
  defaultTo: { type: String, default: '' },
  defaultCategory: { type: String, default: '' },
  mergeVars: { type: Object, default: () => ({}) },
  leadId: { type: Number, default: null },
  customerId: { type: Number, default: null },
  quotationId: { type: Number, default: null },
  orderId: { type: Number, default: null },
  defaultAttachQuotation: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'sent']);

const selectedTemplateId = ref('');
const centerTemplate = ref(null);
const publishedTemplates = ref([]);
const centerLoading = ref(false);
let centerRequestId = null;
let loadSequence = 0;

function requestUuid() {
  if (globalThis.crypto?.randomUUID) return globalThis.crypto.randomUUID();
  const bytes = globalThis.crypto.getRandomValues(new Uint8Array(16));
  bytes[6] = (bytes[6] & 15) | 64;
  bytes[8] = (bytes[8] & 63) | 128;
  const hex = Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');
  return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

const form = useForm({
  to_email: props.defaultTo || '',
  cc_email: '',
  subject: '',
  body_html: '',
  lead_id: props.leadId,
  customer_id: props.customerId,
  quotation_id: props.quotationId,
  order_id: props.orderId,
  template_id: null,
  attach_quotation_pdf: props.defaultAttachQuotation,
  attach_catalog_pdf: false,
  email_center_version_id: null,
  request_id: null,
});

const mergeText = (str, html = false) => {
  if (!str) return '';
  let out = String(str);
  Object.entries(props.mergeVars || {}).forEach(([k, v]) => {
    const value = String(v ?? '');
    const escaped = html ? value.replaceAll('&', '&amp;').replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#39;') : value;
    out = out.replaceAll(`{{${k}}}`, escaped);
  });
  return out;
};

const applyTemplate = () => {
  form.email_center_version_id = null;
  form.request_id = null;
  if (selectedTemplateId.value === 'center' && centerTemplate.value) {
    form.template_id = null;
    form.subject = centerTemplate.value.subject;
    form.body_html = centerTemplate.value.body_html;
    form.email_center_version_id = centerTemplate.value.version_id;
    form.request_id = centerRequestId;
    return;
  }
  const published = publishedTemplates.value.find(t => selectedTemplateId.value === 'center:' + t.version_id);
  if (published) {
    form.template_id = null;
    form.subject = published.subject;
    form.body_html = published.body_html;
    form.email_center_version_id = published.version_id;
    form.request_id = centerRequestId;
    form.attach_catalog_pdf = published.key === 'catalog_pdf';
    return;
  }
  const tpl = props.templates.find((t) => Number(t.id) === Number(selectedTemplateId.value));
  if (!tpl) {
    form.template_id = null;
    return;
  }
  form.template_id = tpl.id;
  form.subject = mergeText(tpl.subject);
  const body = props.quotationId
    ? String(tpl.body_html || '').replace(/<p\b[^>]*>(?:(?!<\/p>)[\s\S])*?\{\{public_quote_url\}\}(?:(?!<\/p>)[\s\S])*?<\/p>/gi, '').replaceAll('{{public_quote_url}}', '')
    : tpl.body_html;
  form.body_html = mergeText(body, true);
};

watch(() => props.show, async (opened) => {
  const sequence = ++loadSequence;
  centerTemplate.value = null;
  publishedTemplates.value = [];
  centerLoading.value = false;
  if (opened) {
    form.reset();
    form.clearErrors();
    selectedTemplateId.value = '';
    centerRequestId = null;
    form.to_email = props.defaultTo || '';
    form.lead_id = props.leadId;
    form.customer_id = props.customerId;
    form.quotation_id = props.quotationId;
    form.order_id = props.orderId;
    form.attach_quotation_pdf = !!props.quotationId || props.defaultAttachQuotation;
    if (props.defaultCategory && props.templates.length) {
      const match = props.templates.find((t) => t.category === props.defaultCategory);
      if (match) {
        selectedTemplateId.value = match.id;
        applyTemplate();
      }
    }
    if (props.quotationId) {
      const initial = [selectedTemplateId.value, form.subject, form.body_html];
      centerLoading.value = true;
      try {
        const { data } = await axios.get('/emails/quotation-template/' + props.quotationId);
        if (sequence !== loadSequence || !data.template) return;
        centerTemplate.value = data.template;
        centerRequestId = requestUuid();
        if (initial[0] === selectedTemplateId.value && initial[1] === form.subject && initial[2] === form.body_html) {
          selectedTemplateId.value = 'center';
          applyTemplate();
        }
      } catch {
        centerTemplate.value = null;
        // Keep the existing email form available if the published template cannot be loaded.
      } finally {
        if (sequence === loadSequence) centerLoading.value = false;
      }
    } else if (props.leadId || props.customerId || props.orderId) {
      const initial = [selectedTemplateId.value, form.subject, form.body_html];
      centerLoading.value = true;
      try {
        const { data } = await axios.get('/emails/center-templates', { params: {
          lead_id: props.leadId || undefined, customer_id: props.customerId || undefined, order_id: props.orderId || undefined,
        } });
        if (sequence !== loadSequence || !data.templates.length) return;
        centerRequestId = requestUuid();
        publishedTemplates.value = data.templates;
        const preferred = data.templates.find(t => t.key === (props.orderId ? 'order_confirmation' : 'manual_email'));
        if (preferred && initial[0] === selectedTemplateId.value && initial[1] === form.subject && initial[2] === form.body_html) {
          selectedTemplateId.value = 'center:' + preferred.version_id;
          applyTemplate();
        }
      } catch {
        publishedTemplates.value = [];
      } finally {
        if (sequence === loadSequence) centerLoading.value = false;
      }
    }
  }
}, { immediate: true });

const submit = () => {
  form.post('/emails/send', {
    preserveScroll: true,
    onSuccess: () => {
      emit('sent');
      emit('close');
    },
  });
};
</script>
