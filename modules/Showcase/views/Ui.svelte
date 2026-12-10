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
     * Every file directly under views/ui/<component> is an example of that component (the helpers of an example live a
     * level deeper, in parts/). The basic example of each component comes first, the rest by name.
     */
    const components = import.meta.glob<Component>('./ui/*/*.svelte', { eager: true, import: 'default' });
    const sources = import.meta.glob<string>('./ui/*/*.svelte', { eager: true, import: 'default', query: '?raw' });
    const groups = showcaseGroups(components, sources, sectionGroups('ui'), [
        'bubbleDemo',
        'carouselDemo',
        'dialogDemo',
        'dropdownMenuDemo',
        'emptyDemo',
        'itemDemo',
        'kbdDemo',
        'markerDemo',
        'messageDemo',
        'messageScrollerDemo',
        'skeletonDemo',
        'spinnerDemo',
    ]);
</script>

<PageTitle title={t('showcase.sections.ui.title')} />

<ShowcaseLayout section="ui" {groups}>
    <div class="showcase-ui">
        <ShowcaseGroups {groups} />
    </div>
</ShowcaseLayout>
