import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createPinia } from 'pinia';

const appName = import.meta.env.VITE_APP_NAME || 'Unique World';

function applyDynamicTheme(theme) {
    if (!theme) return;
    const root = document.documentElement;
    if (theme.primary) {
        root.style.setProperty('--color-brand-primary', theme.primary);
        root.style.setProperty('--color-primary', theme.primary);
        root.style.setProperty('--theme-500', theme.primary);
        root.style.setProperty('--theme-600', theme.primary);
        root.style.setProperty('--theme-700', theme.primary);
        root.style.setProperty('--color-emerald-500', theme.primary);
        root.style.setProperty('--color-emerald-600', theme.primary);
        root.style.setProperty('--color-emerald-700', theme.primary);
        root.style.setProperty('--color-teal-500', theme.primary);
        root.style.setProperty('--color-teal-600', theme.primary);
    }
    if (theme.accent) {
        root.style.setProperty('--color-accent', theme.accent);
    }
    if (theme.success) {
        root.style.setProperty('--color-success', theme.success);
    }
    if (theme.warning) {
        root.style.setProperty('--color-warning', theme.warning);
    }
}

router.on('navigate', (event) => {
    const theme = event.detail.page.props?.theme;
    if (theme) {
        applyDynamicTheme(theme);
    }
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const pinia = createPinia();
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(pinia)
            .mount(el);
    },
    progress: {
        color: '#4f46e5',
        showSpinner: true,
    },
});
