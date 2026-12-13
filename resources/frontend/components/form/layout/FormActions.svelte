<!--
@component
FormActions — a row of buttons: AppForm's Save / Cancel (rendered by it unless `actions` replaces it), or any
ButtonElements given as children, in a form, a FieldScope or a dialog footer. ButtonElements inside render only their
button, without the field frame.

```svelte
<FormActions>
    <ButtonElement submit icon="send" label={t('notification.send')} />
    <ButtonElement variant="outline" label={t('common.cancel')} onclick={close} />
</FormActions>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { setButtonRowContext } from '@/frontend/lib/form/core/context.svelte';
    import ButtonElement from '../elements/ButtonElement.svelte';

    import { KbdShortcut } from '@/frontend/components/ui/kbd';

    /**
     * define types
     */
    interface Props {
        submitLabel?: string;
        /** icon in front of the submit label (replaced by the spinner while sending) */
        submitIcon?: IconName;
        cancelHref?: string;
        oncancel?: () => void;
        saveShortcut?: boolean;
        /** where the buttons sit */
        align?: 'start' | 'center' | 'end' | 'between';
        /** other buttons instead of Save / Cancel */
        children?: Snippet;
        class?: string;
    }

    /**
     * define props
     */
    let { submitLabel, submitIcon, cancelHref, oncancel, saveShortcut = false, align = 'start', children, class: className }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    setButtonRowContext(true);

    /**
     * define variable
     */
    const saveTip = $derived(t('common.saveTip').split('{key}'));
</script>

<div class={['form-actions', className]} data-align={align}>
    {#if children}
        {@render children()}
    {:else}
        <ButtonElement submit icon={submitIcon} label={submitLabel ?? t('common.save')} />
        {#if cancelHref || oncancel}
            <ButtonElement variant="outline" label={t('common.cancel')} href={cancelHref} onclick={oncancel} />
        {/if}
        {#if saveShortcut}
            <span class="form-actions-tip">{saveTip[0]}<KbdShortcut keys="mod+s" />{saveTip[1] ?? ''}</span>
        {/if}
    {/if}
</div>
