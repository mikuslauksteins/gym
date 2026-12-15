import '@fontsource-variable/rokkitt';
import '@fontsource-variable/karla';
import '../css/app.css';
import '../css/pages.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from './layouts/AppLayout.vue';
import GuestLayout from './layouts/GuestLayout.vue';
import { setBase } from './url';

const pages = import.meta.glob('./pages/**/*.vue', { eager: true });

createInertiaApp({
    title: (title) => (title ? `${title} – Treniņi` : 'Treniņi'),
    resolve: (name) => {
        const page = pages[`./pages/${name}.vue`];
        page.default.layout ??= name.startsWith('Auth/') ? GuestLayout : AppLayout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        setBase(props.initialPage.props.base);
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
    progress: { color: '#FF8A3D', delay: 400 },
});
