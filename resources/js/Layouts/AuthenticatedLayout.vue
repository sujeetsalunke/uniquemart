<template>
  <div class="min-h-screen flex bg-slate-50 font-sans antialiased text-slate-900">
    <!-- Sidebar Navigation -->
    <AppSidebar class="hidden lg:flex shrink-0" />

    <!-- Main Workspace Container -->
    <div class="flex-1 flex flex-col min-w-0">
      <AppHeader @toggle-sidebar="mobileSidebarOpen = !mobileSidebarOpen" />

      <!-- Mobile Sidebar Overlay -->
      <div v-if="mobileSidebarOpen" class="fixed inset-0 z-40 lg:hidden flex">
        <div @click="mobileSidebarOpen = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <AppSidebar class="relative z-50 shrink-0" />
      </div>

      <!-- Main Page Slot Workspace -->
      <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
        <!-- Flash Alert Messages -->
        <div v-if="$page.props.flash?.success" class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm flex items-center gap-3 shadow-sm">
          <span>✅</span>
          <span>{{ $page.props.flash.success }}</span>
        </div>

        <div v-if="$page.props.flash?.error" class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm flex items-center gap-3 shadow-sm">
          <span>⚠️</span>
          <span>{{ $page.props.flash.error }}</span>
        </div>

        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import AppHeader from '@/Components/AppHeader.vue';
import AppSidebar from '@/Components/AppSidebar.vue';

const mobileSidebarOpen = ref(false);
</script>
