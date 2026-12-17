import type { ResolvedComponent } from '@inertiajs/svelte';

import { createInertiaApp, router } from '@inertiajs/svelte';
import { pageTransition } from '@/frontend/utils/motion';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

/**
 * Every page, loaded lazily: app pages under ./pages and module pages under
 * modules/<Module>/views (rendered as `Module::Page`).
 */
const pages = import.meta.glob<ResolvedComponent>(['./pages/**/*.svelte', '../../modules/*/views/**/*.svelte']);

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    serverHead: true,
    resolve: async (name) => {
        const [moduleName, pageName] = name.includes('::') ? name.split('::') : [null, name];
        const path = moduleName ? `../../modules/${moduleName}/views/${pageName}.svelte` : `./pages/${name}.svelte`;
        const page = await pages[path]?.();

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return page;
    },
    progress: {
        color: '#4B5563',
    },
    defaults: {
        visitOptions: pageTransition,
    },
});

/**
 * Reload the current page when the dev server restarts, instead of a full browser refresh.
 */
if (import.meta.env.DEV && typeof document !== 'undefined') {
    document.addEventListener('laravel:restarted', (event) => {
        event.preventDefault();
        router.reload();
    });
}
