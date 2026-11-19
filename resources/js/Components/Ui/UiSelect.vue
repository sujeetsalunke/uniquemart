<template>
  <div class="space-y-1">
    <!-- Label -->
    <label
      v-if="label"
      :for="selectId"
      class="block text-xs font-semibold text-slate-700 tracking-tight"
    >
      {{ label }}
      <span v-if="required" class="text-rose-500 font-bold ml-0.5">*</span>
    </label>

    <!-- Select Wrapper with Custom Chevron -->
    <div class="relative rounded-xl shadow-2xs">
      <select
        :id="selectId"
        :value="modelValue"
        :required="required"
        :disabled="disabled"
        @change="$emit('update:modelValue', $event.target.value)"
        :class="[
          'w-full py-2 pl-3.5 pr-9 bg-slate-50 border rounded-xl text-xs sm:text-sm text-slate-900 transition-all duration-150 appearance-none',
          'focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600',
          'disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed',
          error
            ? 'border-rose-300 bg-rose-50/20 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20'
            : 'border-slate-200/90 hover:border-slate-300',
        ]"
      >
        <slot />
      </select>

      <!-- Custom Chevron SVG Icon -->
      <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </div>
    </div>

    <!-- Error Message -->
    <p v-if="error" class="text-[11px] text-rose-600 font-medium flex items-center gap-1 mt-1">
      <span>•</span>
      <span>{{ error }}</span>
    </p>

    <!-- Helper Text -->
    <p v-else-if="helper" class="text-[11px] text-slate-500 mt-1">
      {{ helper }}
    </p>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: {
    type: [String, Number, Boolean, null],
    default: '',
  },
  label: {
    type: String,
    default: null,
  },
  required: {
    type: Boolean,
    default: false,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  error: {
    type: String,
    default: null,
  },
  helper: {
    type: String,
    default: null,
  },
  id: {
    type: String,
    default: null,
  },
});

defineEmits(['update:modelValue']);

const selectId = computed(() => props.id || 'select-' + Math.random().toString(36).substring(2, 9));
</script>
