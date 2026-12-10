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
        /** today's figures of the summary cards (TransactionService::stats()) */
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
     */
    const components = import.meta.glob<Component>('./examples/table/*.svelte', { eager: true, import: 'default' });
    const sources = import.meta.glob<string>('./examples/table/*.svelte', { eager: true, import: 'default', query: '?raw' });
    const groups = showcaseGroups(components, sources, sectionGroups('table'));
</script>

<PageTitle title={t('showcase.sections.table.title')} />

<ShowcaseLayout section="table" {groups}>
    <ShowcaseGroups {groups} props={{ transactions: { stats } }} />
</ShowcaseLayout>
