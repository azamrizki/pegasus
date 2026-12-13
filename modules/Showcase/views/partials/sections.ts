/**
 * define import
 */
import type { IconName } from '@/frontend/components/ui/icon';

import ShowcaseBlockController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseBlockController';
import ShowcaseController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseController';
import ShowcaseFormController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseFormController';
import ShowcaseTableController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseTableController';

/**
 * define types
 */

/** one page of the showcase; its title and description are `showcase.sections.<key>.title|description` */
export interface ShowcaseSection {
    key: string;
    icon: IconName;
    href: string;
    /** the folders under views/<root> the page shows, in order (the page globs the same folders) */
    groups: string[];
    /** the folder under views that holds the groups: `examples` (default) or `ui` */
    root?: string;
}

/**
 * define variable
 *
 * The side navigation, in order. A new section (the ui components, the blocks) is one more entry here, a route, a
 * folder per group under views/examples (or views/ui, views/blocks) and a page in views/ that globs them.
 */
export const SHOWCASE_SECTIONS: ShowcaseSection[] = [
    { key: 'overview', icon: 'tabler:components', href: ShowcaseController.index.url(), groups: [] },
    {
        key: 'elements',
        icon: 'tabler:list-details',
        href: ShowcaseController.elements.url(),
        groups: ['text', 'choices', 'dates', 'files', 'special', 'buttons'],
    },
    {
        key: 'forms',
        icon: 'tabler:layout-rows',
        href: ShowcaseFormController.index.url(),
        groups: ['layout', 'schema', 'validation'],
    },
    { key: 'table', icon: 'tabler:table', href: ShowcaseTableController.index.url(), groups: ['table'] },
    {
        key: 'ui',
        icon: 'tabler:box',
        href: ShowcaseController.ui.url(),
        root: 'ui',
        groups: [
            'accordion',
            'alert',
            'alert-dialog',
            'aspect-ratio',
            'attachment',
            'avatar',
            'badge',
            'breadcrumb',
            'bubble',
            'button',
            'button-group',
            'card',
            'carousel',
            'collapsible',
            'command',
            'context-menu',
            'dialog',
            'drawer',
            'dropdown-menu',
            'empty',
            'hover-card',
            'item',
            'kbd',
            'marker',
            'menubar',
            'message',
            'message-scroller',
            'navigation-menu',
            'pagination',
            'popover',
            'progress',
            'resizable',
            'scroll-area',
            'separator',
            'sheet',
            'skeleton',
            'sonner',
            'spinner',
            'table',
            'tabs',
            'toggle',
            'toggle-group',
            'tooltip',
            'typography',
        ],
    },
    {
        key: 'blocks',
        icon: 'tabler:layout-dashboard',
        href: ShowcaseBlockController.index.url(),
        root: 'blocks',
        groups: ['charts', 'dashboard', 'auth', 'sidebar'],
    },
];

/**
 * the example folders of a section, in order
 */
export function sectionGroups(key: string): string[] {
    return SHOWCASE_SECTIONS.find((section) => section.key === key)?.groups ?? [];
}
