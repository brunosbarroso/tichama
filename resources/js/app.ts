import { createApp, h, type DefineComponent } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

const appName = import.meta.env.VITE_APP_NAME || 'Tichama';

createInertiaApp({
    title: (title) => (title ? `${title} | ${appName}` : appName),
    resolve: async (name) => {
        const pages = import.meta.glob<DefineComponent>('./Pages/**/*.vue');
        const loader = pages[`./Pages/${name}.vue`];

        if (!loader) {
            throw new Error(`Página Inertia não encontrada: ${name}`);
        }

        const mod = await loader();
        return (mod as unknown as { default?: DefineComponent }).default ?? mod;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#073bab',
        showSpinner: false,
    },
});
