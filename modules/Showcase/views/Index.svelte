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
    import type { ShowcaseSection } from './partials/sections';

    import { Link } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { SHOWCASE_SECTIONS } from './partials/sections';

    import { PageTitle } from '@/frontend/components/page';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Icon } from '@/frontend/components/ui/icon';
    import ShowcaseLayout from './partials/ShowcaseLayout.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * The files are only counted here (a lazy glob loads nothing until called).
     */
    const files = Object.keys(import.meta.glob(['./examples/*/*.svelte', './ui/*/*.svelte', './blocks/*/*.svelte'])).map((file) => file.split('/'));
    const sections = SHOWCASE_SECTIONS.filter((section) => section.groups.length > 0).map((section) => ({
        ...section,
        count: countExamples(section),
    }));

    /**
     * the example files in the folders of a section
     */
    function countExamples(section: ShowcaseSection): number {
        const root = section.root ?? 'examples';

        return files.filter(([, folder, group]) => folder === root && section.groups.includes(group ?? '')).length;
    }
</script>

<PageTitle title={t('showcase.sections.overview.title')} />

<ShowcaseLayout section="overview">
    <div class="showcase-cards">
        {#each sections as section (section.key)}
            <Link href={section.href} class="showcase-card">
                <span class="showcase-card-icon">
                    <Icon name={section.icon} />
                </span>
                <span class="showcase-card-title">
                    {t(`showcase.sections.${section.key}.title`)}
                    <Badge variant="secondary">{t('showcase.count', { count: section.count })}</Badge>
                </span>
                <span class="showcase-card-description">{t(`showcase.sections.${section.key}.description`)}</span>
                <span class="showcase-card-groups">
                    {section.groups.map((group) => t(`showcase.groups.${group}`)).join(' · ')}
                </span>
            </Link>
        {/each}
    </div>
</ShowcaseLayout>
