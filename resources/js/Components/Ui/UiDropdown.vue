<template>
  <div class="relative inline-block text-left" ref="dropdownRef">
    <!-- Trigger Slot -->
    <div @click="toggle" class="cursor-pointer inline-flex">
      <slot name="trigger" :open="isOpen" />
    </div>

    <!-- Dropdown Menu Popover -->
    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="opacity-0 scale-95 translate-y-1"
      enter-to-class="opacity-100 scale-100 translate-y-0"
      leave-active-class="transition duration-100 ease-in"
      leave-from-class="opacity-100 scale-100 translate-y-0"
      leave-to-class="opacity-0 scale-95 translate-y-1"
    >
      <div
        v-if="isOpen"
        :class="[
          'absolute z-50 mt-2 rounded-2xl bg-white border border-slate-200/90 shadow-dropdown p-1.5 focus:outline-none overflow-hidden',
          width,
          align === 'right' ? 'right-0 origin-top-right' : 'left-0 origin-top-left',
        ]"
      >
        <div @click="closeOnClick ? close() : null">
          <slot :close="close" />
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
  align: {
    type: String,
    default: 'right',
    validator: (val) => ['left', 'right'].includes(val),
  },
  width: {
    type: String,
    default: 'w-56',
  },
  closeOnClick: {
    type: Boolean,
    default: true,
  },
});

const isOpen = ref(false);
const dropdownRef = ref(null);

function toggle() {
  isOpen.value = !isOpen.value;
}

function close() {
  isOpen.value = false;
}

function handleClickOutside(event) {
  if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
    close();
  }
}

function handleEscape(event) {
  if (event.key === 'Escape' && isOpen.value) {
    close();
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
  document.addEventListener('keydown', handleEscape);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
  document.removeEventListener('keydown', handleEscape);
});

defineExpose({ open: () => (isOpen.value = true), close, toggle });
</script>
