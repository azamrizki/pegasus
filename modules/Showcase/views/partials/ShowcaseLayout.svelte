<!--
@component
ShowcaseLayout — the frame of every showcase page: the side navigation (the sections, then "on this page" with the
groups and examples of the current page), the page title and description, then the page content. Below lg the
sections become a scrolling row of links and "on this page" a row of group links.

```svelte
<ShowcaseLayout section="elements" {groups}>
    <ShowcaseGroups {groups} />
</ShowcaseLayout>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ShowcaseGroup } from './registry';

    import { Link } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { SHOWCASE_SECTIONS } from './sections';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        /** the key of the current section (`SHOWCASE_SECTIONS`) */
        section: string;
        /** the examples of the page, listed under "on this page" */
        groups?: ShowcaseGroup[];
        children: Snippet;
    }

    /**
     * define props
     */
    let { section, groups = [], children }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<div class="showcase-page">
    <aside class="showcase-nav">
        <nav class="showcase-sections" aria-label={t('showcase.nav.sections')}>
            {#each SHOWCASE_SECTIONS as item (item.key)}
                <Link href={item.href} class="showcase-section-link" data-active={item.key === section ? '' : undefined} aria-current={item.key === section ? 'page' : undefined}>
                    <Icon name={item.icon} />
                    {t(`showcase.sections.${item.key}.title`)}
                </Link>
            {/each}
        </nav>

        {#if groups.length}
            <nav class="showcase-toc" aria-label={t('showcase.nav.onThisPage')}>
                <p class="showcase-toc-title">{t('showcase.nav.onThisPage')}</p>
                <ul class="showcase-toc-groups">
                    {#each groups as group (group.key)}
                        <li>
                            <a href="#group-{group.key}" class="showcase-toc-group">{t(`showcase.groups.${group.key}`)}</a>
                            <ul class="showcase-toc-items">
                                {#each group.examples as example (example.id)}
                                    <li>
                                        <a href="#{example.id}" class="showcase-toc-item">{t(`showcase.examples.${example.id}.title`)}</a>
                                    </li>
                                {/each}
                            </ul>
                        </li>
                    {/each}
                </ul>
            </nav>
        {/if}
    </aside>

    <div class="showcase-main">
        <header class="showcase-heading">
            <h1 class="showcase-title">{t(`showcase.sections.${section}.title`)}</h1>
            <p class="showcase-description">{t(`showcase.sections.${section}.description`)}</p>
        </header>

        {@render children()}
    </div>
</div>
