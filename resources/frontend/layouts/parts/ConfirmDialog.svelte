<script lang="ts">
    /**
     * define import
     */
    import type { ConfirmState } from '@/frontend/stores/confirm.svelte';

    import { page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { xsrfHeaders } from '@/frontend/utils/echo';

    import PinController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/PinController';
    import { ButtonElement, FieldScope, FormActions, PinElement } from '@/frontend/components/form';
    import { AlertDialog, AlertDialogContent, AlertDialogDescription, AlertDialogHeader, AlertDialogTitle } from '@/frontend/components/ui/alert-dialog';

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
     * the PIN element reads and writes the store through a FieldScope and shows the store's error
     */
    const values = {
        get pin() {
            return state.pin;
        },
        set pin(next: string) {
            state.pin = next;
        },
    };
    const errors = $derived({ pin: state.pinError ?? undefined });

    /**
     * closing by Escape answers "no", like the Cancel button
     */
    function handleOpenChange(open: boolean) {
        if (!open) state.cancel();
    }

    /**
     * focus Cancel when the dialog opens, like the alert dialog's own Cancel button
     */
    function handleOpenAutoFocus(event: Event) {
        event.preventDefault();
        document.querySelector<HTMLElement>('.confirm-dialog-cancel')?.focus({ preventScroll: true });
    }

    /**
     * answer "yes"; with a PIN the dialog stays open until the server accepted it
     */
    function handleConfirm() {
        if (!needsPin) {
            state.confirm();
            return;
        }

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
    <AlertDialogContent onOpenAutoFocus={handleOpenAutoFocus}>
        <AlertDialogHeader>
            <AlertDialogTitle>{state.options.title}</AlertDialogTitle>
            {#if state.options.description}
                <AlertDialogDescription>{state.options.description}</AlertDialogDescription>
            {/if}
        </AlertDialogHeader>
        <FieldScope value={values} {errors} layout="stack" processing={state.checking}>
            {#if needsPin}
                <PinElement name="pin" label={t('auth.pin.hint')} onComplete={() => void checkPin()} />
            {/if}
            <FormActions>
                <ButtonElement variant="outline" label={state.options.cancelText ?? t('common.cancel')} class="confirm-dialog-cancel" onclick={state.cancel} />
                <ButtonElement
                    variant={state.options.variant === 'destructive' ? 'destructive' : 'default'}
                    label={state.options.confirmText ?? t('common.confirm')}
                    loading={state.checking}
                    onclick={handleConfirm}
                />
            </FormActions>
        </FieldScope>
    </AlertDialogContent>
</AlertDialog>
