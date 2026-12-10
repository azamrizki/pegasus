<!--
@component
ShowcaseGroups — the examples of a showcase page, one titled block per group: each example is its title and
description (`showcase.examples.<id>`), the live component and its source. `props` hands page props to the examples
that need data from the server, by example id.

```svelte
<ShowcaseGroups {groups} props={{ profile: { options, record } }} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ShowcaseGroup } from './registry';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Badge } from '@/frontend/components/ui/badge';
    import ShowcaseCode from './ShowcaseCode.svelte';

    /**
     * define types
     */
    interface Props {
        groups: ShowcaseGroup[];
        /** props of an example, keyed by its id */
        props?: Record<string, Record<string, unknown>>;
    }

    /**
     * define props
     */
    let { groups, props = {} }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

{#each groups as group (group.key)}
    <section id="group-{group.key}" class="showcase-group">
        <h2 class="showcase-group-title">
            {t(`showcase.groups.${group.key}`)}
            <Badge variant="secondary">{t('showcase.count', { count: group.examples.length })}</Badge>
        </h2>

        {#each group.examples as example (example.id)}
            <article id={example.id} class="showcase-example">
                <header class="showcase-example-header">
                    <h3 class="showcase-example-title">
                        <a href="#{example.id}">{t(`showcase.examples.${example.id}.title`)}</a>
                    </h3>
                    <p class="showcase-example-description">{t(`showcase.examples.${example.id}.description`)}</p>
                </header>
                <div class="showcase-example-preview">
                    <example.component {...props[example.id] ?? {}} />
                </div>
                <ShowcaseCode source={example.source} path={example.path} />
            </article>
        {/each}
    </section>
{/each}
