<template>
  <AuthenticatedLayout>
    <div class="space-y-6 font-sans">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-black text-slate-900 font-heading tracking-tight">Orders & Fulfillment Pipeline</h1>
          <p class="text-xs text-slate-500 mt-1">Manage confirmed purchase orders, production status, dispatches, and payment balances.</p>
        </div>

        <Link
          v-if="can('orders', 'create')"
          href="/orders/create"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs shadow-md shadow-sky-600/20 transition-all font-heading"
        >
          <Plus class="w-4 h-4" />
          <span>New Confirmed Order</span>
        </Link>
      </div>

      <!-- KPI Metric Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
          <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Orders</p>
          <p class="text-2xl font-black text-slate-900 mt-1 font-mono">{{ orders.length }}</p>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
          <p class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">In Production</p>
          <p class="text-2xl font-black text-slate-900 mt-1 font-mono">{{ inProductionCount }}</p>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
          <p class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Ready to Dispatch</p>
          <p class="text-2xl font-black text-slate-900 mt-1 font-mono">{{ readyCount }}</p>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs">
          <p class="text-[11px] font-bold text-rose-600 uppercase tracking-wider">Outstanding Balance</p>
          <p class="text-2xl font-black text-rose-700 mt-1 font-mono">₹{{ formatCurrency(totalOutstanding) }}</p>
        </div>
      </div>

      <!-- Filter Tabs & Search -->
      <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="tab in statusTabs"
            :key="tab.value"
            @click="activeStatus = tab.value"
            :class="[
              'px-3 py-1.5 rounded-xl text-xs font-semibold transition-all',
              activeStatus === tab.value
                ? 'bg-sky-600 text-white shadow-xs'
                : 'bg-slate-100 text-slate-600 hover:bg-slate-200',
            ]"
          >
            {{ tab.label }}
          </button>
        </div>

        <div class="relative w-full md:w-72">
          <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search Order #, PO #, Customer..."
            class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500"
          />
        </div>
      </div>

      <!-- Orders Table -->
      <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[10px]">
              <tr>
                <th class="px-5 py-3.5">Order & PO Details</th>
                <th class="px-5 py-3.5">Customer</th>
                <th class="px-5 py-3.5">Type & Dispatch Target</th>
                <th class="px-5 py-3.5">Order Stage</th>
                <th class="px-5 py-3.5 text-right">Total / Balance</th>
                <th class="px-5 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="order in filteredOrders" :key="order.id" class="hover:bg-slate-50/80 transition-all">
                <td class="px-5 py-4">
                  <Link :href="`/orders/${order.id}`" class="font-mono font-bold text-sky-700 hover:underline">
                    {{ order.order_number }}
                  </Link>
                  <p class="text-[11px] text-slate-500 mt-0.5">
                    PO: {{ order.po_number || 'Direct Order' }}
                  </p>
                </td>
                <td class="px-5 py-4">
                  <p class="font-bold text-slate-900">{{ order.customer?.company_name }}</p>
                  <p class="text-[11px] text-slate-400">{{ order.customer?.contact_person }} • {{ order.customer?.phone }}</p>
                </td>
                <td class="px-5 py-4">
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-slate-100 text-slate-700">
                    {{ order.order_type }}
                  </span>
                  <p class="text-[11px] text-slate-500 mt-1">
                    Target: {{ order.target_dispatch_date ? String(order.target_dispatch_date).slice(0, 10) : 'TBD' }}
                  </p>
                </td>
                <td class="px-5 py-4">
                  <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide', stageBadge(order.status)]">
                    {{ formatStatus(order.status) }}
                  </span>
                </td>
                <td class="px-5 py-4 text-right font-mono">
                  <p class="font-bold text-slate-900">₹{{ formatCurrency(order.total_amount) }}</p>
                  <p :class="['text-[11px]', Number(order.balance_amount) > 0 ? 'text-rose-600 font-semibold' : 'text-emerald-600 font-semibold']">
                    {{ Number(order.balance_amount) > 0 ? `Bal: ₹${formatCurrency(order.balance_amount)}` : 'Fully Paid' }}
                  </p>
                </td>
                <td class="px-5 py-4 text-right">
                  <Link
                    :href="`/orders/${order.id}`"
                    class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-100 hover:bg-sky-50 text-slate-700 hover:text-sky-700 rounded-lg font-semibold transition-all"
                  >
                    <span>Open 360°</span>
                  </Link>
                </td>
              </tr>
              <tr v-if="filteredOrders.length === 0">
                <td colspan="6" class="text-center py-10 text-slate-400 text-xs italic">
                  No orders found matching your filter. Convert an accepted quotation or create a direct order!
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
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { usePermissions } from '@/composables/usePermissions';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Plus, Search } from 'lucide-vue-next';

const props = defineProps({
  orders: { type: Array, default: () => [] },
});

const { can } = usePermissions();
const activeStatus = ref('all');
const searchQuery = ref('');

const statusTabs = [
  { label: 'All Orders', value: 'all' },
  { label: 'Confirmed', value: 'confirmed' },
  { label: 'In Production', value: 'in_production' },
  { label: 'Ready to Dispatch', value: 'ready_for_dispatch' },
  { label: 'Dispatched', value: 'dispatched' },
  { label: 'Delivered', value: 'delivered' },
];

const inProductionCount = computed(() => props.orders.filter(o => o.status === 'in_production').length);
const readyCount = computed(() => props.orders.filter(o => ['ready_for_dispatch', 'partially_dispatched'].includes(o.status)).length);
const totalOutstanding = computed(() => props.orders.filter(o => o.status !== 'cancelled').reduce((sum, o) => sum + Number(o.balance_amount || 0), 0));

const filteredOrders = computed(() => {
  return props.orders.filter((order) => {
    const matchesStatus = activeStatus.value === 'all' || order.status === activeStatus.value;
    const q = searchQuery.value.trim().toLowerCase();
    const matchesSearch = !q
      || (order.order_number || '').toLowerCase().includes(q)
      || (order.po_number || '').toLowerCase().includes(q)
      || (order.customer?.company_name || '').toLowerCase().includes(q);
    return matchesStatus && matchesSearch;
  });
});

const formatCurrency = (val) => Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const formatStatus = (s) => (s || '').replace(/_/g, ' ');

const stageBadge = (status) => {
  const map = {
    confirmed: 'bg-sky-50 text-sky-700 border border-sky-200',
    in_production: 'bg-amber-50 text-amber-700 border border-amber-200',
    ready_for_dispatch: 'bg-emerald-50 text-emerald-700 border border-emerald-200',
    partially_dispatched: 'bg-indigo-50 text-indigo-700 border border-indigo-200',
    dispatched: 'bg-purple-50 text-purple-700 border border-purple-200',
    delivered: 'bg-emerald-100 text-emerald-800 border border-emerald-300',
    cancelled: 'bg-rose-50 text-rose-700 border border-rose-200',
  };
  return map[status] || 'bg-slate-100 text-slate-700';
};
</script>
