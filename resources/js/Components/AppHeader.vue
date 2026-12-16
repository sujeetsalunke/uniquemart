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

      <!-- Global Search Bar with Keyboard Hint (Cmd/Ctrl+K) -->
      <div ref="searchContainerRef" class="relative max-w-md w-full hidden sm:block">
        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
          <Search class="h-4 w-4" />
        </span>
        <input
          ref="searchInputRef"
          v-model="searchQuery"
          type="text"
          placeholder="Search leads, clients, quote # (e.g. QT/26-27/0001)..."
          class="w-full pl-10 pr-14 py-2 bg-slate-100/80 border border-transparent rounded-xl text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition-all"
          @input="onSearchInput"
          @focus="() => { if (searchResults.length) showSearchDropdown = true; }"
          @keydown.esc="closeSearch"
        />
        <span class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none">
          <kbd class="px-1.5 py-0.5 text-[10px] font-mono text-slate-400 bg-white border border-slate-200 rounded-md shadow-2xs">⌘K</kbd>
        </span>

        <!-- Live Search Results Dropdown -->
        <div
          v-if="showSearchDropdown && searchQuery.trim().length >= 2"
          class="absolute left-0 right-0 mt-2 bg-white border border-slate-200 rounded-2xl shadow-xl overflow-hidden z-50 max-h-80 overflow-y-auto"
        >
          <div v-if="searching" class="px-4 py-3 text-xs text-slate-500">Searching...</div>
          <div v-else-if="!searchResults.length" class="px-4 py-3 text-xs text-slate-400 italic">
            No matching leads, customers, quotes, or orders found.
          </div>
          <div v-else class="divide-y divide-slate-100">
            <Link
              v-for="(item, idx) in searchResults"
              :key="idx"
              :href="item.url"
              @click="closeSearch"
              class="flex items-center justify-between px-4 py-2.5 hover:bg-sky-50/70 transition-colors"
            >
              <div class="min-w-0 pr-3">
                <p class="text-xs font-bold text-slate-900 truncate">{{ item.title }}</p>
                <p class="text-[11px] text-slate-500 truncate">{{ item.subtitle }}</p>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 shrink-0">
                {{ item.type }}
              </span>
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Right: Quick Actions, Notifications & Profile Dropdown -->
    <div class="flex items-center gap-2 sm:gap-3">
      <!-- Live Notification Bell Popover -->
      <UiDropdown align="right" width="w-72">
        <template #trigger>
          <button
            type="button"
            class="relative p-2 text-slate-500 hover:text-sky-700 rounded-xl hover:bg-slate-100 transition-all focus:outline-none focus:ring-2 focus:ring-sky-500/20"
            title="Notifications & SLA Reminders"
            aria-label="View notifications"
          >
            <Bell class="w-5 h-5" />
            <span
              v-if="notifications.total > 0"
              class="absolute top-2 right-2 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-white animate-pulse"
            ></span>
          </button>
        </template>

        <template #default>
          <div class="px-3.5 py-2.5 border-b border-slate-100 bg-slate-50/60 flex items-center justify-between">
            <span class="text-xs font-bold text-slate-900">Action Alerts</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" :class="notifications.total > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'">
              {{ notifications.total }} Pending
            </span>
          </div>

          <div class="py-1 text-xs">
            <Link href="/followups" class="flex items-center justify-between px-3.5 py-2.5 hover:bg-slate-50">
              <span class="text-slate-700 font-medium">Overdue Follow-ups</span>
              <span class="font-mono font-bold" :class="notifications.overdue_followups > 0 ? 'text-rose-600' : 'text-slate-400'">
                {{ notifications.overdue_followups }}
              </span>
            </Link>
            <Link href="/quotations" class="flex items-center justify-between px-3.5 py-2.5 hover:bg-slate-50">
              <span class="text-slate-700 font-medium">Pending Discount Approvals</span>
              <span class="font-mono font-bold" :class="notifications.pending_discount_approvals > 0 ? 'text-amber-600' : 'text-slate-400'">
                {{ notifications.pending_discount_approvals }}
              </span>
            </Link>
            <Link href="/orders/dispatch-queue" class="flex items-center justify-between px-3.5 py-2.5 hover:bg-slate-50">
              <span class="text-slate-700 font-medium">Overdue Dispatches</span>
              <span class="font-mono font-bold" :class="notifications.overdue_dispatches > 0 ? 'text-rose-600' : 'text-slate-400'">
                {{ notifications.overdue_dispatches }}
              </span>
            </Link>
          </div>

          <div v-if="notifications.recent_alerts?.length" class="border-t border-slate-100">
            <div class="px-3.5 py-2 bg-slate-50/70 flex items-center justify-between">
              <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Recent Alerts</span>
              <Link href="/notifications/mark-all-read" method="post" as="button" class="text-[10px] font-bold text-sky-600 hover:underline">
                Mark all read
              </Link>
            </div>
            <div class="max-h-56 overflow-y-auto divide-y divide-slate-100">
              <Link
                v-for="alert in notifications.recent_alerts"
                :key="alert.id"
                :href="alert.action_url || '/dashboard'"
                @click="$inertia.post(`/notifications/${alert.id}/read`, {}, { preserveScroll: true })"
                :class="['block px-3.5 py-2.5 hover:bg-sky-50/60 transition-colors', !alert.read_at ? 'bg-sky-50/30' : '']"
              >
                <div class="flex items-center justify-between gap-2">
                  <p class="text-[11px] font-bold text-slate-900 truncate">{{ alert.title }}</p>
                  <span v-if="!alert.read_at" class="w-1.5 h-1.5 rounded-full bg-sky-600 shrink-0"></span>
                </div>
                <p class="text-[10px] text-slate-500 line-clamp-2 mt-0.5">{{ alert.message }}</p>
              </Link>
            </div>
          </div>
        </template>
      </UiDropdown>

      <!-- User Profile Dropdown Menu -->
      <div class="pl-2 border-l border-slate-200">
        <UiDropdown align="right" width="w-60">
          <template #trigger="{ open }">
            <button
              type="button"
              :class="[
                'flex items-center gap-2.5 p-1 rounded-xl hover:bg-slate-100 transition-all focus:outline-none',
                open ? 'bg-slate-100 ring-2 ring-sky-500/20' : '',
              ]"
            >
              <div class="w-9 h-9 bg-sky-600 text-white rounded-xl flex items-center justify-center font-bold text-xs shadow-sm font-heading">
                {{ userInitials }}
              </div>
              <div class="hidden md:block text-left mr-1">
                <p class="text-xs font-bold text-slate-900 leading-tight font-heading">{{ userName }}</p>
                <span class="inline-block px-1.5 py-0.2 mt-0.5 bg-sky-50 text-sky-800 font-semibold text-[9px] rounded-md border border-sky-200/80 uppercase tracking-wider">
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
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import axios from 'axios';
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
const notifications = computed(() => page.props.notifications || {
  overdue_followups: 0,
  pending_discount_approvals: 0,
  overdue_dispatches: 0,
  total: 0,
});

