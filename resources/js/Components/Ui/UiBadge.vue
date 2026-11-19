<template>
  <span
    :class="[
      'inline-flex items-center font-semibold rounded-full border tracking-wide select-none',
      sizeClasses[size],
      variantClasses[variant],
    ]"
  >
    <!-- Optional Pulsating Status Dot -->
    <span v-if="dot" class="mr-1.5 flex h-2 w-2 relative items-center justify-center">
      <span
        :class="[
          'animate-ping absolute inline-flex h-full w-full rounded-full opacity-75',
          dotPulseClasses[variant] || 'bg-slate-400',
        ]"
      ></span>
      <span
        :class="[
          'relative inline-flex rounded-full h-1.5 w-1.5',
          dotSolidClasses[variant] || 'bg-slate-500',
        ]"
      ></span>
    </span>

    <slot />
  </span>
</template>

<script setup>
defineProps({
  variant: {
    type: String,
    default: 'neutral',
    validator: (val) => ['brand', 'success', 'warning', 'danger', 'info', 'purple', 'neutral'].includes(val),
  },
  size: {
    type: String,
    default: 'sm',
    validator: (val) => ['xs', 'sm', 'md'].includes(val),
  },
  dot: {
    type: Boolean,
    default: false,
  },
});

const sizeClasses = {
  xs: 'px-1.5 py-0.2 text-[9px]',
  sm: 'px-2 py-0.5 text-[10px]',
  md: 'px-2.5 py-1 text-xs',
};

const variantClasses = {
  brand: 'bg-emerald-50 text-emerald-800 border-emerald-200/80',
  success: 'bg-emerald-50 text-emerald-800 border-emerald-200/80',
  warning: 'bg-amber-50 text-amber-900 border-amber-200/80',
  danger: 'bg-rose-50 text-rose-800 border-rose-200/80',
  info: 'bg-sky-50 text-sky-800 border-sky-200/80',
  purple: 'bg-purple-50 text-purple-800 border-purple-200/80',
  neutral: 'bg-slate-100 text-slate-700 border-slate-200/70',
};

const dotPulseClasses = {
  brand: 'bg-emerald-400',
  success: 'bg-emerald-400',
  warning: 'bg-amber-400',
  danger: 'bg-rose-400',
  info: 'bg-sky-400',
  purple: 'bg-purple-400',
  neutral: 'bg-slate-400',
};

const dotSolidClasses = {
  brand: 'bg-emerald-600',
  success: 'bg-emerald-600',
  warning: 'bg-amber-600',
  danger: 'bg-rose-600',
  info: 'bg-sky-600',
  purple: 'bg-purple-600',
  neutral: 'bg-slate-600',
};
</script>
