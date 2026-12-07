<script lang="ts">
    /**
     * define import
     */
    import type { ConfirmState } from '@/frontend/stores/confirm.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import {
        AlertDialog,
        AlertDialogAction,
        AlertDialogCancel,
        AlertDialogContent,
        AlertDialogDescription,
        AlertDialogFooter,
        AlertDialogHeader,
        AlertDialogTitle,
    } from '@/frontend/components/ui/alert-dialog';

    /**
     * define types
     */
    interface Props {
        state: ConfirmState;
    }

    /**
     * define props
     */
    let { state }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * closing by Escape or the Cancel button answers "no"; the Action answers "yes" before it closes
     */
    function handleOpenChange(open: boolean) {
        if (!open) state.cancel();
    }
</script>

<AlertDialog open={state.isOpen} onOpenChange={handleOpenChange}>
    <AlertDialogContent>
        <AlertDialogHeader>
            <AlertDialogTitle>{state.options.title}</AlertDialogTitle>
            {#if state.options.description}
                <AlertDialogDescription>{state.options.description}</AlertDialogDescription>
            {/if}
        </AlertDialogHeader>
        <AlertDialogFooter>
            <AlertDialogCancel>{state.options.cancelText ?? t('common.cancel')}</AlertDialogCancel>
            <AlertDialogAction variant={state.options.variant === 'destructive' ? 'destructive' : 'default'} onclick={state.confirm}>
                {state.options.confirmText ?? t('common.confirm')}
            </AlertDialogAction>
        </AlertDialogFooter>
    </AlertDialogContent>
</AlertDialog>
