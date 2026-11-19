<template>
  <aside
    :class="[
      'bg-white text-slate-700 min-h-screen flex flex-col transition-all duration-300 relative z-30 shadow-xs border-r border-slate-200/90 font-sans',
      isCollapsed ? 'w-20' : 'w-64',
    ]"
  >
    <!-- Brand Header -->
    <div class="h-16 flex items-center justify-between px-4 border-b border-slate-100 bg-white">
      <div v-if="!isCollapsed" class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white font-black shadow-sm shadow-emerald-600/20 font-heading">
          UM
        </div>
        <div>
          <div class="font-black text-slate-900 text-sm tracking-wide font-heading">UNIQUE MART</div>
          <div class="text-[9px] text-emerald-700 font-bold uppercase tracking-widest">B2B Merchandise CRM</div>
        </div>
      </div>
      <div v-else class="w-9 h-9 mx-auto rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white font-black shadow-sm shadow-emerald-600/20 font-heading">
        UM
      </div>

      <!-- Collapse Toggle Button -->
      <button
        @click="toggleSidebar"
        class="p-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-500 hover:text-slate-900 transition-all border border-slate-200 focus:outline-none"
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
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading mb-1.5">
          Workspace
        </div>

        <Link
          href="/dashboard"
          :title="isCollapsed ? 'Dashboard' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/dashboard'
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <LayoutDashboard :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url === '/dashboard' ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Dashboard</span>
        </Link>

        <Link
          href="/followups"
          :title="isCollapsed ? 'Telecaller Desk' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/followups'
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Headset :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url === '/followups' ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="flex-1 flex items-center justify-between truncate font-heading">
            <span>Telecaller Desk</span>
            <span class="px-1.5 py-0.5 bg-rose-50 text-rose-700 border border-rose-200/80 text-[9px] font-bold rounded-full tracking-wider animate-pulse">SLA</span>
          </span>
        </Link>
      </div>

      <!-- Section 2: Sales & Pipeline -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading mb-1.5">
          Sales & Pipeline
        </div>

        <Link
          href="/leads"
          :title="isCollapsed ? 'Leads Pipeline' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/leads')
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <TrendingUp :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/leads') ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Leads Pipeline</span>
        </Link>

        <Link
          href="/customers"
          :title="isCollapsed ? 'Customer Directory' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/customers'
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Building2 :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url === '/customers' ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Customer Directory</span>
        </Link>
      </div>

      <!-- Section 3: Merchandise & Quotations -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading mb-1.5">
          Merchandise & Quotes
        </div>

        <Link
          href="/products/categories"
          :title="isCollapsed ? 'Product Categories' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/products/categories')
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <FolderTree :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/products/categories') ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Categories</span>
        </Link>

        <Link
          href="/products"
          :title="isCollapsed ? 'Products Catalog' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/products' || $page.url === '/products/create'
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Shirt :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', ($page.url === '/products' || $page.url === '/products/create') ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Products Catalog</span>
        </Link>

        <Link
          href="/customization-options"
          :title="isCollapsed ? 'Branding Options' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/customization-options'
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Palette :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url === '/customization-options' ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Branding Options</span>
        </Link>

        <Link
          href="/quotations"
          :title="isCollapsed ? 'Quotations Engine' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/quotations')
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <FileText :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/quotations') ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Quotations Engine</span>
        </Link>
      </div>

      <!-- Section 4: Administration & Setup -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading mb-1.5">
          Admin & Setup
        </div>

        <Link
          href="/team/users"
          :title="isCollapsed ? 'Users & Team' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/team/users')
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Users :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/team/users') ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Users & Team</span>
        </Link>

        <Link
          href="/team/roles"
          :title="isCollapsed ? 'Roles & Permissions' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/team/roles')
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <ShieldCheck :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/team/roles') ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Roles & Matrix</span>
        </Link>

        <Link
          href="/masters"
          :title="isCollapsed ? 'Master Configurator' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/masters'
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Sliders :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url === '/masters' ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Master Data</span>
        </Link>

        <Link
          href="/settings/company"
          :title="isCollapsed ? 'Company Profile & Settings' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/settings')
              ? 'bg-emerald-50 text-emerald-800 font-bold border-emerald-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Settings :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/settings') ? 'text-emerald-700' : 'text-slate-400 group-hover:text-slate-700']" />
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
