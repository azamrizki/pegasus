<script lang="ts">
    /**
     * define import
     */
    import type { ConfirmState } from '@/frontend/stores/confirm.svelte';

    import { page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { xsrfHeaders } from '@/frontend/utils/echo';

    import PinController from '@/frontend/actions/Modules/Auth/Http/Controllers/PinController';
    import { PinInput } from '@/frontend/components/form';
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
    import { Field, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Spinner } from '@/frontend/components/ui/spinner';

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
     * define variable
     *
     * The PIN is only asked when the action wants it and the operator set one; otherwise the server lets
     * the action through without it.
     */
    const needsPin = $derived(state.options.pin === true && page.props.auth.pin);

    /**
     * closing by Escape or the Cancel button answers "no"; the Action answers "yes" before it closes
     */
    function handleOpenChange(open: boolean) {
        if (!open) state.cancel();
    }

    /**
     * answer "yes"; with a PIN the dialog stays open until the server accepted it
     */
    function handleConfirm(event: MouseEvent) {
        if (!needsPin) {
            state.confirm();
            return;
        }

        event.preventDefault();
        void checkPin();
    }

    /**
     * post the PIN; a correct one lets the next sensitive request through, a wrong one is shown under the field
     */
    async function checkPin() {
        if (state.checking) return;
        if (state.pin.length < 6) {
            state.pinError = t('auth.pin.hint');
            return;
        }

        state.checking = true;
        state.pinError = null;
        try {
            const response = await fetch(PinController.confirm.url(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', ...xsrfHeaders() },
                body: JSON.stringify({ pin: state.pin }),
            });

            if (response.ok) {
                state.confirm();
                return;
            }

            const body = (await response.json().catch(() => null)) as { message?: string; errors?: Record<string, string[]> } | null;
            state.pinError = body?.errors?.pin?.[0] ?? body?.message ?? t('auth.pin.error');
        } catch {
            state.pinError = t('auth.pin.error');
        } finally {
            state.checking = false;
            state.pin = '';
        }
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
        {#if needsPin}
            <Field data-invalid={!!state.pinError}>
                <FieldLabel for="confirm-pin">{t('auth.pin.hint')}</FieldLabel>
                <PinInput id="confirm-pin" bind:value={state.pin} invalid={!!state.pinError} disabled={state.checking} onComplete={() => void checkPin()} />
                <FieldError errors={[{ message: state.pinError ?? undefined }]} />
            </Field>
        {/if}
        <AlertDialogFooter>
            <AlertDialogCancel>{state.options.cancelText ?? t('common.cancel')}</AlertDialogCancel>
            <AlertDialogAction variant={state.options.variant === 'destructive' ? 'destructive' : 'default'} disabled={state.checking} onclick={handleConfirm}>
                {#if state.checking}
                    <Spinner />
                {/if}
                {state.options.confirmText ?? t('common.confirm')}
            </AlertDialogAction>
        </AlertDialogFooter>
    </AlertDialogContent>
</AlertDialog>
