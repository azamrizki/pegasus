<!--
@component
HistoryTabs — "Details | History N" tabs at the top of an edit card: Details holds the form (the children), History the
record's HistoryTimeline. Both stay mounted, so switching never resets the form and the count shows from the start.
With `show` false (the operator may not read the record type) only the children render, without tabs.

```svelte
<HistoryTabs subject="role" id={role.id} fields={{ name: t('role.fields.name') }} show={can('role.read')}>
    <AppForm {form}>...</AppForm>
</HistoryTabs>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Icon } from '@/frontend/components/ui/icon';
    import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/frontend/components/ui/tabs';
    import HistoryTimeline from './HistoryTimeline.svelte';

    /**
     * define types
     */
    interface Props {
        /** the record type: an alias of config/history.php */
        subject: string;
        id: number | string;
        /** attribute key → translated label */
        fields?: Record<string, string>;
        format?: (field: string, value: unknown) => string | undefined;
        show?: boolean;
        children: Snippet;
    }

    /**
     * define props
     */
    let { subject, id, fields = {}, format, show = true, children }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    let tab = $state('details');
    let total = $state<number | null>(null);
</script>

{#if show}
    <Tabs bind:value={tab} class="history-tabs">
        <TabsList class="history-tabs-list">
            <TabsTrigger value="details">
                <Icon name="pencil" />
                {t('history.details')}
            </TabsTrigger>
            <TabsTrigger value="history">
                <Icon name="tabler:history" />
                {t('history.label')}
                {#if total !== null}
                    <span class="history-tabs-count">{total}</span>
                {/if}
            </TabsTrigger>
        </TabsList>
        <TabsContent value="details" forceMount>
            {@render children()}
        </TabsContent>
        <TabsContent value="history" forceMount class="history-tabs-panel">
            <HistoryTimeline {subject} {id} {fields} {format} ontotal={(count) => (total = count)} />
        </TabsContent>
    </Tabs>
{:else}
    {@render children()}
{/if}
