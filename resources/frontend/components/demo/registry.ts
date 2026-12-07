/**
 * define import
 */
import type { Component } from 'svelte';

/**
 * define types
 */
export interface DemoExample {
    id: string;
    group: string;
    component: Component;
}

export interface DemoGroup {
    name: string;
    examples: DemoExample[];
}

export interface BlockExample {
    id: string;
    load: () => Promise<Component>;
}

/**
 * PascalCase file name to the shadcn kebab-case example id
 */
function kebab(name: string): string {
    return name.replace(/([a-z0-9])([A-Z])/g, '$1-$2').toLowerCase();
}

/**
 * define variable
 *
 * Every demo lives at demo/<component>/<PascalName>.svelte; the kebab-case file name is the
 * shadcn example id (ButtonDemo.svelte → "button-demo"), so /view/new-york-v4/<id> is its reference.
 */
const modules = import.meta.glob<Component>('./*/*.svelte', { eager: true, import: 'default' });

export const demoExamples: DemoExample[] = Object.entries(modules)
    .map(([path, component]) => {
        const [, group, file] = path.match(/^\.\/([^/]+)\/([^/]+)\.svelte$/) ?? [];
        return { id: kebab(file), group, component };
    })
    .sort((a, b) => a.group.localeCompare(b.group) || a.id.localeCompare(b.id));

export const demoGroups: DemoGroup[] = [...new Set(demoExamples.map((item) => item.group))].map((name) => ({
    name,
    examples: demoExamples.filter((item) => item.group === name),
}));

/**
 * Blocks are whole pages (pages/demo/<block-id>/Page.svelte, e.g. pages/demo/sidebar-07 → "sidebar-07"), loaded
 * on demand so the component gallery doesn't pull every page in.
 */
const blockModules = import.meta.glob<Component>('../../pages/demo/*/Page.svelte', { import: 'default' });

export const blockExamples: BlockExample[] = Object.entries(blockModules)
    .map(([path, load]) => ({ id: path.split('/').at(-2) ?? path, load }))
    .sort((a, b) => a.id.localeCompare(b.id));
