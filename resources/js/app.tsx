import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME;

type Page = { default: ComponentType };

const modulePages = import.meta.glob<Page>('./modules/*/pages/**/*.tsx');

const corePages = import.meta.glob<Page>('./core/pages/**/*.tsx');

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: async (name) => {
        const [head, ...rest] = name.split('/');
        const inModule = rest.length > 0;

        const path = inModule
            ? `./modules/${head}/pages/${rest.join('/')}.tsx`
            : `./core/pages/${head}.tsx`;

        const page = await resolvePageComponent<Page>(
            path,
            inModule ? modulePages : corePages,
        );

        return page.default;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#4B5563',
    },
});
