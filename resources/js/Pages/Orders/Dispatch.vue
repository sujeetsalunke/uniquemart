<template>
  <AuthenticatedLayout>
    <div class="space-y-6 font-sans">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 font-heading">Warehouse & Dispatch Desk</h1>
          <p class="text-xs text-slate-500 mt-1">Pack orders, check payment clearance, and generate official Delivery Challans (DC).</p>
        </div>
        <Link href="/orders" class="px-4 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50">
          ← Orders Pipeline
        </Link>
      </div>

      <div class="grid grid-cols-1 gap-4">
        <div v-for="order in orders" :key="order.id" class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
          <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
              <div class="flex items-center gap-2">
                <Link :href="`/orders/${order.id}`" class="font-mono font-bold text-base text-sky-700 hover:underline">
                  {{ order.order_number }}
                </Link>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
                  {{ order.status.replace(/_/g, ' ') }}
                </span>
              </div>
              <p class="text-xs text-slate-600 mt-1">
                <strong>{{ order.customer?.company_name }}</strong> • {{ order.delivery_address || order.customer?.shipping_address || 'No address' }}<span v-if="order.delivery_city">, {{ order.delivery_city }}</span> {{ order.delivery_pincode }}
              </p>
            </div>

            <div class="flex items-center gap-3">
              <div v-if="Number(order.balance_amount) > 0" class="px-3 py-1.5 bg-amber-50 border border-amber-200 rounded-xl text-[11px] font-semibold text-amber-800">
                Balance Pending: ₹{{ Number(order.balance_amount).toLocaleString('en-IN') }}
              </div>
              <Link :href="`/orders/${order.id}?tab=dispatch`" class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs">
                Open Dispatch & Challans →
              </Link>
            </div>
          </div>

          <div v-if="order.dispatches?.length" class="pt-3 border-t border-slate-100 flex flex-wrap gap-2">
            <a
              v-for="dc in order.dispatches"
              :key="dc.id"
              :href="`/orders/${order.id}/dispatches/${dc.id}/pdf`"
              target="_blank"
              class="px-3 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg text-[11px] font-mono font-semibold text-slate-700"
            >
              {{ dc.challan_number }} ({{ dc.courier_name }}) • Download PDF
            </a>
          </div>
        </div>

        <div v-if="orders.length === 0" class="bg-white border border-dashed border-slate-200 rounded-2xl p-10 text-center text-xs text-slate-400">
          No orders currently queued for dispatch. Mark an order "Ready for Dispatch" to see it here.
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
  orders: { type: Array, default: () => [] },
});
</script>
