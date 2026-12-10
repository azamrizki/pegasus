<!--
@component
PageTitle — the browser tab title of a page (`<title>` through `<svelte:head>`): `<title> - <app name>`, or the app
name alone without `title`. Not a visible heading. Children go into `<head>` too (meta tags of one page).

```svelte
<PageTitle title={t('operator.title')} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    /**
     * define types
     */
    interface Props {
        title?: string;
        /** more tags for `<head>` */
        children?: Snippet;
    }

    /**
     * define props
     */
    let { title = '', children }: Props = $props();

    /**
     * define variable
     */
    const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
    const fullTitle = $derived(title ? `${title} - ${appName}` : appName);
</script>

<svelte:head>
    <title>{fullTitle}</title>
    {@render children?.()}
</svelte:head>
