<template>
  <div class="min-h-screen flex bg-slate-50 font-sans antialiased text-slate-900 selection:bg-emerald-500 selection:text-white">
    <!-- Sidebar Navigation (Desktop) -->
    <AppSidebar class="hidden lg:flex shrink-0" />

    <!-- Main Workspace Container -->
    <div class="flex-1 flex flex-col min-w-0">
      <AppHeader @toggle-sidebar="mobileSidebarOpen = !mobileSidebarOpen" />

      <!-- Mobile Sidebar Drawer Overlay -->
      <Transition
        enter-active-class="transition-opacity duration-300 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity duration-200 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div v-if="mobileSidebarOpen" class="fixed inset-0 z-40 lg:hidden flex">
          <div @click="mobileSidebarOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm"></div>
          <AppSidebar class="relative z-50 shrink-0 shadow-2xl" />
        </div>
      </Transition>

      <!-- Main Page Slot Workspace -->
      <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">
        <!-- Flash Alert Messages via UiAlert -->
        <TransitionGroup
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="opacity-0 -translate-y-2"
          enter-to-class="opacity-100 translate-y-0"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="opacity-100 translate-y-0"
          leave-to-class="opacity-0 -translate-y-2"
        >
          <UiAlert
            v-if="$page.props.flash?.success || $page.props.flash?.status"
            key="flash-success"
            variant="success"
            title="Success"
            class="mb-4"
          >
            {{ $page.props.flash.success || $page.props.flash.status }}
          </UiAlert>

          <UiAlert
            v-if="$page.props.flash?.error || $page.props.errors?.error"
            key="flash-error"
            variant="error"
            title="Error Notice"
            class="mb-4"
          >
            {{ $page.props.flash?.error || $page.props.errors?.error }}
          </UiAlert>
        </TransitionGroup>

        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import AppHeader from '@/Components/AppHeader.vue';
import AppSidebar from '@/Components/AppSidebar.vue';
import UiAlert from '@/Components/Ui/UiAlert.vue';

const mobileSidebarOpen = ref(false);
</script>
