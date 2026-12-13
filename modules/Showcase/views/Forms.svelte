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
        /** the choices of the profile form (ShowcaseProfile::options()) */
        options: Record<string, unknown>;
        /** the stored record the profile form starts from (ShowcaseProfile::record()) */
        record: Record<string, unknown>;
        memberSince: string;
        limits: Record<string, number>;
    }

    /**
     * define props
     */
    let { options, record, memberSince, limits }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const components = import.meta.glob<Component>(['./examples/layout/*.svelte', './examples/schema/*.svelte', './examples/validation/*.svelte'], {
        eager: true,
        import: 'default',
    });
    const sources = import.meta.glob<string>(['./examples/layout/*.svelte', './examples/schema/*.svelte', './examples/validation/*.svelte'], {
        eager: true,
        import: 'default',
        query: '?raw',
    });
    const groups = showcaseGroups(components, sources, sectionGroups('forms'), [
        'section',
        'group',
        'columns',
        'conditional',
        'tabs',
        'steps',
        'object',
        'list',
        'schema',
        'schemaWizard',
        'precognition',
        'profile',
    ]);
</script>

<PageTitle title={t('showcase.sections.forms.title')} />

<ShowcaseLayout section="forms" {groups}>
    <ShowcaseGroups {groups} props={{ profile: { options, record, memberSince, limits } }} />
</ShowcaseLayout>
