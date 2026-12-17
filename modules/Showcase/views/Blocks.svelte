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
     * define types
     */
    interface Props {
        /** today's figures of the dashboard's stat cards (TransactionService::stats()) */
        stats: Record<string, unknown>;
    }

    /**
     * define props
     */
    let { stats }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Every file directly under views/blocks/<group> is an example (their helpers live a level deeper, in parts/). The
     * charts run by kind, the plain variant of each kind first.
     */
    const components = import.meta.glob<Component>('./blocks/*/*.svelte', { eager: true, import: 'default' });
    const sources = import.meta.glob<string>('./blocks/*/*.svelte', { eager: true, import: 'default', query: '?raw' });
    const groups = showcaseGroups(components, sources, sectionGroups('blocks'), [
        'areaDefault',
        'areaStacked',
        'areaExpand',
        'areaGradient',
        'areaStep',
        'areaInteractive',
        'barMultiple',
        'barStacked',
        'barHorizontal',
        'barNegative',
        'barActive',
        'lineDefault',
        'lineLabels',
        'lineMultiple',
        'lineDualAxis',
        'pieSimple',
        'pieDonutText',
        'pieLabels',
        'pieLegend',
        'pieInteractive',
        'radarDefault',
        'radarMultiple',
        'radarGridCircle',
        'radarGridFill',
        'radarLinesOnly',
        'radialSimple',
        'radialLabels',
        'radialText',
        'radialShape',
        'radialStacked',
        'tooltipIndicators',
        'tooltipFormatter',
        'tooltipIcons',
        'authShowcase',
        'authImage',
        'authSplit',
        'authCard',
        'authMuted',
        'authSimple',
        'authSignup',
        'sidebarDefault',
        'sidebarFloating',
        'sidebarInset',
        'sidebarIcon',
        'sidebarOffcanvas',
        'sidebarStatic',
        'sidebarRight',
    ]);
</script>

<PageTitle title={t('showcase.sections.blocks.title')} />

<ShowcaseLayout section="blocks" {groups}>
    <div class="showcase-blocks">
        <ShowcaseGroups {groups} props={{ dashboard: { stats } }} />
    </div>
</ShowcaseLayout>