const userInitials = computed(() => {
  const name = userName.value;
  return name.split(' ').map((n) => n[0]).join('').substring(0, 2).toUpperCase();
});

const searchInputRef = ref(null);
const searchContainerRef = ref(null);
const searchQuery = ref('');
const searchResults = ref([]);
const showSearchDropdown = ref(false);
const searching = ref(false);
let searchTimer = null;

const closeSearch = () => {
  showSearchDropdown.value = false;
};

const onSearchInput = () => {
  clearTimeout(searchTimer);
  const q = searchQuery.value.trim();
  if (q.length < 2) {
    searchResults.value = [];
    showSearchDropdown.value = false;
    return;
  }

  searching.value = true;
  showSearchDropdown.value = true;
  searchTimer = setTimeout(async () => {
    try {
      const { data } = await axios.get('/search', { params: { q } });
      searchResults.value = data.results || [];
    } catch {
      searchResults.value = [];
    } finally {
      searching.value = false;
    }
  }, 250);
};

const handleKeydown = (e) => {
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault();
    searchInputRef.value?.focus();
  }
};

const handleClickOutside = (e) => {
  if (searchContainerRef.value && !searchContainerRef.value.contains(e.target)) {
    showSearchDropdown.value = false;
  }
};

onMounted(() => {
  window.addEventListener('keydown', handleKeydown);
  document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown);
  document.removeEventListener('click', handleClickOutside);
  clearTimeout(searchTimer);
});
</script>
