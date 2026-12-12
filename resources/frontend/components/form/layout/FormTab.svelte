<!--
@component
FormTab — one tab of a FormTabs: its label in the tab bar, its fields on the 12-column grid. It stays mounted while
another tab is open (hidden), so the fields keep their state. `fields` lists the validation keys whose errors count on
the tab (see FormTabs).

```svelte
<FormTab value="security" label={t('operator.tabs.security')} fields={['password', 'roles']}>
    <TextElement name="password" />
</FormTab>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { onDestroy } from 'svelte';
    import { getFormTabsContext } from '@/frontend/lib/form/layout/structure.svelte';

    import { TabsContent } from '@/frontend/components/ui/tabs';

    /**
     * define types
     */
    interface Props {
        value: string;
        label: string;
        icon?: IconName;
        /** validation keys whose errors count on this tab */
        fields?: string[];
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { value, label, icon, fields = [], class: className, children }: Props = $props();

    /**
     * define injection
     */
    const tabs = getFormTabsContext();
    const unregister = tabs.register({
        get value() {
            return value;
        },
        get label() {
            return label;
        },
        get icon() {
            return icon;
        },
        get fields() {
            return fields;
        },
    });
    onDestroy(unregister);

    /**
     * define variable
     *
     * The tab decides its own visibility from the registry, so the first tab is already open in the server render.
     */
    const active = $derived(tabs.active === value);
</script>

<TabsContent
    {value}
    forceMount
    hidden={!active}
    oninvalidcapture={() => tabs.reveal(value)}
    data-state={active ? 'active' : 'inactive'}
    class={['form-tab', className]}
>
    {@render children()}
</TabsContent>
