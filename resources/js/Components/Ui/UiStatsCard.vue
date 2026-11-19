<template>
  <div
    :class="[
      'bg-white border border-slate-200/90 rounded-2.5xl p-5 shadow-card hover:shadow-card-hover transition-all duration-200 relative overflow-hidden group',
    ]"
  >
    <!-- Background Gradient Accent on Hover -->
    <div
      :class="[
        'absolute -right-8 -top-8 w-24 h-24 rounded-full opacity-10 group-hover:scale-150 transition-all duration-500 blur-xl pointer-events-none',
        glowClasses[variant] || 'bg-slate-400',
      ]"
    ></div>

    <div class="flex items-start justify-between relative z-10">
      <div>
        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider font-heading">
          {{ title }}
        </p>
        <p class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1 tracking-tight font-heading">
          {{ value }}
        </p>
      </div>

      <!-- Icon Box -->
      <div
        v-if="icon"
        :class="[
          'w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 border shadow-2xs',
          iconBoxClasses[variant] || 'bg-slate-50 text-slate-600 border-slate-200',
        ]"
      >
        <component :is="icon" class="w-5 h-5" />
      </div>
    </div>

    <!-- Bottom Indicator / Subtitle -->
    <div class="mt-4 flex items-center justify-between text-xs pt-3 border-t border-slate-100 relative z-10">
      <span class="text-slate-500 text-[11px] truncate mr-2">{{ subtitle }}</span>

      <!-- Trend Badge -->
      <span
        v-if="trend !== undefined && trend !== null"
        :class="[
          'inline-flex items-center px-1.5 py-0.5 rounded-md font-bold text-[10px] shrink-0',
          trendPositive
            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/60'
            : 'bg-rose-50 text-rose-700 border border-rose-200/60',
        ]"
      >
        <span class="mr-0.5">{{ trendPositive ? '↑' : '↓' }}</span>
        <span>{{ trend }}</span>
      </span>
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    required: true,
  },
  value: {
    type: [String, Number],
    required: true,
  },
  subtitle: {
    type: String,
    default: '',
  },
  trend: {
    type: [String, Number],
    default: null,
  },
  trendPositive: {
    type: Boolean,
    default: true,
  },
  icon: {
    type: [Object, Function],
    default: null,
  },
  variant: {
    type: String,
    default: 'brand',
    validator: (val) => ['brand', 'warning', 'danger', 'info', 'purple', 'neutral'].includes(val),
  },
});

const iconBoxClasses = {
  brand: 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
  warning: 'bg-amber-50 text-amber-700 border-amber-200/80',
  danger: 'bg-rose-50 text-rose-700 border-rose-200/80',
  info: 'bg-sky-50 text-sky-700 border-sky-200/80',
  purple: 'bg-purple-50 text-purple-700 border-purple-200/80',
  neutral: 'bg-slate-50 text-slate-700 border-slate-200/80',
};

const glowClasses = {
  brand: 'bg-emerald-500',
  warning: 'bg-amber-500',
  danger: 'bg-rose-500',
  info: 'bg-sky-500',
  purple: 'bg-purple-500',
  neutral: 'bg-slate-500',
};
</script>
