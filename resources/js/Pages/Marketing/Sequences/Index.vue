<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-extrabold text-slate-900 font-heading">Drip &amp; Lead Nurturing Sequences</h1>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Build multi-step automated follow-up sequences (Day 0 → Day 3 → Day 7). Automatically stops when a lead is Won or Lost.
          </p>
        </div>

        <div class="flex items-center gap-2">
          <Link href="/marketing/campaigns" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700">
            ← Bulk Campaigns
          </Link>
          <UiButton variant="primary" size="sm" @click="showModal = true">
            + Create Drip Sequence
          </UiButton>
        </div>
      </div>

      <!-- Sequences Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <UiCard v-for="seq in sequences" :key="seq.id" :title="seq.name" :subtitle="seq.description || `Trigger: ${seq.trigger_type}`">
          <template #actions>
            <button
              type="button"
              @click="toggleSequence(seq.id)"
              :class="['px-2.5 py-1 rounded-full text-[10px] font-bold uppercase', seq.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600']"
            >
              {{ seq.is_active ? 'Active' : 'Paused' }}
            </button>
          </template>

          <div class="space-y-3 text-xs">
            <div class="flex items-center gap-3 text-[11px] font-semibold text-slate-600">
              <span>Active Leads: <strong class="text-slate-900">{{ seq.active_enrollments_count }}</strong></span>
              <span>•</span>
              <span>Completed: <strong class="text-emerald-700">{{ seq.completed_enrollments_count }}</strong></span>
            </div>

            <div class="space-y-2 pt-2 border-t border-slate-100">
              <div v-for="step in seq.steps" :key="step.id" class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-mono font-bold text-[10px]">
                    Day {{ step.delay_days }}
                  </span>
                  <span class="ml-2 font-bold uppercase text-[10px] text-slate-700">{{ step.channel }}</span>
                  <p class="text-[11px] text-slate-600 truncate mt-1">{{ step.subject || step.message_body }}</p>
                </div>
              </div>
            </div>
          </div>
        </UiCard>

        <UiCard v-if="!sequences.length" class="md:col-span-2">
          <p class="text-center py-8 text-xs text-slate-400 italic">
            No Drip Sequences configured yet. Click "+ Create Drip Sequence" to automate multi-day lead nurturing.
          </p>
        </UiCard>
      </div>

      <!-- Create Sequence Modal -->
      <UiModal v-model="showModal" title="Create Multi-Step Drip Sequence" maxWidth="2xl">
        <form @submit.prevent="submitSequence" class="space-y-4 text-xs">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Sequence Name *</label>
              <input v-model="form.name" type="text" required placeholder="e.g. 7-Day Corporate Apparel Nurturing" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Auto-Trigger</label>
              <select v-model="form.trigger_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                <option value="manual">Manual Enrollment Only</option>
                <option value="new_lead">Auto-Enroll Every New Lead</option>
              </select>
            </div>
          </div>

          <div class="space-y-3">
            <div class="flex items-center justify-between">
              <span class="font-bold text-slate-800">Sequence Steps</span>
              <button type="button" @click="addStep" class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 font-bold text-[11px] border border-sky-200">
                + Add Step
              </button>
            </div>

            <div v-for="(step, idx) in form.steps" :key="idx" class="p-3 bg-slate-50 border border-slate-200 rounded-2xl space-y-2">
              <div class="flex items-center justify-between gap-2">
                <span class="font-bold text-slate-700">Step #{{ idx + 1 }}</span>
                <button v-if="form.steps.length > 1" type="button" @click="form.steps.splice(idx, 1)" class="text-rose-600 font-bold text-[11px]">Remove</button>
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="block text-[11px] text-slate-600 mb-0.5">Day Offset (from enrollment)</label>
                  <input v-model.number="step.delay_days" type="number" min="0" required class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl" />
                </div>
                <div>
                  <label class="block text-[11px] text-slate-600 mb-0.5">Channel</label>
                  <select v-model="step.channel" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl">
                    <option value="email">Email</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="internal_task">Internal Follow-up Task</option>
                  </select>
                </div>
              </div>
              <input v-if="step.channel === 'email'" v-model="step.subject" type="text" placeholder="Email Subject..." class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl" />
              <button v-if="step.channel === 'email' && centerTemplate" type="button" class="text-sky-700 font-semibold underline" @click="copyCenterTemplate(step)">Copy published Email Center template</button>
              <textarea v-model="step.message_body" rows="2" required placeholder="Message / Task description..." class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl"></textarea>
            </div>
          </div>

          <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <UiButton type="button" variant="ghost" size="sm" @click="showModal = false">Cancel</UiButton>
            <UiButton type="submit" variant="primary" size="sm" :loading="form.processing">Save Drip Sequence</UiButton>
          </div>
        </form>
      </UiModal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiModal from '@/Components/Ui/UiModal.vue';

const props = defineProps({
  sequences: { type: Array, default: () => [] },
  leads: { type: Array, default: () => [] },
  centerTemplate: { type: Object, default: null },
});

const showModal = ref(false);

const form = useForm({
  name: '',
  description: '',
  trigger_type: 'manual',
  steps: [
    { delay_days: 0, channel: 'email', subject: 'Thank you for contacting {{company_name}}', message_body: '<p>Dear {{customer_name}}, thank you for your inquiry ({{lead_code}}).</p>' },
    { delay_days: 3, channel: 'whatsapp', subject: '', message_body: 'Hello {{customer_name}}, checking in on your requirement ({{lead_code}}).' },
  ],
});

const addStep = () => {
  const lastDay = form.steps[form.steps.length - 1]?.delay_days ?? 0;
  form.steps.push({ delay_days: lastDay + 3, channel: 'email', subject: 'Follow-up from {{company_name}}', message_body: 'Checking in regarding your requirement.' });
};

function copyCenterTemplate(step) {
  if (!props.centerTemplate || !window.confirm('Replace this step email subject and message?')) return;
  step.subject = props.centerTemplate.subject;
  step.message_body = props.centerTemplate.body_html;
}

const submitSequence = () => {
  form.post('/marketing/sequences', {
    preserveScroll: true,
    onSuccess: () => { showModal.value = false; },
  });
};

const toggleSequence = (id) => {
  router.post(`/marketing/sequences/${id}/toggle`, {}, { preserveScroll: true });
};
</script>
