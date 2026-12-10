<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';
    import SettingsLayout from './partials/SettingsLayout.svelte';

    export const layout = [AppLayout, SettingsLayout];
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { AnyForm } from '@/frontend/components/form';

    import { page, router, useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import PinSettingsController from '@/frontend/actions/Modules/Auth/Http/Controllers/PinSettingsController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { AppForm, PasswordElement, PinElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface Props {
        hasPin: boolean;
        lockAfter: number;
        lockAfterOptions: number[];
    }

    /**
     * define props
     */
    let { hasPin, lockAfter, lockAfterOptions }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(PinSettingsController.update(), {
        current_password: '',
        pin: '',
        pin_confirmation: '',
    });
    const removeForm = useForm(PinSettingsController.destroy(), { password: '' });

    /**
     * define variable
     *
     * Precognition stays off: `pin` is `confirmed`, so validating it once typed would flag a mismatch before the
     * confirmation is entered. Every field is emptied after each answer, as before.
     */
    let removing = $state(false);
    const totpEnabled = $derived(!!page.props.auth.user?.totp_confirmed_at);
    const options = {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset(),
    };
    const removeOptions = {
        preserveScroll: true,
        onSuccess: () => (removing = false),
        onError: () => removeForm.reset(),
    };

    /**
     * open the remove dialog with an empty password field
     */
    function askRemove() {
        removeForm.reset();
        removeForm.clearErrors();
        removing = true;
    }

    /**
     * store the idle minutes before the screen locks itself
     */
    function setLockAfter(minutes: number) {
        if (minutes === lockAfter) return;
        router.put(PinSettingsController.lockAfter.url(), { lock_after: minutes }, { preserveScroll: true });
    }
</script>

<AppHead title={t('settings.nav.pin')} />

{#snippet pinActions(current: AnyForm)}
    {#if hasPin}
        <Button type="button" variant="destructive" disabled={current.processing} onclick={askRemove}>
            {t('settings.pin.remove')}
        </Button>
    {/if}
    <Button type="submit" disabled={current.processing}>
        {#if current.processing}
            <Spinner />
        {/if}
        {current.processing ? t('settings.pin.saving') : hasPin ? t('settings.pin.change') : t('settings.pin.set')}
    </Button>
{/snippet}

{#snippet removeActions(current: AnyForm)}
    <Button type="button" variant="outline" disabled={current.processing} onclick={() => (removing = false)}>{t('common.cancel')}</Button>
    <Button type="submit" variant="destructive" disabled={current.processing}>
        {#if current.processing}
            <Spinner />
        {/if}
        {t('settings.pin.confirmRemove')}
    </Button>
{/snippet}

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('settings.pin.title')}</CardTitle>
        <CardDescription>{t('settings.pin.description')}</CardDescription>
    </CardHeader>
    <CardContent class="settings-stack">
        <div class="settings-status" data-state={hasPin ? 'on' : 'off'}>
            <Icon name={hasPin ? 'tabler:shield-check' : 'tabler:shield-off'} class="settings-status-icon" />
            <div>
                <p class="settings-status-title">{hasPin ? t('settings.pin.activeTitle') : t('settings.pin.inactiveTitle')}</p>
                <p class="settings-status-description">{hasPin ? t('settings.pin.activeDesc') : t('settings.pin.inactiveDesc')}</p>
            </div>
        </div>

        {#if hasPin && totpEnabled}
            <p class="settings-note">{t('settings.pin.totpNote')}</p>
        {/if}

        <AppForm {form} {options} precognitive={false} actions={pinActions}>
            <PasswordElement name="current_password" label={t('settings.pin.currentPassword')} required />
            <PinElement name="pin" label={t('settings.pin.new')} span="half" />
            <PinElement name="pin_confirmation" label={t('settings.pin.confirm')} span="half" />
        </AppForm>
    </CardContent>
</Card>

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('settings.pin.lockTitle')}</CardTitle>
        <CardDescription>{t('settings.pin.lockDesc')}</CardDescription>
    </CardHeader>
    <CardContent class="settings-stack">
        {#if !hasPin}
            <p class="settings-note">{t('settings.pin.lockNeedsPin')}</p>
        {/if}
        <div class="settings-options" role="radiogroup" aria-label={t('settings.pin.lockTitle')}>
            {#each lockAfterOptions as minutes (minutes)}
                <button type="button" role="radio" class="settings-option" aria-checked={lockAfter === minutes} disabled={!hasPin} onclick={() => setLockAfter(minutes)}>
                    <Icon name="tabler:lock" class="settings-option-icon" />
                    <span class="settings-option-label">{minutes === 0 ? t('settings.pin.lockNever') : t('settings.pin.lockMinutes', { count: minutes })}</span>
                </button>
            {/each}
        </div>
    </CardContent>
</Card>

{#if hasPin}
    <Dialog bind:open={removing}>
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{t('settings.pin.removeTitle')}</DialogTitle>
                <DialogDescription>{t('settings.pin.removeDesc')}</DialogDescription>
            </DialogHeader>
            <AppForm form={removeForm} options={removeOptions} precognitive={false} layout="stack" actions={removeActions} class="settings-dialog-form">
                <PasswordElement name="password" label={t('settings.pin.currentPassword')} required />
            </AppForm>
        </DialogContent>
    </Dialog>
{/if}
