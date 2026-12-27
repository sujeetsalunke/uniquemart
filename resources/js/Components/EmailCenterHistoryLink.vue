<template>
  <Link v-if="visible" :href="`/email-center?tab=history&dispatch_entity_type=${type}&dispatch_entity_id=${id}`"
    class="inline-block text-sm font-semibold text-sky-700 underline">Email Center history</Link>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { usePermissions } from '@/composables/usePermissions';

defineProps({ type: { type: String, required: true }, id: { type: Number, required: true } });
const { scope } = usePermissions();
const visible = computed(() => ['settings', 'email', 'email_center'].every(module => scope(module, 'view') === 'company'));
</script>
