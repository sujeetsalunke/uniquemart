<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-extrabold text-slate-900 font-heading">Bulk Campaigns &amp; Audience Segments</h1>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Segment Leads &amp; Customers by Industry, City, Status, Priority, or Lead Score and dispatch bulk Email / WhatsApp campaigns.
          </p>
        </div>

        <div class="flex items-center gap-2">
          <Link href="/marketing/sequences" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700">
            Drip Sequences →
          </Link>
          <UiButton variant="primary" size="sm" @click="openCreateModal">
            + Create Campaign
          </UiButton>
        </div>
      </div>

      <!-- KPI Summary -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <UiCard>
          <p class="text-[11px] font-bold text-slate-400 uppercase">Total Campaigns</p>
          <p class="text-2xl font-black text-slate-900 mt-1 font-heading">{{ campaigns.length }}</p>
        </UiCard>
        <UiCard>
          <p class="text-[11px] font-bold text-slate-400 uppercase">Messages Sent</p>
          <p class="text-2xl font-black text-emerald-700 mt-1 font-heading">{{ totalSent }}</p>
        </UiCard>
        <UiCard>
          <p class="text-[11px] font-bold text-slate-400 uppercase">Saved Segments</p>
          <p class="text-2xl font-black text-sky-700 mt-1 font-heading">{{ segments.length }}</p>
        </UiCard>
        <UiCard>
          <p class="text-[11px] font-bold text-slate-400 uppercase">Scheduled</p>
          <p class="text-2xl font-black text-amber-600 mt-1 font-heading">{{ scheduledCount }}</p>
        </UiCard>
      </div>

      <!-- Saved Audience Segments Strip -->
      <UiCard v-if="segments.length" title="Saved Audience Segments" subtitle="Click a segment to start a campaign">
        <div class="flex flex-wrap gap-2">
          <button
            v-for="seg in segments"
            :key="seg.id"
            type="button"
            @click="startFromSegment(seg)"
            class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-sky-50 border border-slate-200 text-xs flex items-center gap-2"
          >
            <span class="font-bold text-slate-800">{{ seg.name }}</span>
            <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-mono text-[10px] font-bold">{{ seg.cached_count }}</span>
          </button>
        </div>
      </UiCard>

      <!-- Campaigns Table -->
      <UiCard :padding="false" title="Campaign History &amp; Analytics">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase font-bold text-[10px] border-b border-slate-200">
              <tr>
                <th class="px-5 py-3">Campaign</th>
                <th class="px-5 py-3">Channel</th>
                <th class="px-5 py-3">Target</th>
                <th class="px-5 py-3 text-right">Sent / Total</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="c in campaigns" :key="c.id" class="hover:bg-slate-50/70">
                <td class="px-5 py-3.5">
                  <Link :href="`/marketing/campaigns/${c.id}`" class="font-bold text-slate-900 hover:text-sky-600">
                    {{ c.name }}
                  </Link>
                  <p v-if="c.segment" class="text-[11px] text-slate-500">Segment: {{ c.segment.name }}</p>
                </td>
                <td class="px-5 py-3.5 uppercase font-bold text-[11px]">
                  <span :class="c.channel === 'email' ? 'text-sky-700' : 'text-emerald-700'">{{ c.channel }}</span>
                </td>
                <td class="px-5 py-3.5 capitalize text-slate-600">{{ c.target_type }}</td>
                <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900">
                  {{ c.sent_count }} / {{ c.total_recipients }}
                </td>
                <td class="px-5 py-3.5">
                  <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase', statusClass(c.status)]">
                    {{ c.status }}
                  </span>
                </td>
                <td class="px-5 py-3.5 text-right space-x-2">
                  <button
                    v-if="c.status === 'draft' || c.status === 'scheduled'"
                    type="button"
                    @click="launchNow(c.id)"
                    class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[11px]"
                  >
                    Launch Now
                  </button>
                  <Link :href="`/marketing/campaigns/${c.id}`" class="text-sky-600 hover:underline font-bold text-[11px]">
                    Analytics →
                  </Link>
                </td>
              </tr>
              <tr v-if="!campaigns.length">
                <td colspan="6" class="text-center py-8 text-slate-400 italic">
                  No campaigns created yet. Click "+ Create Campaign" to segment and message your audience.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </UiCard>

      <!-- Create Campaign + Live Segmentation Modal -->
      <UiModal v-model="showModal" title="Create Bulk Marketing Campaign" maxWidth="3xl">
        <form @submit.prevent="submitCampaign" class="space-y-4 text-xs">
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
              <label class="block font-semibold text-slate-700 mb-1">Campaign Name *</label>
              <input v-model="form.name" type="text" required placeholder="e.g. Diwali Corporate Gifting Promo" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Channel *</label>
              <select v-model="form.channel" @change="refreshPreview" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                <option value="email">Bulk Email</option>
                <option value="whatsapp">Bulk WhatsApp</option>
              </select>
            </div>
          </div>

          <!-- Audience Segmentation Builder -->
          <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
            <div class="flex items-center justify-between">
              <span class="font-bold text-slate-800">Audience Segmentation Filters</span>
              <span class="px-2.5 py-1 rounded-full bg-sky-100 text-sky-800 font-bold text-[11px]">
                Reachable: {{ preview.reachable_count }} / {{ preview.total_matched }} matched
              </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
              <select v-model="form.target_type" @change="refreshPreview" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl">
                <option value="leads">Leads</option>
                <option value="customers">Customers</option>
              </select>
              <select v-if="form.target_type === 'leads'" v-model="form.filters_json.industry" @change="refreshPreview" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl">
                <option value="">All Industries</option>
                <option v-for="ind in industries" :key="ind" :value="ind">{{ ind }}</option>
              </select>
              <input v-model="form.filters_json.city" @input="refreshPreview" type="text" placeholder="City..." class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl" />
              <select v-if="form.target_type === 'leads'" v-model="form.filters_json.lead_priority" @change="refreshPreview" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl">
                <option value="">All Priorities</option>
                <option value="hot">Hot</option>
                <option value="warm">Warm</option>
                <option value="cold">Cold</option>
              </select>
              <input v-if="form.target_type === 'leads'" v-model.number="form.filters_json.min_score" @input="refreshPreview" type="number" min="0" max="100" placeholder="Min Score (0-100)" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl" />
            </div>

            <div class="flex items-center gap-2 pt-1">
              <input v-model="segmentName" type="text" placeholder="Optional: Save this filter as Segment name..." class="flex-1 px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl text-[11px]" />
              <button type="button" @click="saveSegment" :disabled="!segmentName" class="px-3 py-1.5 rounded-xl bg-slate-800 text-white font-bold text-[11px] disabled:opacity-40">
                Save Segment
              </button>
            </div>
          </div>

          <!-- Template Picker -->
          <button v-if="form.channel === 'email' && centerTemplate" type="button" class="text-sky-700 font-semibold underline" @click="copyCenterTemplate">Copy published Email Center template</button>
          <div v-if="form.channel === 'email'">
            <label class="block font-semibold text-slate-700 mb-1">Email Subject *</label>
            <input v-model="form.subject" type="text" required placeholder="Special Offer from {{company_name}}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
          </div>

          <div>
            <label class="block font-semibold text-slate-700 mb-1">Message Content * (Supports &#123;&#123;customer_name&#125;&#125;, &#123;&#123;company_name&#125;&#125;)</label>
            <textarea v-model="form.message_body" rows="5" required placeholder="Write campaign message..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Dispatch Mode</label>
              <select v-model="form.send_mode" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                <option value="now">Send Immediately</option>
                <option value="schedule">Schedule for Later</option>
                <option value="draft">Save as Draft</option>
              </select>
            </div>
            <div v-if="form.send_mode === 'schedule'">
              <label class="block font-semibold text-slate-700 mb-1">Scheduled Date &amp; Time</label>
              <input v-model="form.scheduled_at" type="datetime-local" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
          </div>

          <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <UiButton type="button" variant="ghost" size="sm" @click="showModal = false">Cancel</UiButton>
            <UiButton type="submit" variant="primary" size="sm" :loading="form.processing">
              {{ form.send_mode === 'now' ? 'Launch Campaign Now' : 'Save Campaign' }}
            </UiButton>
          </div>
        </form>
      </UiModal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiModal from '@/Components/Ui/UiModal.vue';

const props = defineProps({
  campaigns: { type: Array, default: () => [] },
  segments: { type: Array, default: () => [] },
  emailTemplates: { type: Array, default: () => [] },
  whatsappTemplates: { type: Array, default: () => [] },
  centerTemplate: { type: Object, default: null },
  industries: { type: Array, default: () => [] },
  statuses: { type: Array, default: () => [] },
});

const showModal = ref(false);
const segmentName = ref('');
const preview = reactive({ total_matched: 0, reachable_count: 0, sample: [] });

const form = useForm({
  name: '',
  channel: 'email',
  segment_id: null,
  target_type: 'leads',
  filters_json: { industry: '', city: '', lead_priority: '', min_score: '' },
  subject: '',
  message_body: '',
  send_mode: 'now',
  scheduled_at: '',
});

function copyCenterTemplate() {
  if (!props.centerTemplate || ((form.subject || form.message_body) && !window.confirm('Replace the current email subject and message?'))) return;
  form.subject = props.centerTemplate.subject;
  form.message_body = props.centerTemplate.body_html;
}

const totalSent = computed(() => props.campaigns.reduce((s, c) => s + Number(c.sent_count || 0), 0));
const scheduledCount = computed(() => props.campaigns.filter((c) => c.status === 'scheduled').length);

const statusClass = (status) => {
  if (status === 'completed') return 'bg-emerald-100 text-emerald-700';
  if (status === 'scheduled') return 'bg-amber-100 text-amber-700';
  if (status === 'running') return 'bg-sky-100 text-sky-700';
  return 'bg-slate-100 text-slate-700';
};

const refreshPreview = async () => {
  try {
    const res = await axios.post('/marketing/campaigns/preview', {
      target_type: form.target_type,
      channel: form.channel,
      filters: form.filters_json,
    });
    preview.total_matched = res.data.total_matched;
    preview.reachable_count = res.data.reachable_count;
    preview.sample = res.data.sample || [];
  } catch {
  }
};

const openCreateModal = () => {
  showModal.value = true;
  refreshPreview();
};

const startFromSegment = (seg) => {
  form.target_type = seg.target_type;
  form.segment_id = seg.id;
  form.filters_json = { industry: '', city: '', lead_priority: '', min_score: '', ...(seg.filters_json || {}) };
  openCreateModal();
};

const saveSegment = () => {
  router.post('/marketing/segments', {
    name: segmentName.value,
    target_type: form.target_type,
    filters_json: form.filters_json,
  }, {
    preserveScroll: true,
    onSuccess: () => { segmentName.value = ''; },
  });
};

const submitCampaign = () => {
  form.post('/marketing/campaigns', {
    preserveScroll: true,
    onSuccess: () => { showModal.value = false; },
  });
};

const launchNow = (id) => {
  router.post(`/marketing/campaigns/${id}/launch`, {}, { preserveScroll: true });
};
</script>
