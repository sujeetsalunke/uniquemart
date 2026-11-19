<template>
  <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/90 px-4 sm:px-6 flex items-center justify-between shadow-xs">
    <!-- Left: Mobile Menu Toggle & Global Search -->
    <div class="flex items-center gap-4 flex-1">
      <button
        @click="$emit('toggle-sidebar')"
        class="lg:hidden text-slate-500 hover:text-slate-900 p-2 rounded-xl hover:bg-slate-100 transition-all focus:outline-none"
        aria-label="Toggle mobile navigation menu"
      >
        <Menu class="w-5 h-5" />
      </button>

      <!-- Global Search Bar with Keyboard Hint -->
      <div class="relative max-w-md w-full hidden sm:block">
        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
          <Search class="h-4 w-4" />
        </span>
        <input
          type="text"
          placeholder="Search leads, clients, quote # (e.g. QT/26-27/0001)..."
          class="w-full pl-10 pr-14 py-2 bg-slate-100/80 border border-transparent rounded-xl text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none transition-all"
        />
        <span class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none">
          <kbd class="px-1.5 py-0.5 text-[10px] font-mono text-slate-400 bg-white border border-slate-200 rounded-md shadow-2xs">⌘K</kbd>
        </span>
      </div>
    </div>

    <!-- Right: Quick Actions, Notifications & Profile Dropdown -->
    <div class="flex items-center gap-2 sm:gap-3">
      <!-- Notification Alert Bell Indicator -->
      <button
        class="relative p-2 text-slate-500 hover:text-emerald-700 rounded-xl hover:bg-slate-100 transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
        title="Notifications & SLA Reminders"
        aria-label="View notifications"
      >
        <Bell class="w-5 h-5" />
        <span class="absolute top-2 right-2 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-white animate-pulse"></span>
      </button>

      <!-- User Profile Dropdown Menu -->
      <div class="pl-2 border-l border-slate-200">
        <UiDropdown align="right" width="w-60">
          <template #trigger="{ open }">
            <button
              type="button"
              :class="[
                'flex items-center gap-2.5 p-1 rounded-xl hover:bg-slate-100 transition-all focus:outline-none',
                open ? 'bg-slate-100 ring-2 ring-emerald-500/20' : '',
              ]"
            >
              <div class="w-9 h-9 bg-gradient-to-tr from-emerald-600 to-teal-500 text-white rounded-xl flex items-center justify-center font-bold text-xs shadow-sm shadow-emerald-600/30 font-heading">
                {{ userInitials }}
              </div>
              <div class="hidden md:block text-left mr-1">
                <p class="text-xs font-bold text-slate-900 leading-tight font-heading">{{ userName }}</p>
                <span class="inline-block px-1.5 py-0.2 mt-0.5 bg-emerald-50 text-emerald-800 font-semibold text-[9px] rounded-md border border-emerald-200/80 uppercase tracking-wider">
                  {{ userRole }}
                </span>
              </div>
              <ChevronDown class="w-3.5 h-3.5 text-slate-400 hidden md:block" />
            </button>
          </template>

          <template #default>
            <!-- User Info Summary in Dropdown -->
            <div class="px-3.5 py-2.5 border-b border-slate-100 bg-slate-50/50">
              <p class="text-xs font-bold text-slate-900 font-heading">{{ userName }}</p>
              <p class="text-[11px] text-slate-500 truncate">{{ userEmail }}</p>
            </div>

            <!-- Navigation Links -->
            <div class="py-1">
              <Link
                href="/profile/security"
                class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-slate-700 hover:text-slate-900 hover:bg-slate-50 rounded-lg transition-colors"
              >
                <Shield class="w-4 h-4 text-slate-400" />
                <span>Security & Password</span>
              </Link>

              <Link
                href="/settings/company"
                class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-slate-700 hover:text-slate-900 hover:bg-slate-50 rounded-lg transition-colors"
              >
                <Settings class="w-4 h-4 text-slate-400" />
                <span>Company Settings</span>
              </Link>
            </div>

            <!-- Logout Link -->
            <div class="pt-1 border-t border-slate-100">
              <Link
                href="/logout"
                method="post"
                as="button"
                class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-lg transition-colors text-left"
              >
                <LogOut class="w-4 h-4 text-rose-500" />
                <span>Sign Out</span>
              </Link>
            </div>
          </template>
        </UiDropdown>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import {
  Menu,
  Search,
  Bell,
  ChevronDown,
  Shield,
  Settings,
  LogOut,
} from 'lucide-vue-next';
import UiDropdown from '@/Components/Ui/UiDropdown.vue';

defineEmits(['toggle-sidebar']);

const page = usePage();

const userName = computed(() => page.props.auth?.user?.name || 'System User');
const userEmail = computed(() => page.props.auth?.user?.email || 'user@uniquemart.com');
const userRole = computed(() => page.props.auth?.user?.role?.display_name || 'Owner');

const userInitials = computed(() => {
  const name = userName.value;
  return name.split(' ').map((n) => n[0]).join('').substring(0, 2).toUpperCase();
});
</script>
