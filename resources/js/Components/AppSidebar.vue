<template>
  <aside
    :class="[
      'bg-white text-slate-700 min-h-screen flex flex-col transition-all duration-300 relative z-30 shadow-xs border-r border-slate-200/90 font-sans',
      isCollapsed ? 'w-20' : 'w-64',
    ]"
  >
    <!-- Brand Header -->
    <div class="h-16 flex items-center justify-between px-3 border-b border-slate-100 bg-white">
      <Link v-if="!isCollapsed" href="/dashboard" class="flex items-center gap-2.5 overflow-hidden group">
        <img
          src="/images/unique-world-logo.jpg"
          alt="Unique World"
          class="h-9 w-auto max-w-[170px] object-contain transition-transform group-hover:scale-102"
        />
      </Link>
      <Link v-else href="/dashboard" class="mx-auto block" title="Unique World">
        <img
          src="/images/unique-world-icon.png"
          alt="Unique World"
          class="w-9 h-9 object-contain"
        />
      </Link>

      <!-- Collapse Toggle Button -->
      <button
        @click="toggleSidebar"
        class="p-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-500 hover:text-slate-900 transition-all border border-slate-200 focus:outline-none shrink-0"
        :title="isCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        :aria-label="isCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
      >
        <ChevronRight v-if="isCollapsed" class="w-4 h-4" />
        <ChevronLeft v-else class="w-4 h-4" />
      </button>
    </div>

    <!-- Signature Brand Accent Stripe -->
    <UniqueStripe size="xs" />

    <!-- Navigation Menu Items -->
    <div class="flex-1 py-5 px-3 space-y-6 overflow-y-auto">
      <!-- Section 1: Main Workspace -->
      <div class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading mb-1.5">
          Workspace
        </div>

        <Link
          v-if="can('dashboard', 'view')"
          href="/dashboard"
          :title="isCollapsed ? 'Dashboard' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/dashboard'
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <LayoutDashboard :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url === '/dashboard' ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Dashboard</span>
        </Link>

        <Link
          v-if="can('leads', 'view')"
          href="/followups"
          :title="isCollapsed ? 'Telecaller Desk' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/followups'
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Headset :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url === '/followups' ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="flex-1 flex items-center justify-between truncate font-heading">
            <span>Telecaller Desk</span>
            <span class="px-1.5 py-0.5 bg-rose-50 text-rose-700 border border-rose-200/80 text-[9px] font-bold rounded-full tracking-wider animate-pulse">SLA</span>
          </span>
        </Link>
      </div>

      <!-- Section 2: Sales & Pipeline -->
      <div v-if="can('leads', 'view') || can('customers', 'view')" class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading mb-1.5">
          Sales & Pipeline
        </div>

        <Link
          v-if="can('leads', 'view')"
          href="/leads"
          :title="isCollapsed ? 'Leads Pipeline' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/leads')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <TrendingUp :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/leads') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Leads Pipeline</span>
        </Link>

        <Link
          v-if="can('customers', 'view')"
          href="/customers"
          :title="isCollapsed ? 'Customer Directory' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/customers'
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Building2 :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url === '/customers' ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Customer Directory</span>
        </Link>
      </div>

      <!-- Section 3: Merchandise & Quotations -->
      <div v-if="can('categories', 'view') || can('products', 'view') || can('quotations', 'view')" class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading mb-1.5">
          Merchandise & Quotes
        </div>

        <Link
          v-if="can('categories', 'view')"
          href="/products/categories"
          :title="isCollapsed ? 'Product Categories' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/products/categories')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <FolderTree :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/products/categories') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Categories</span>
        </Link>

        <Link
          v-if="can('products', 'view')"
          href="/products"
          :title="isCollapsed ? 'Products Catalog' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/products' || $page.url === '/products/create'
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Shirt :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', ($page.url === '/products' || $page.url === '/products/create') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Products Catalog</span>
        </Link>

        <Link
          v-if="can('products', 'update')"
          href="/customization-options"
          :title="isCollapsed ? 'Branding Options' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url === '/customization-options'
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Palette :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url === '/customization-options' ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Branding Options</span>
        </Link>

        <Link
          v-if="can('quotations', 'view')"
          href="/quotations"
          :title="isCollapsed ? 'Quotations Engine' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/quotations')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <FileText :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/quotations') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Quotations Engine</span>
        </Link>
      </div>

      <!-- Section 3.5: Orders & Fulfillment -->
      <div v-if="can('orders', 'view') || can('dispatch', 'view')" class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading mb-1.5">
          Orders & Fulfillment
        </div>

        <Link
          v-if="can('orders', 'view')"
          href="/orders"
          :title="isCollapsed ? 'Orders Pipeline' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/orders') && !$page.url.startsWith('/orders/dispatch-queue')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <PackageCheck :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', ($page.url.startsWith('/orders') && !$page.url.startsWith('/orders/dispatch-queue')) ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Orders Pipeline</span>
        </Link>

        <Link
          v-if="can('dispatch', 'view')"
          href="/orders/dispatch-queue"
          :title="isCollapsed ? 'Dispatch Desk' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/orders/dispatch-queue')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Truck :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/orders/dispatch-queue') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Dispatch Desk</span>
        </Link>
      </div>

      <!-- Section 4: Administration & Setup -->
      <div v-if="can('users', 'view') || can('roles', 'view') || can('masters', 'view') || can('settings', 'view') || can('marketing', 'view') || can('reports', 'view') || can('audits', 'view')" class="space-y-1">
        <div v-if="!isCollapsed" class="px-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest font-heading mb-1.5">
          Admin & Setup
        </div>

        <Link
          v-if="can('users', 'view')"
          href="/team/users"
          :title="isCollapsed ? 'Users & Team' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/team/users')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Users :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/team/users') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Users & Team</span>
        </Link>

        <Link
          v-if="can('roles', 'view')"
          href="/team/roles"
          :title="isCollapsed ? 'Roles & Permissions' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/team/roles')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <ShieldCheck :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/team/roles') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Roles & Matrix</span>
        </Link>

        <Link
          v-if="can('masters', 'view')"
          href="/masters"
          :title="isCollapsed ? 'Unified Masters Hub' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/masters')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Sliders :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/masters') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="flex-1 flex items-center justify-between truncate font-heading">
            <span>Masters & Setup</span>
            <span class="px-1.5 py-0.2 bg-emerald-50 text-emerald-800 border border-emerald-200/80 text-[9px] font-bold rounded-full font-mono">4 Groups</span>
          </span>
        </Link>

        <Link
          v-if="scope('settings', 'view') === 'company' && scope('email', 'view') === 'company'"
          href="/email-center"
          :title="isCollapsed ? 'Email Center' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/email-center')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Mail class="w-4 h-4 shrink-0" />
          <span v-if="!isCollapsed" class="truncate font-heading">Email Center</span>
        </Link>

        <Link
          v-if="can('settings', 'view')"
          href="/settings/company"
          :title="isCollapsed ? 'Company Profile & Settings' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/settings')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Settings :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/settings') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Company Settings</span>
        </Link>

        <Link
          v-if="can('marketing', 'view')"
          href="/marketing/campaigns"
          :title="isCollapsed ? 'Bulk Campaigns' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/marketing/campaigns')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <TrendingUp :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/marketing/campaigns') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Bulk Campaigns</span>
        </Link>

        <Link
          v-if="can('marketing', 'view')"
          href="/marketing/sequences"
          :title="isCollapsed ? 'Drip Sequences' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/marketing/sequences')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Sliders :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/marketing/sequences') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Drip Sequences</span>
        </Link>

        <Link
          v-if="can('marketing', 'view')"
          href="/website-cms"
          :title="isCollapsed ? 'Website CMS' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/website-cms')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <Globe :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/website-cms') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Website CMS</span>
        </Link>

        <Link
          v-if="can('reports', 'view')"
          href="/reports"
          :title="isCollapsed ? 'Reports & Analytics' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/reports')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <BarChart3 :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/reports') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="flex-1 flex items-center justify-between truncate font-heading">
            <span>Reports &amp; BI</span>
            <span class="px-1.5 py-0.2 bg-sky-50 text-sky-700 border border-sky-200/80 text-[9px] font-bold rounded-full font-mono">16</span>
          </span>
        </Link>

        <Link
          v-if="can('audits', 'view')"
          href="/admin/audit-logs"
          :title="isCollapsed ? 'Security Audit Logs' : ''"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs transition-all select-none group border',
            $page.url.startsWith('/admin/audit-logs')
              ? 'bg-sky-50 text-sky-900 font-bold border-sky-200/80 shadow-2xs'
              : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-200/60 font-medium',
          ]"
        >
          <History :class="['w-4 h-4 shrink-0 transition-transform group-hover:scale-110', $page.url.startsWith('/admin/audit-logs') ? 'text-sky-600' : 'text-slate-400 group-hover:text-slate-700']" />
          <span v-if="!isCollapsed" class="truncate font-heading">Audit Logs</span>
        </Link>
      </div>
    </div>
  </aside>
</template>

<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import UniqueStripe from '@/Components/UniqueStripe.vue';
import { usePermissions } from '@/composables/usePermissions';
import {
  LayoutDashboard,
  PackageCheck,
  Truck,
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
  Mail,
  ChevronLeft,
  ChevronRight,
  BarChart3,
  History,
  Globe,
} from 'lucide-vue-next';

const isCollapsed = ref(false);
const { can, scope } = usePermissions();

const toggleSidebar = () => {
  isCollapsed.value = !isCollapsed.value;
};
</script>
