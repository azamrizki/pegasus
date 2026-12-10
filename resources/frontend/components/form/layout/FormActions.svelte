<!--
@component
FormActions — the Save / Cancel row of an AppForm (rendered by it unless `actions` replaces it): a spinner while the
form is sent, Cancel as a link or a callback, and the Ctrl+S tip.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { AnyForm } from '../core/context.svelte';

    import { router } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Kbd } from '@/frontend/components/ui/kbd';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface Props {
        form: AnyForm;
        /** an element still works (an upload in flight): Save waits */
        busy?: boolean;
        submitLabel?: string;
        /** icon in front of the submit label (replaced by the spinner while sending) */
        submitIcon?: IconName;
        cancelHref?: string;
        oncancel?: () => void;
        saveShortcut?: boolean;
    }

    /**
     * define props
     */
    let { form, busy = false, submitLabel, submitIcon, cancelHref, oncancel, saveShortcut = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const saveTip = $derived(t('common.saveTip').split('{key}'));

    /**
     * leave the form
     */
    function cancel() {
        if (oncancel) oncancel();
        else if (cancelHref) router.visit(cancelHref);
    }
</script>

<div class="form-actions">
    <Button type="submit" disabled={form.processing || busy}>
        {#if form.processing || busy}
            <Spinner />
        {:else if submitIcon}
            <Icon name={submitIcon} />
        {/if}
        {submitLabel ?? t('common.save')}
    </Button>
    {#if cancelHref || oncancel}
        <Button type="button" variant="outline" disabled={form.processing} onclick={cancel}>{t('common.cancel')}</Button>
    {/if}
    {#if saveShortcut}
        <span class="form-actions-tip">{saveTip[0]}<Kbd>Ctrl+S</Kbd>{saveTip[1] ?? ''}</span>
    {/if}
</div>
