<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Quotations & Proposal Engine</h1>
          <p class="text-sm text-slate-500 mt-1">Create GST-compliant corporate quotations, track revisions (v1, v2), and share PDF proposals.</p>
        </div>

        <Link href="/quotations/create" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-medium rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20">
          <span>+</span>
          <span>Generate Quotation</span>
        </Link>
      </div>

      <!-- Quotations Table -->
      <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-slate-400 font-semibold uppercase text-[10px]">
                <th class="py-3 px-4">Quote Number</th>
                <th class="py-3 px-4">Client Name</th>
                <th class="py-3 px-4">Version</th>
                <th class="py-3 px-4">Tax Type</th>
                <th class="py-3 px-4">Total Amount</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="q in quotations" :key="q.id" class="hover:bg-slate-50/80 transition-colors">
                <td class="py-3 px-4 font-bold text-slate-900">
                  <Link :href="`/quotations/${q.id}`" class="text-emerald-600 hover:underline">{{ q.quotation_number }}</Link>
                </td>
                <td class="py-3 px-4 font-semibold text-slate-800">
                  {{ q.customer?.company_name || q.lead?.contact_name || 'Individual Client' }}
                </td>
                <td class="py-3 px-4">
                  <span class="px-2 py-0.5 bg-slate-100 text-slate-700 font-mono font-bold text-[10px] rounded-md">v{{ q.version_number }}</span>
                </td>
                <td class="py-3 px-4">
                  <span :class="['px-2 py-0.5 font-bold text-[10px] rounded-full', q.is_igst ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800']">
                    {{ q.is_igst ? 'IGST (18%)' : 'CGST+SGST (9%+9%)' }}
                  </span>
                </td>
                <td class="py-3 px-4 font-bold text-slate-900">₹{{ Number(q.total_amount).toLocaleString() }}</td>
                <td class="py-3 px-4">
                  <span class="px-2 py-0.5 bg-amber-50 text-amber-700 font-bold text-[10px] rounded-full uppercase border border-amber-200">{{ q.customer_acceptance }}</span>
                </td>
                <td class="py-3 px-4 text-right">
                  <Link :href="`/quotations/${q.id}`" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg">View Quote 360°</Link>
                </td>
              </tr>
              <tr v-if="!quotations.length">
                <td colspan="7" class="py-8 text-center text-slate-400 italic">No quotations generated yet. Click "Generate Quotation" to start!</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
  quotations: { type: Array, default: () => [] },
});
</script>
