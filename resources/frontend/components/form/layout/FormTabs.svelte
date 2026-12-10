<!--
@component
FormTabs — splits an AppForm into tabs (FormTab children). Every tab stays mounted while hidden, so its fields keep
their state and are sent with the form. A tab with `fields` (validation keys, `address` also covers `address.city`,
`*` matches one segment: `items.*.name`) shows how many errors it holds, and after a submit the server rejected the
first tab with errors opens. The tab bar fills in once the tabs registered (after hydration on a server render).

```svelte
<AppForm {form}>
    <FormTabs>
        <FormTab value="account" label={t('operator.tabs.account')} fields={['username', 'email']}>
            <TextElement name="username" span="half" />
            <TextElement name="email" type="email" span="half" />
        </FormTab>
        <FormTab value="address" label={t('operator.tabs.address')} icon="map" fields={['address']}>
            <ObjectElement name="address">...</ObjectElement>
        </FormTab>
    </FormTabs>
</AppForm>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { TabsListVariant } from '@/frontend/components/ui/tabs';

    import { onMount } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { getFormContext } from '../core/context.svelte';
    import { countErrors, FormTabsState, onSubmitErrors, setFormTabsContext } from './structure.svelte';

    import { Badge } from '@/frontend/components/ui/badge';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Tabs, TabsList, TabsTrigger } from '@/frontend/components/ui/tabs';

    /**
     * define types
     */
    interface Props {
        /** the active tab; the first one by default */
        value?: string;
        onchange?: (value: string) => void;
        variant?: TabsListVariant;
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { value = $bindable(), onchange, variant = 'default', class: className, children }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const form = getFormContext();
    const tabs = new FormTabsState(() => value, (next) => select(next));
    setFormTabsContext(tabs);

    /**
     * define variable
     */
    const errors = $derived(form.form.errors as Record<string, string | undefined>);

    /**
     * A rejected submit opens the first tab holding one of its errors.
     */
    onMount(() =>
        onSubmitErrors(
            () => form.form.processing,
            (submitted) => {
                const first = tabs.items.find((tab) => countErrors(submitted, tab.fields) > 0);
                if (first) select(first.value);
            },
        ),
    );

    /**
     * open a tab
     */
    function select(next: string) {
        if (next === tabs.active) return;
        value = next;
        onchange?.(next);
    }
</script>

<Tabs value={tabs.active} onValueChange={select} class={['form-tabs', className]}>
    <TabsList {variant} class="form-tabs-list">
        {#each tabs.items as tab (tab.value)}
            {@const count = countErrors(errors, tab.fields)}
            <TabsTrigger value={tab.value} class="form-tabs-trigger" data-invalid={count > 0 ? '' : undefined}>
                {#if tab.icon}<Icon name={tab.icon} />{/if}
                {tab.label}
                {#if count > 0}
                    <Badge variant="destructive" class="form-tabs-badge" aria-label={t('form.errorCount', { count })}>{count}</Badge>
                {/if}
            </TabsTrigger>
        {/each}
    </TabsList>
    {@render children()}
</Tabs>
