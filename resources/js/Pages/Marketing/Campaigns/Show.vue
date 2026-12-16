<template>
  <AuthenticatedLayout>
    <div class="max-w-5xl mx-auto space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <Link href="/marketing/campaigns" class="text-xs font-bold text-slate-500 hover:text-slate-900">← Back to Campaigns</Link>
          <h1 class="text-2xl font-extrabold text-slate-900 font-heading mt-1">{{ campaign.name }}</h1>
          <p class="text-xs text-slate-500 uppercase font-bold mt-0.5">
            Channel: {{ campaign.channel }} • Target: {{ campaign.target_type }} • Status: {{ campaign.status }}
          </p>
        </div>
      </div>

      <!-- Analytics KPIs -->
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <UiCard>
          <p class="text-[11px] font-bold text-slate-400 uppercase">Total Recipients</p>
          <p class="text-2xl font-black text-slate-900 mt-1">{{ campaign.total_recipients }}</p>
        </UiCard>
        <UiCard>
          <p class="text-[11px] font-bold text-slate-400 uppercase">Delivered / Sent</p>
          <p class="text-2xl font-black text-emerald-700 mt-1">{{ campaign.sent_count }}</p>
        </UiCard>
        <UiCard>
          <p class="text-[11px] font-bold text-slate-400 uppercase">Failed</p>
          <p class="text-2xl font-black text-rose-600 mt-1">{{ campaign.failed_count }}</p>
        </UiCard>
        <UiCard>
          <p class="text-[11px] font-bold text-slate-400 uppercase">Delivery Rate</p>
          <p class="text-2xl font-black text-sky-700 mt-1">{{ deliveryRate }}%</p>
        </UiCard>
      </div>

      <!-- Per-Recipient Delivery Log -->
      <UiCard :padding="false" title="Recipient Delivery Log">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase font-bold text-[10px] border-b border-slate-200">
              <tr>
                <th class="px-5 py-3">Recipient</th>
                <th class="px-5 py-3">Destination</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Notes / Error</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="r in campaign.recipients" :key="r.id">
                <td class="px-5 py-3 font-bold text-slate-900">{{ r.recipient_name }}</td>
                <td class="px-5 py-3 font-mono text-slate-600">{{ r.destination }}</td>
                <td class="px-5 py-3">
                  <span
                    :class="[
                      'px-2 py-0.5 rounded-full text-[10px] font-bold uppercase',
                      r.status === 'sent' ? 'bg-emerald-100 text-emerald-700' : (r.status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600')
                    ]"
                  >
                    {{ r.status }}
                  </span>
                </td>
                <td class="px-5 py-3 text-slate-500">{{ r.error_message || 'Delivered cleanly' }}</td>
              </tr>
              <tr v-if="!campaign.recipients?.length">
                <td colspan="4" class="text-center py-8 text-slate-400 italic">No recipients processed yet.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </UiCard>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiCard from '@/Components/Ui/UiCard.vue';

const props = defineProps({
  campaign: { type: Object, required: true },
});

const deliveryRate = computed(() => {
  const total = Number(props.campaign.total_recipients || 0);
  if (!total) return 0;
  return Math.round((Number(props.campaign.sent_count || 0) / total) * 100);
});
</script>
