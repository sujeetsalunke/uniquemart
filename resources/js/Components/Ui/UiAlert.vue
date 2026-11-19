<template>
  <div
    v-if="visible"
    :class="[
      'p-4 rounded-2xl border flex items-start justify-between gap-3 shadow-2xs transition-all duration-200',
      variantClasses[variant],
    ]"
    role="alert"
  >
    <div class="flex items-start gap-3">
      <!-- Icon Indicator -->
      <component
        :is="iconComponent"
        :class="['w-5 h-5 shrink-0 mt-0.5', iconColorClasses[variant]]"
      />

      <div>
        <p v-if="title" class="font-bold text-xs sm:text-sm tracking-tight leading-snug">
          {{ title }}
        </p>
        <div class="text-xs mt-0.5 leading-relaxed opacity-95">
          <slot />
        </div>
      </div>
    </div>

    <!-- Dismiss Button -->
    <button
      v-if="dismissible"
      type="button"
      @click="dismiss"
      class="p-1 -mr-1 -mt-1 rounded-lg text-current opacity-60 hover:opacity-100 hover:bg-black/5 transition-all focus:outline-none"
      aria-label="Dismiss alert"
    >
      <X class="w-4 h-4" />
    </button>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import {
  CheckCircle2,
  AlertCircle,
  AlertTriangle,
  Info,
  X,
} from 'lucide-vue-next';

const props = defineProps({
  variant: {
    type: String,
    default: 'info',
    validator: (val) => ['success', 'error', 'warning', 'info'].includes(val),
  },
  title: {
    type: String,
    default: null,
  },
  dismissible: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(['dismiss']);
const visible = ref(true);

function dismiss() {
  visible.value = false;
  emit('dismiss');
}

const iconComponent = computed(() => {
  switch (props.variant) {
    case 'success':
      return CheckCircle2;
    case 'error':
      return AlertCircle;
    case 'warning':
      return AlertTriangle;
    default:
      return Info;
  }
});

const variantClasses = {
  success: 'bg-emerald-50/90 text-emerald-950 border-emerald-200/80',
  error: 'bg-rose-50/90 text-rose-950 border-rose-200/80',
  warning: 'bg-amber-50/90 text-amber-950 border-amber-200/80',
  info: 'bg-sky-50/90 text-sky-950 border-sky-200/80',
};

const iconColorClasses = {
  success: 'text-emerald-600',
  error: 'text-rose-600',
  warning: 'text-amber-600',
  info: 'text-sky-600',
};
</script>
