<template>
  <div :class="['flex overflow-hidden shrink-0', heightClass, roundedClass]">
    <div class="w-1/4 bg-[#0284C7]" title="Royal Blue"></div>
    <div class="w-1/4 bg-[#DC2626]" title="Crimson Red"></div>
    <div class="w-1/4 bg-[#16A34A]" title="Emerald Green"></div>
    <div class="w-1/4 bg-[#F59E0B]" title="Amber Gold"></div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  size: {
    type: String,
    default: 'sm', // xs (1px), sm (2px), md (4px), lg (6px)
  },
  rounded: {
    type: Boolean,
    default: false,
  },
});

const heightClass = computed(() => {
  switch (props.size) {
    case 'xs': return 'h-0.5';
    case 'md': return 'h-1.5';
    case 'lg': return 'h-2';
    default: return 'h-1';
  }
});

const roundedClass = computed(() => (props.rounded ? 'rounded-full' : ''));
</script>
