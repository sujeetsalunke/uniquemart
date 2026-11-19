<template>
  <div
    :class="[
      'bg-white border border-slate-200/90 rounded-2.5xl shadow-card transition-all duration-200 overflow-hidden',
      hover ? 'hover:shadow-card-hover hover:border-slate-300' : '',
    ]"
  >
    <!-- Card Header -->
    <div
      v-if="$slots.header || title"
      class="px-5 py-4 border-b border-slate-100 flex items-center justify-between"
    >
      <slot name="header">
        <div>
          <h3 v-if="title" class="font-bold text-sm text-slate-900 tracking-tight font-heading">{{ title }}</h3>
          <p v-if="subtitle" class="text-xs text-slate-500 mt-0.5">{{ subtitle }}</p>
        </div>
        <div v-if="$slots.actions">
          <slot name="actions" />
        </div>
      </slot>
    </div>

    <!-- Card Body -->
    <div :class="padding ? 'p-5 sm:p-6' : ''">
      <slot />
    </div>

    <!-- Card Footer -->
    <div
      v-if="$slots.footer"
      class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between text-xs"
    >
      <slot name="footer" />
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    default: null,
  },
  subtitle: {
    type: String,
    default: null,
  },
  hover: {
    type: Boolean,
    default: false,
  },
  padding: {
    type: Boolean,
    default: true,
  },
});
</script>
