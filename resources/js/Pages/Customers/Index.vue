<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header Banner -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Customer Directory & 360° View</h1>
          <p class="text-sm text-slate-500 mt-1">Directory of accounts auto-created from won leads, billing info, and customer merge utility.</p>
        </div>
      </div>

      <!-- Dynamic Customers Table -->
      <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider">
              <tr>
                <th class="px-6 py-3.5">Customer Code & Company</th>
                <th class="px-6 py-3.5">Primary Contact</th>
                <th class="px-6 py-3.5">GSTIN / State</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="cust in customers" :key="cust.id" class="hover:bg-slate-50 transition-all">
                <td class="px-6 py-4">
                  <p class="font-mono text-emerald-700 font-bold">{{ cust.customer_code }}</p>
                  <p class="font-semibold text-slate-900">{{ cust.company_name }}</p>
                </td>
                <td class="px-6 py-4">
                  <p class="text-slate-900 font-semibold">{{ cust.contact_person }}</p>
                  <p class="text-slate-400 text-[10px]">{{ cust.phone }} • {{ cust.email || 'No email' }}</p>
                </td>
                <td class="px-6 py-4">
                  <p class="text-slate-800 font-mono">{{ cust.gstin || 'N/A' }}</p>
                  <p class="text-slate-400 text-[10px]">State Code: {{ cust.state_code || '27' }}</p>
                </td>
                <td class="px-6 py-4">
                  <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 font-semibold text-[10px] rounded-full border border-emerald-200 uppercase">
                    {{ cust.status }}
                  </span>
                </td>
                <td class="px-6 py-4 text-right">
                  <span class="text-emerald-600 font-semibold">Active Account</span>
                </td>
              </tr>

              <tr v-if="customers.length === 0">
                <td colspan="5" class="text-center py-8 text-slate-400 text-xs italic">
                  No customers auto-converted yet. Won leads will automatically appear here!
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
  customers: { type: Array, default: () => [] },
});
</script>
