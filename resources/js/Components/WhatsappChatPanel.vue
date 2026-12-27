<template>
  <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
      <div>
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider font-heading flex items-center gap-2">
          <span>💬</span> 2-Way WhatsApp Conversation ({{ messages.length }})
        </h3>
        <p class="text-[11px] text-slate-500 mt-0.5">
          <span v-if="waConfigured" class="text-emerald-700 font-semibold">● Cloud API Connected</span>
          <span v-else class="text-amber-700 font-semibold">● Click-to-Chat Mode (Configure Meta Cloud API in Settings for auto-sync)</span>
        </p>
      </div>

      <a
        v-if="fallbackWaUrl"
        :href="fallbackWaUrl"
        target="_blank"
        class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[11px] border border-emerald-200 whitespace-nowrap"
      >
        Open in wa.me ↗
      </a>
    </div>

    <!-- Chat Thread -->
    <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-3.5 max-h-72 overflow-y-auto space-y-2.5">
      <div v-if="!messages.length" class="text-center py-6 text-xs text-slate-400 italic">
        No WhatsApp messages logged yet. Start a conversation below!
      </div>

      <div
        v-for="msg in messages"
        :key="msg.id"
        :class="['flex', msg.direction === 'outbound' ? 'justify-end' : 'justify-start']"
      >
        <div
          :class="[
            'max-w-[82%] rounded-2xl px-3.5 py-2 text-xs shadow-2xs',
            msg.direction === 'outbound'
              ? 'bg-emerald-600 text-white rounded-br-sm'
              : 'bg-white border border-slate-200 text-slate-800 rounded-bl-sm'
          ]"
        >
          <p class="whitespace-pre-line leading-relaxed">{{ msg.body }}</p>
          <div
            :class="[
              'flex items-center justify-end gap-1.5 mt-1 text-[10px]',
              msg.direction === 'outbound' ? 'text-emerald-100' : 'text-slate-400'
            ]"
          >
            <span>{{ msg.created_at ? new Date(msg.created_at).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' }) : '' }}</span>
            <span v-if="msg.direction === 'outbound'" class="font-bold">
              <span v-if="msg.status === 'read'" class="text-sky-200">✓✓ Read</span>
              <span v-else-if="msg.status === 'delivered'">✓✓</span>
              <span v-else-if="msg.status === 'sent'">✓</span>
              <span v-else-if="msg.status === 'failed'" class="text-rose-200">Failed</span>
              <span v-else>Logged</span>
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Composer -->
    <form @submit.prevent="sendMessage" class="space-y-2">
      <div v-if="templates.length" class="flex flex-wrap items-center gap-2">
        <select
          v-model="selectedTemplateId"
          @change="applyTemplate"
          class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-[11px] text-slate-700"
        >
          <option value="">-- Quick Template --</option>
          <option v-for="t in templates" :key="t.id" :value="t.id">
            {{ t.title || t.code }} {{ t.meta_status === 'approved' ? '✓ Meta Approved' : '' }}
          </option>
        </select>
        <span
          v-if="selectedTemplate"
          :class="[
            'px-2 py-0.5 rounded-full text-[10px] font-bold',
            selectedTemplate.meta_status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'
          ]"
        >
          {{ selectedTemplate.meta_status === 'approved' ? `Meta Template: ${selectedTemplate.meta_template_name}` : '24h Session Text Mode' }}
        </span>
      </div>

      <div class="flex items-end gap-2">
        <textarea
          v-model="form.body"
          rows="2"
          required
          placeholder="Type a WhatsApp message..."
          class="flex-1 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:border-emerald-500"
        ></textarea>
        <button
          type="submit"
          :disabled="form.processing || !phone"
          class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-sm disabled:opacity-50 whitespace-nowrap"
        >
          {{ form.processing ? 'Sending...' : 'Send WhatsApp' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
  phone: { type: String, default: '' },
  messages: { type: Array, default: () => [] },
  templates: { type: Array, default: () => [] },
  waConfigured: { type: Boolean, default: false },
  leadId: { type: Number, default: null },
  customerId: { type: Number, default: null },
  mergeVars: { type: Object, default: () => ({}) },
});

const selectedTemplateId = ref('');

const form = useForm({
  phone_number: props.phone || '',
  body: '',
  lead_id: props.leadId,
  customer_id: props.customerId,
  template_name: null,
  template_code: null,
  template_params: [],
});

const selectedTemplate = computed(() =>
  props.templates.find((t) => Number(t.id) === Number(selectedTemplateId.value)) || null
);

const fallbackWaUrl = computed(() => {
  const digits = String(props.phone || '').replace(/[^0-9]/g, '');
  if (!digits) return '';
  const num = digits.length === 10 ? `91${digits}` : digits;
  const text = form.body ? `?text=${encodeURIComponent(form.body)}` : '';
  return `https://wa.me/${num}${text}`;
});

const applyTemplate = () => {
  const tpl = selectedTemplate.value;
  if (!tpl) {
    form.template_name = null;
    form.template_code = null;
    form.template_params = [];
    return;
  }
  form.template_name = tpl.code;
  form.template_code = tpl.code;
  let vars = [];
  try {
    vars = Array.isArray(tpl.available_variables) ? tpl.available_variables : JSON.parse(tpl.available_variables || '[]');
  } catch {
    vars = [];
  }
  form.template_params = vars.map((rawKey) => {
    const clean = String(rawKey).replace(/[{} ]/g, '');
    const v = props.mergeVars?.[clean];
    return v !== undefined && v !== null && String(v).trim() !== '' ? String(v) : 'Customer';
  });

  let body = String(tpl.template_body || '');
  Object.entries(props.mergeVars || {}).forEach(([k, v]) => {
    body = body.replaceAll(`{${k}}`, v ?? '');
  });
  form.body = body;
};

const sendMessage = () => {
  form.phone_number = props.phone || form.phone_number;
  form.post('/whatsapp/send', {
    preserveScroll: true,
    onSuccess: () => {
      form.body = '';
      form.template_code = null;
      form.template_params = [];
      selectedTemplateId.value = '';
    },
  });
};
</script>
