<!--
@component
ShowcaseCode — the source of an example under its preview: the file path, a copy button and a show / hide toggle
(the code starts folded, a long file scrolls inside the panel).

```svelte
<ShowcaseCode source={example.source} path={example.path} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';
    import { copyText } from '@/frontend/utils/clipboard';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        /** the file's source as written */
        source: string;
        /** where the file lives, from the project root */
        path: string;
        /** start unfolded */
        open?: boolean;
    }

    /**
     * define props
     */
    let { source, path, open = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();
    const id = $props.id();

    /**
     * define variable
     *
     * Seeded once from the prop: the reader folds and unfolds the code from then on.
     */
    let opened = $state(untrack(() => open));

    /**
     * copy the whole file
     */
    async function copy() {
        if (await copyText(source)) toast.success(t('showcase.code.copied'), path);
        else toast.error(t('table.copyFailed'));
    }

    /**
     * fold or unfold the code
     */
    function toggle() {
        opened = !opened;
    }
</script>

<div class="showcase-code" data-state={opened ? 'open' : 'closed'}>
    <div class="showcase-code-bar">
        <span class="showcase-code-path" title={path}>
            <Icon name="file-code" />
            {path}
        </span>
        <div class="showcase-code-actions">
            <Button variant="ghost" size="sm" onclick={toggle} aria-expanded={opened} aria-controls={id}>
                <Icon name="code" />
                {opened ? t('showcase.code.hide') : t('showcase.code.show')}
            </Button>
            <Button variant="ghost" size="icon-sm" onclick={copy} aria-label={t('showcase.code.copy')} title={t('showcase.code.copy')}>
                <Icon name="copy" />
            </Button>
        </div>
    </div>
    {#if opened}
        <pre {id} class="showcase-code-body"><code>{source}</code></pre>
    {/if}
</div>
