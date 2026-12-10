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
    import type { AppRelease } from '@/frontend/types';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AppHead from '@/frontend/components/app/AppHead.svelte';
    import { Card, CardContent } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface ChangelogEntry {
        scope: string | null;
        subject: string;
        hash: string | null;
    }

    interface ChangelogSection {
        title: string;
        entries: ChangelogEntry[];
    }

    interface Release {
        version: string;
        date: string | null;
        sections: ChangelogSection[];
    }

    interface SectionStyle {
        icon: IconName;
        accent: string;
    }

    interface Props {
        releases: Release[];
        current: AppRelease;
    }

    /**
     * define props
     */
    let { releases, current }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Section headings are written by `version:bump`, so they map back to an icon and accent; anything added by
     * hand falls back to the default.
     */
    const sectionStyles: Record<string, SectionStyle> = {
        'Breaking Changes': { icon: 'tabler:alert-triangle', accent: 'rose' },
        Features: { icon: 'tabler:sparkles', accent: 'emerald' },
        'Bug Fixes': { icon: 'tabler:bug', accent: 'amber' },
        Performance: { icon: 'tabler:bolt', accent: 'sky' },
        Refactors: { icon: 'tabler:recycle', accent: 'violet' },
        Documentation: { icon: 'tabler:book', accent: 'zinc' },
        Styling: { icon: 'tabler:palette', accent: 'pink' },
        Build: { icon: 'tabler:package', accent: 'zinc' },
    };
    const defaultStyle: SectionStyle = { icon: 'tabler:point', accent: 'zinc' };

    const appName = $derived(String(page.props.name ?? ''));
    const totalChanges = $derived(
        releases.reduce((total, release) => total + release.sections.reduce((sum, section) => sum + section.entries.length, 0), 0),
    );

    /**
     * icon and accent of a section heading
     */
    function styleFor(title: string): SectionStyle {
        return sectionStyles[title] ?? defaultStyle;
    }
</script>

<AppHead title={t('changelog.title')} />

<div class="changelog">
    <Card class="changelog-hero">
        <CardContent class="changelog-hero-body">
            <div class="changelog-hero-main">
                <span class="changelog-hero-label">{t('changelog.current')}</span>
                <h1 class="changelog-hero-version">v{current.version}</h1>
                <p class="changelog-hero-description">{t('changelog.description', { app: appName })}</p>
            </div>

            <dl class="changelog-hero-meta">
                {#if current.released_at}
                    <div class="changelog-hero-stat">
                        <Icon name="tabler:calendar-event" />
                        <dt>{t('changelog.releasedLabel')}</dt>
                        <dd>{current.released_at}</dd>
                    </div>
                {/if}
                {#if current.commit}
                    <div class="changelog-hero-stat">
                        <Icon name="tabler:git-commit" />
                        <dt>{t('changelog.commitLabel')}</dt>
                        <dd>{current.commit}</dd>
                    </div>
                {/if}
                {#if releases.length}
                    <div class="changelog-hero-stat">
                        <Icon name="tabler:history" />
                        <dt>{t('changelog.historyLabel')}</dt>
                        <dd>{t('changelog.historyValue', { releases: releases.length, changes: totalChanges })}</dd>
                    </div>
                {/if}
            </dl>
        </CardContent>
    </Card>

    {#if releases.length}
        <div class="changelog-timeline">
            {#each releases as release (release.version)}
                <article class="changelog-release" data-current={release.version === current.version || undefined}>
                    <div class="changelog-rail"><span class="changelog-dot"></span></div>

                    <Card class="changelog-card">
                        <CardContent class="changelog-card-body">
                            <header class="changelog-head">
                                <div class="changelog-head-main">
                                    <h2 class="changelog-version">v{release.version}</h2>
                                    {#if release.version === current.version}
                                        <span class="changelog-badge">
                                            <span class="changelog-badge-pulse"></span>
                                            {t('changelog.current')}
                                        </span>
                                    {/if}
                                    {#if release.date}
                                        <span class="changelog-date">
                                            <Icon name="tabler:calendar-event" />
                                            {release.date}
                                        </span>
                                    {/if}
                                </div>

                                {#if release.sections.length}
                                    <div class="changelog-summary">
                                        {#each release.sections as section (section.title)}
                                            <span class="changelog-chip" data-accent={styleFor(section.title).accent} title={section.title}>
                                                <Icon name={styleFor(section.title).icon} />
                                                {section.entries.length}
                                            </span>
                                        {/each}
                                    </div>
                                {/if}
                            </header>

                            {#each release.sections as section (section.title)}
                                <section class="changelog-section" data-accent={styleFor(section.title).accent}>
                                    <h3 class="changelog-section-title">
                                        <span class="changelog-section-badge"><Icon name={styleFor(section.title).icon} /></span>
                                        {section.title}
                                        <span class="changelog-section-count">{section.entries.length}</span>
                                    </h3>

                                    <ul class="changelog-entries">
                                        {#each section.entries as entry, index (`${entry.hash ?? ''}-${index}`)}
                                            <li class="changelog-entry">
                                                <span class="changelog-entry-mark"></span>
                                                {#if entry.scope}
                                                    <span class="changelog-scope">{entry.scope}</span>
                                                {/if}
                                                <span class="changelog-subject">{entry.subject}</span>
                                                {#if entry.hash}
                                                    <span class="changelog-hash">{entry.hash}</span>
                                                {/if}
                                            </li>
                                        {/each}
                                    </ul>
                                </section>
                            {/each}

                            {#if !release.sections.length}
                                <p class="changelog-none">{t('changelog.noChanges')}</p>
                            {/if}
                        </CardContent>
                    </Card>
                </article>
            {/each}
        </div>
    {:else}
        <div class="changelog-empty">
            <Icon name="tabler:history-off" />
            <p class="changelog-empty-title">{t('changelog.empty')}</p>
            <p class="changelog-empty-hint">{t('changelog.emptyHint')}</p>
        </div>
    {/if}
</div>
