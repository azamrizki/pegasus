/**
 * define import
 */
import type { Component } from 'svelte';

/**
 * define types
 */

/** one live example: the component, its exact source and where it lives */
export interface ShowcaseExample {
    /** the file name in camelCase (`Text.svelte` → `text`): the anchor and the key of `showcase.examples.<id>` */
    id: string;
    /** the folder under views/examples or views/ui (`text`, `choices`, `button`, ...): the key of `showcase.groups.<group>` */
    group: string;
    /** the path a developer finds it at, from the project root */
    path: string;
    component: Component;
    /** the file's source as written, imported with `?raw` */
    source: string;
}

/** the examples of one folder, in the order the page asked for */
export interface ShowcaseGroup {
    key: string;
    examples: ShowcaseExample[];
}

/**
 * The examples of a showcase page, grouped by folder. A page globs its folders twice, once for the components and
 * once for the sources, both eager so the server render has them (Vite needs the patterns written out literally):
 *
 * ```ts
 * const components = import.meta.glob<Component>(['../examples/text/*.svelte', '../examples/choices/*.svelte'], { eager: true, import: 'default' });
 * const sources = import.meta.glob<string>(['../examples/text/*.svelte', '../examples/choices/*.svelte'], { eager: true, import: 'default', query: '?raw' });
 * const groups = showcaseGroups(components, sources, ['text', 'choices'], ['text', 'textAffixes']);
 * ```
 *
 * `groups` sets the group order; `order` lists example ids to put first in their group, the others follow by name.
 */
export function showcaseGroups(
    components: Record<string, Component>,
    sources: Record<string, string>,
    groups: string[],
    order: string[] = [],
): ShowcaseGroup[] {
    const examples = Object.entries(components).map(([path, component]) =>
        toExample(path, component, sources[path] ?? ''),
    );
    const rank = (id: string) => (order.includes(id) ? order.indexOf(id) : order.length);

    return groups.map((key) => ({
        key,
        examples: examples
            .filter((example) => example.group === key)
            .sort((a, b) => rank(a.id) - rank(b.id) || a.id.localeCompare(b.id)),
    }));
}

/**
 * one glob entry (`../examples/text/TextAffixes.svelte`, `./ui/button/ButtonDemo.svelte`) as an example
 */
function toExample(path: string, component: Component, source: string): ShowcaseExample {
    const [, root = '', group = '', file = ''] = path.match(/([^/]+)\/([^/]+)\/([^/]+)\.svelte$/) ?? [];

    return {
        id: file.charAt(0).toLowerCase() + file.slice(1),
        group,
        path: `modules/Showcase/views/${root}/${group}/${file}.svelte`,
        component,
        source,
    };
}
