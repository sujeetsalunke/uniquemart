import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function usePermissions() {
    const page = usePage();

    const permissionsMap = computed(() => page.props.auth?.permissions || {});
    const roleName = computed(() => page.props.auth?.user?.role?.name || '');

    function scope(module, action = 'view') {
        if (roleName.value === 'super_admin') {
            return 'company';
        }
        return permissionsMap.value?.[module]?.[action] || 'none';
    }

    function can(module, action = 'view') {
        return scope(module, action) !== 'none';
    }

    return {
        can,
        scope,
        roleName,
        permissionsMap,
    };
}
