<template>
  <aside :class="['bg-slate-900 text-slate-300 min-h-screen flex flex-col transition-all duration-300 relative z-30 shadow-2xl', isCollapsed ? 'w-20' : 'w-64']">
    <!-- Brand Header -->
    <div class="h-16 flex items-center justify-between px-4 border-b border-slate-800">
      <div v-if="!isCollapsed" class="flex items-center gap-3">
        <div class="w-8 h-8 rounded-xl bg-emerald-600 flex items-center justify-center text-white font-bold shadow-md shadow-emerald-600/30">
          UM
        </div>
        <div>
          <div class="font-bold text-white text-sm tracking-wide">UNIQUE MART</div>
          <div class="text-[10px] text-emerald-400 font-semibold uppercase tracking-wider">B2B Merchandise CRM</div>
        </div>
      </div>
      <div v-else class="w-8 h-8 mx-auto rounded-xl bg-emerald-600 flex items-center justify-center text-white font-bold">
        UM
      </div>

      <!-- Collapse Toggle Button -->
      <button @click="toggleSidebar" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white transition-colors">
        <span>{{ isCollapsed ? '❯' : '❮' }}</span>
      </button>
    </div>

    <!-- Navigation Menu Items -->
    <div class="flex-1 py-4 px-3 space-y-6 overflow-y-auto">
      <!-- Section 1: Main Workspace -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-wider">Main Workspace</div>
        
        <Link href="/dashboard" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url === '/dashboard' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">📊</span>
          <span v-if="!isCollapsed">Dashboard</span>
        </Link>

        <Link href="/followups" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url === '/followups' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">⏰</span>
          <span v-if="!isCollapsed" class="flex-1 flex items-center justify-between">
            <span>Telecaller Desk</span>
            <span class="px-1.5 py-0.5 bg-rose-500 text-white text-[10px] font-bold rounded-full">SLA</span>
          </span>
        </Link>
      </div>

      <!-- Section 2: Sales & Pipeline -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-wider">Sales & Pipeline</div>

        <Link href="/leads" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url.startsWith('/leads') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">🎯</span>
          <span v-if="!isCollapsed">Leads Pipeline</span>
        </Link>

        <Link href="/customers" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url === '/customers' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">🏢</span>
          <span v-if="!isCollapsed">Customer Directory</span>
        </Link>
      </div>

      <!-- Section 3: Merchandise Products & Quotations (Phase 2) -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-wider">Merchandise & Proposals</div>

        <Link href="/products/categories" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url.startsWith('/products/categories') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">📁</span>
          <span v-if="!isCollapsed">Product Categories</span>
        </Link>

        <Link href="/products" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url === '/products' || $page.url === '/products/create' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">👕</span>
          <span v-if="!isCollapsed">Products Catalog</span>
        </Link>

        <Link href="/customization-options" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url === '/customization-options' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">🎨</span>
          <span v-if="!isCollapsed">Branding Options</span>
        </Link>

        <Link href="/quotations" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url.startsWith('/quotations') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">🧾</span>
          <span v-if="!isCollapsed">Quotations Engine</span>
        </Link>
      </div>

      <!-- Section 4: Team & Administration -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-wider">Team & Admin</div>

        <Link href="/team/users" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url.startsWith('/team/users') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">👥</span>
          <span v-if="!isCollapsed">Users & Employees</span>
        </Link>

        <Link href="/team/roles" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url.startsWith('/team/roles') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">🔑</span>
          <span v-if="!isCollapsed">Roles & Matrix</span>
        </Link>

        <Link href="/masters" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url === '/masters' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">⚙️</span>
          <span v-if="!isCollapsed">Master Configurator</span>
        </Link>

        <Link href="/settings/company" :class="['flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all', $page.url.startsWith('/settings') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'hover:bg-slate-800 text-slate-400 hover:text-white']">
          <span class="text-base">🏢</span>
          <span v-if="!isCollapsed">Company Profile</span>
        </Link>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const isCollapsed = ref(false);

const toggleSidebar = () => {
  isCollapsed.value = !isCollapsed.value;
};
</script>
