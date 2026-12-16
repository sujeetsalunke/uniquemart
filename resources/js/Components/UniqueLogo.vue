<template>
  <div class="inline-flex flex-col items-center">
    <div v-if="variant === 'icon'" :class="['relative overflow-hidden flex items-center justify-center shrink-0', iconSizeClass]">
      <img
        src="/images/unique-world-icon.png"
        alt="Unique World Emblem"
        class="w-full h-full object-contain drop-shadow-xs"
        loading="eager"
      />
    </div>

    <div v-else :class="['relative flex items-center', fullSizeClass]">
      <img
        src="/images/unique-world-logo.jpg"
        alt="Unique World"
        class="w-full h-auto object-contain drop-shadow-xs"
        loading="eager"
      />
    </div>

    <!-- Optional Signature 4-Color Stripe -->
    <UniqueStripe v-if="withStripe" :size="stripeSize" :rounded="true" class="w-full mt-1.5" />
  </div>
</template>

<script setup>
import { computed } from 'vue';
import UniqueStripe from '@/Components/UniqueStripe.vue';

const props = defineProps({
  variant: {
    type: String,
    default: 'full', // 'full' or 'icon'
  },
  size: {
    type: String,
    default: 'md', // 'sm', 'md', 'lg', 'xl'
  },
  withStripe: {
    type: Boolean,
    default: false,
  },
  stripeSize: {
    type: String,
    default: 'sm',
  },
});

const iconSizeClass = computed(() => {
  switch (props.size) {
    case 'sm': return 'w-7 h-7';
    case 'lg': return 'w-12 h-12';
    case 'xl': return 'w-16 h-16';
    default: return 'w-9 h-9';
  }
});

const fullSizeClass = computed(() => {
  switch (props.size) {
    case 'sm': return 'max-w-[120px]';
    case 'lg': return 'max-w-[220px]';
    case 'xl': return 'max-w-[280px]';
    default: return 'max-w-[160px]';
  }
});
</script>
