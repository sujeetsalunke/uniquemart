<template>
  <UiModal :modelValue="show" @update:modelValue="close" title="Send quotation on WhatsApp" maxWidth="lg">
    <form v-if="quotation" class="space-y-4 text-sm" @submit.prevent="submit">
      <p class="text-slate-600">
        Send the quotation PDF <strong>{{ quotation.quotation_number }}</strong> as a document to
        <strong>{{ phone || 'No WhatsApp number on file' }}</strong> using the approved Meta template.
      </p>
      <label class="flex items-start gap-2 text-slate-700">
        <input v-model="form.consent_confirmed" type="checkbox" class="mt-1" />
        <span>I confirm this customer has agreed to receive this quotation on WhatsApp.</span>
      </label>
      <p v-if="form.errors.whatsapp || form.errors.consent_confirmed" role="alert" class="text-rose-700">
        {{ form.errors.whatsapp || form.errors.consent_confirmed }}
      </p>
      <div class="flex justify-end gap-2">
        <button type="button" class="rounded-xl border px-4 py-2" @click="close(false)">Cancel</button>
        <button type="submit" :disabled="!phone || !form.consent_confirmed || form.processing"
          class="rounded-xl bg-emerald-700 px-4 py-2 font-bold text-white disabled:opacity-50">
          {{ form.processing ? 'Sending…' : 'Send PDF' }}
        </button>
      </div>
    </form>
  </UiModal>
</template>

<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import UiModal from '@/Components/Ui/UiModal.vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  quotation: { type: Object, default: null },
});
const emit = defineEmits(['close']);
const form = useForm({ consent_confirmed: false });
const phone = computed(() => props.quotation?.customer?.phone
  || props.quotation?.lead?.whatsapp_number || props.quotation?.lead?.phone || '');

watch(() => props.show, (show) => {
  if (show) {
    form.reset();
    form.clearErrors();
  }
});
function close(value) {
  if (!value && !form.processing) emit('close');
}
function submit() {
  if (!props.quotation || !phone.value || !form.consent_confirmed) return;
  form.post(`/quotations/${props.quotation.id}/whatsapp`, {
    preserveScroll: true,
    onSuccess: () => emit('close'),
  });
}
</script>
