<template>
  <header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between shadow-sm">
    <!-- Left: Mobile Menu Toggle & Global Search -->
    <div class="flex items-center gap-4 flex-1">
      <button @click="$emit('toggle-sidebar')" class="lg:hidden text-slate-500 hover:text-slate-700 p-2 rounded-lg hover:bg-slate-100">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
      </button>

      <!-- Global Search Bar -->
      <div class="relative max-w-md w-full hidden sm:block">
        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </span>
        <input 
          type="text" 
          placeholder="Search leads, customers, quote # (e.g. QT/26-27/0001)..." 
          class="w-full pl-9 pr-4 py-2 bg-slate-100 border border-transparent rounded-xl text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-emerald-500 focus:outline-none transition-all"
        />
      </div>
    </div>

    <!-- Right: Notifications & Profile Dropdown -->
    <div class="flex items-center gap-3">
      <!-- SLA Alert Bell Indicator -->
      <button class="relative p-2 text-slate-500 hover:text-emerald-600 rounded-xl hover:bg-slate-100 transition-all">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-white"></span>
      </button>

      <!-- User Profile Badge -->
      <div class="flex items-center gap-3 pl-3 border-l border-slate-200">
        <div class="w-9 h-9 bg-emerald-600 text-white rounded-xl flex items-center justify-center font-bold text-sm shadow-md shadow-emerald-600/20">
          {{ userInitials }}
        </div>
        <div class="hidden md:block text-left">
          <p class="text-xs font-semibold text-slate-800 leading-tight">{{ userName }}</p>
          <span class="inline-block px-2 py-0.5 mt-0.5 bg-emerald-50 text-emerald-700 font-medium text-[10px] rounded-md border border-emerald-100 uppercase tracking-wider">
            {{ userRole }}
          </span>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();

const userName = computed(() => page.props.auth?.user?.name || 'System User');
const userRole = computed(() => page.props.auth?.user?.role?.display_name || 'Owner');

const userInitials = computed(() => {
  const name = userName.value;
  return name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
});
</script>
