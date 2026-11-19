<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    :class="[
      'inline-flex items-center justify-center font-semibold rounded-xl transition-all duration-150 select-none',
      'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2',
      'disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none',
      'active:scale-[0.98]',
      sizeClasses[size],
      variantClasses[variant],
    ]"
  >
    <!-- Loading Spinner -->
    <svg
      v-if="loading"
      class="animate-spin -ml-0.5 mr-2 h-4 w-4 text-current"
      xmlns="http://www.w3.org/2000/svg"
      fill="none"
      viewBox="0 0 24 24"
    >
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
    </svg>

    <!-- Prefix Icon / Slot -->
    <span v-if="$slots.prefix && !loading" class="mr-1.5 -ml-0.5 inline-flex items-center">
      <slot name="prefix" />
    </span>

    <!-- Main Button Content -->
    <span><slot /></span>

    <!-- Suffix Icon / Slot -->
    <span v-if="$slots.suffix" class="ml-1.5 -mr-0.5 inline-flex items-center">
      <slot name="suffix" />
    </span>
  </button>
</template>

<script setup>
const props = defineProps({
  variant: {
    type: String,
    default: 'primary',
    validator: (val) => ['primary', 'secondary', 'outline', 'ghost', 'danger', 'dark'].includes(val),
  },
  size: {
    type: String,
    default: 'md',
    validator: (val) => ['xs', 'sm', 'md', 'lg'].includes(val),
  },
  loading: {
    type: Boolean,
    default: false,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  type: {
    type: String,
    default: 'button',
  },
});

const sizeClasses = {
  xs: 'px-2.5 py-1 text-xs gap-1',
  sm: 'px-3 py-1.5 text-xs gap-1.5',
  md: 'px-4 py-2 text-xs sm:text-sm gap-2',
  lg: 'px-5 py-2.5 text-sm sm:text-base gap-2.5',
};

const variantClasses = {
  primary: 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-sm shadow-emerald-600/25 border border-emerald-500/30',
  secondary: 'bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200/80 shadow-2xs',
  outline: 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 hover:border-slate-300 shadow-2xs',
  ghost: 'bg-transparent hover:bg-slate-100 text-slate-600 hover:text-slate-900',
  danger: 'bg-rose-600 hover:bg-rose-500 text-white shadow-sm shadow-rose-600/25 border border-rose-500/30',
  dark: 'bg-slate-900 hover:bg-slate-800 text-white shadow-sm border border-slate-800',
};
</script>
