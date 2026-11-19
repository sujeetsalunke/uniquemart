<template>
  <div class="space-y-1">
    <!-- Label -->
    <label
      v-if="label"
      :for="inputId"
      class="block text-xs font-semibold text-slate-700 tracking-tight"
    >
      {{ label }}
      <span v-if="required" class="text-rose-500 font-bold ml-0.5">*</span>
    </label>

    <!-- Input Wrapper with Optional Prefix/Suffix Icons -->
    <div class="relative rounded-xl shadow-2xs">
      <div
        v-if="prefixIcon || $slots.prefix"
        class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400"
      >
        <component :is="prefixIcon" v-if="prefixIcon" class="w-4 h-4" />
        <slot name="prefix" />
      </div>

      <input
        :id="inputId"
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :min="min"
        :max="max"
        :step="step"
        @input="$emit('update:modelValue', $event.target.value)"
        :class="[
          'w-full py-2 bg-slate-50 border rounded-xl text-xs sm:text-sm text-slate-900 placeholder-slate-400 transition-all duration-150',
          'focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600',
          'disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed',
          (prefixIcon || $slots.prefix) ? 'pl-9.5 pr-3' : 'px-3.5',
          ($slots.suffix) ? 'pr-9.5' : '',
          error
            ? 'border-rose-300 bg-rose-50/20 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20'
            : 'border-slate-200/90 hover:border-slate-300',
        ]"
      />

      <div
        v-if="$slots.suffix"
        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400"
      >
        <slot name="suffix" />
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
    type: [String, Number],
    default: '',
  },
  label: {
    type: String,
    default: null,
  },
  type: {
    type: String,
    default: 'text',
  },
  placeholder: {
    type: String,
    default: '',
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
  prefixIcon: {
    type: [Object, Function],
    default: null,
  },
  min: {
    type: [String, Number],
    default: null,
  },
  max: {
    type: [String, Number],
    default: null,
  },
  step: {
    type: [String, Number],
    default: null,
  },
  id: {
    type: String,
    default: null,
  },
});

defineEmits(['update:modelValue']);

const inputId = computed(() => props.id || 'input-' + Math.random().toString(36).substring(2, 9));
</script>
