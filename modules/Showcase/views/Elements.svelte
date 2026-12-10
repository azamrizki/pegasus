<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { Component } from 'svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { showcaseGroups } from './partials/registry';
    import { sectionGroups } from './partials/sections';

    import { PageTitle } from '@/frontend/components/page';
    import ShowcaseGroups from './partials/ShowcaseGroups.svelte';
    import ShowcaseLayout from './partials/ShowcaseLayout.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Every file under the element folders of views/examples is an example: the component and its source come from
     * the same file, so what runs is what is shown. The first ids of each group come in this order, the rest by name.
     */
    const components = import.meta.glob<Component>(
        [
            './examples/text/*.svelte',
            './examples/choices/*.svelte',
            './examples/dates/*.svelte',
            './examples/files/*.svelte',
            './examples/special/*.svelte',
            './examples/buttons/*.svelte',
        ],
        { eager: true, import: 'default' },
    );
    const sources = import.meta.glob<string>(
        [
            './examples/text/*.svelte',
            './examples/choices/*.svelte',
            './examples/dates/*.svelte',
            './examples/files/*.svelte',
            './examples/special/*.svelte',
            './examples/buttons/*.svelte',
        ],
        { eager: true, import: 'default', query: '?raw' },
    );
    const groups = showcaseGroups(components, sources, sectionGroups('elements'), [
        'text',
        'textAffixes',
        'password',
        'textarea',
        'number',
        'select',
        'combobox',
        'multiSelect',
        'checkbox',
        'switch',
        'date',
        'dateRange',
        'file',
        'buttons',
    ]);
</script>

<PageTitle title={t('showcase.sections.elements.title')} />

<ShowcaseLayout section="elements" {groups}>
    <ShowcaseGroups {groups} />
</ShowcaseLayout>
