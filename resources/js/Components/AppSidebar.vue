<template>
  <aside
    :class="[
      'bg-slate-950 text-slate-300 min-h-screen flex flex-col transition-all duration-300 relative z-30 shadow-2xl border-r border-slate-800/80',
      isCollapsed ? 'w-20' : 'w-64',
    ]"
  >
    <!-- Brand Header -->
    <div class="h-16 flex items-center justify-between px-4 border-b border-slate-800/80 bg-slate-950/50 backdrop-blur-md">
      <div v-if="!isCollapsed" class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white font-extrabold shadow-md shadow-emerald-600/30 font-heading">
          UM
        </div>
        <div>
          <div class="font-extrabold text-white text-sm tracking-wide font-heading">UNIQUE MART</div>
          <div class="text-[9px] text-emerald-400 font-bold uppercase tracking-widest">B2B Merchandise CRM</div>
        </div>
      </div>
      <div v-else class="w-9 h-9 mx-auto rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white font-extrabold shadow-md shadow-emerald-600/30 font-heading">
        UM
      </div>

      <!-- Collapse Toggle Button -->
      <button
        @click="toggleSidebar"
        class="p-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-slate-400 hover:text-white transition-all border border-slate-800 focus:outline-none"
        :title="isCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        :aria-label="isCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
      >
        <ChevronRight v-if="isCollapsed" class="w-4 h-4" />
        <ChevronLeft v-else class="w-4 h-4" />
      </button>
    </div>

    <!-- Navigation Menu Items -->
    <div class="flex-1 py-5 px-3 space-y-6 overflow-y-auto">
      <!-- Section 1: Main Workspace -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading">
          Workspace
        </div>

        <Link
          href="/dashboard"
          :title="isCollapsed ? 'Dashboard' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url === '/dashboard'
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <LayoutDashboard class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Dashboard</span>
        </Link>

        <Link
          href="/followups"
          :title="isCollapsed ? 'Telecaller Desk' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url === '/followups'
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <Headset class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="flex-1 flex items-center justify-between truncate font-heading">
            <span>Telecaller Desk</span>
            <span class="px-1.5 py-0.5 bg-rose-500/90 text-white text-[9px] font-bold rounded-full tracking-wider animate-pulse">SLA</span>
          </span>
        </Link>
      </div>

      <!-- Section 2: Sales & Pipeline -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading">
          Sales & Pipeline
        </div>

        <Link
          href="/leads"
          :title="isCollapsed ? 'Leads Pipeline' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url.startsWith('/leads')
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <TrendingUp class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Leads Pipeline</span>
        </Link>

        <Link
          href="/customers"
          :title="isCollapsed ? 'Customer Directory' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url === '/customers'
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <Building2 class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Customer Directory</span>
        </Link>
      </div>

      <!-- Section 3: Merchandise & Quotations -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading">
          Merchandise & Quotes
        </div>

        <Link
          href="/products/categories"
          :title="isCollapsed ? 'Product Categories' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url.startsWith('/products/categories')
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <FolderTree class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Categories</span>
        </Link>

        <Link
          href="/products"
          :title="isCollapsed ? 'Products Catalog' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url === '/products' || $page.url === '/products/create'
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <Shirt class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Products Catalog</span>
        </Link>

        <Link
          href="/customization-options"
          :title="isCollapsed ? 'Branding Options' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url === '/customization-options'
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <Palette class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Branding Options</span>
        </Link>

        <Link
          href="/quotations"
          :title="isCollapsed ? 'Quotations Engine' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url.startsWith('/quotations')
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <FileText class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Quotations Engine</span>
        </Link>
      </div>

      <!-- Section 4: Administration & Setup -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading">
          Admin & Setup
        </div>

        <Link
          href="/team/users"
          :title="isCollapsed ? 'Users & Team' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url.startsWith('/team/users')
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <Users class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Users & Team</span>
        </Link>

        <Link
          href="/team/roles"
          :title="isCollapsed ? 'Roles & Permissions' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url.startsWith('/team/roles')
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <ShieldCheck class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Roles & Matrix</span>
        </Link>

        <Link
          href="/masters"
          :title="isCollapsed ? 'Master Configurator' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url === '/masters'
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <Sliders class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Master Data</span>
        </Link>

        <Link
          href="/settings/company"
          :title="isCollapsed ? 'Company Profile & Settings' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-xs transition-all select-none group',
            $page.url.startsWith('/settings')
              ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold'
              : 'hover:bg-slate-900 text-slate-400 hover:text-white',
          ]"
        >
          <Settings class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
          <span v-if="!isCollapsed" class="truncate font-heading">Company Settings</span>
        </Link>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
  LayoutDashboard,
  Headset,
  TrendingUp,
  Building2,
  FolderTree,
  Shirt,
  Palette,
  FileText,
  Users,
  ShieldCheck,
  Sliders,
  Settings,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next';

const isCollapsed = ref(false);

const toggleSidebar = () => {
  isCollapsed.value = !isCollapsed.value;
};
</script>
