<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight font-heading">
              Security &amp; Activity Audit Logs
            </h1>
            <UiBadge variant="neutral" size="sm">Admin Only</UiBadge>
          </div>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Immutable chronological trail of CRM actions across leads, follow-ups, conversions, and user operations.
          </p>
        </div>

        <a
          :href="exportUrl"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 shrink-0 whitespace-nowrap"
        >
          <Download class="w-4 h-4" />
          <span>Export Audit CSV</span>
        </a>
      </div>

      <!-- Filter Bar -->
      <UiCard :padding="false">
        <div class="p-4 flex flex-wrap items-end gap-3">
          <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">From</label>
            <input v-model="localFilters.from" type="date" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">To</label>
            <input v-model="localFilters.to" type="date" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Team Member</label>
            <select v-model="localFilters.user_id" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl">
              <option value="">All Users</option>
              <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Event Type</label>
            <select v-model="localFilters.activity_type" class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl">
              <option value="">All Events</option>
              <option v-for="t in activityTypes" :key="t" :value="t">{{ t }}</option>
            </select>
          </div>
          <UiButton variant="primary" size="sm" @click="applyFilters">Apply</UiButton>
        </div>
      </UiCard>

      <!-- Audit Log Table -->
      <UiCard :padding="false">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider font-heading">
              <tr>
                <th class="px-5 py-3.5">Timestamp</th>
                <th class="px-5 py-3.5">Actor</th>
                <th class="px-5 py-3.5">Event Type</th>
                <th class="px-5 py-3.5">Lead #</th>
                <th class="px-5 py-3.5">Description</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-800">
              <tr v-for="log in logs" :key="log.id" class="hover:bg-slate-50/80">
                <td class="px-5 py-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                  {{ formatDateTime(log.created_at) }}
                </td>
                <td class="px-5 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ log.action_by_name }}</td>
                <td class="px-5 py-3">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 font-mono">
                    {{ log.activity_type }}
                  </span>
                </td>
                <td class="px-5 py-3 font-mono">
                  <Link v-if="log.lead_id" :href="`/leads/${log.lead_id}`" class="text-sky-700 font-bold hover:underline">
                    {{ log.lead_code || `#${log.lead_id}` }}
                  </Link>
                  <span v-else class="text-slate-400">—</span>
                </td>
                <td class="px-5 py-3 text-slate-600">{{ log.description }}</td>
              </tr>

              <tr v-if="!logs.length">
                <td colspan="5" class="text-center py-12 text-slate-400 text-xs italic">
                  No audit events found for the selected filters.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </UiCard>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiCard from '@/Components/Ui/UiCard.vue';

const props = defineProps({
  logs: { type: Array, default: () => [] },
  users: { type: Array, default: () => [] },
  activityTypes: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
});

const localFilters = reactive({
  from: props.filters.from || '',
  to: props.filters.to || '',
  user_id: props.filters.user_id || '',
  activity_type: props.filters.activity_type || '',
});

const exportUrl = computed(() => {
  const params = new URLSearchParams(localFilters);
  return `/admin/audit-logs/export?${params.toString()}`;
});

const applyFilters = () => {
  router.get('/admin/audit-logs', localFilters, {
    preserveState: true,
    preserveScroll: true,
  });
};

const formatDateTime = (dt) => {
  if (!dt) return '—';
  const d = new Date(dt);
  if (Number.isNaN(d.getTime())) return dt;
  return d.toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  });
};
</script>
