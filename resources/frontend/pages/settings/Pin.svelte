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
    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import PinSettingsController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/PinSettingsController';
    import { PageTitle } from '@/frontend/components/page';
    import { AppForm, ButtonElement, CardRadioElement, FieldScope, PasswordElement, PinElement } from '@/frontend/components/form';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Icon } from '@/frontend/components/ui/icon';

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
     * the lock-after choice of the FieldScope, following the stored one
     */
    let lock = $state({ lock_after: untrack(() => String(lockAfter)) });
    const lockOptions = $derived(
        lockAfterOptions.map((minutes) => ({
            value: String(minutes),
            label: minutes === 0 ? t('settings.pin.lockNever') : t('settings.pin.lockMinutes', { count: minutes }),
            icon: 'tabler:lock',
        })),
    );

    $effect(() => {
        lock.lock_after = String(lockAfter);
    });

    /**
     * store how long the app may stay idle before the lock screen
     */
    function setLockAfter(minutes: number) {
        if (minutes === lockAfter) return;
        router.put(PinSettingsController.lockAfter.url(), { lock_after: minutes }, { preserveScroll: true });
    }
</script>

<PageTitle title={t('settings.nav.pin')} />

{#snippet pinActions(current: AnyForm)}
    {#if hasPin}
        <ButtonElement variant="destructive" label={t('settings.pin.remove')} onclick={askRemove} />
    {/if}
    <ButtonElement submit label={current.processing ? t('settings.pin.saving') : hasPin ? t('settings.pin.change') : t('settings.pin.set')} />
{/snippet}

{#snippet removeActions()}
    <ButtonElement variant="outline" label={t('common.cancel')} onclick={() => (removing = false)} />
    <ButtonElement submit variant="destructive" label={t('settings.pin.confirmRemove')} />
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
            <PasswordElement name="current_password" label={t('settings.pin.currentPassword')} required columns={12} />
            <PinElement name="pin" label={t('settings.pin.new')} columns={{ default: 12, md: 6 }} />
            <PinElement name="pin_confirmation" label={t('settings.pin.confirm')} columns={{ default: 12, md: 6 }} />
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
        <FieldScope bind:value={lock} disabled={!hasPin} onchange={(_name, value) => setLockAfter(Number(value))}>
            <CardRadioElement name="lock_after" options={lockOptions} itemColumns={3} />
        </FieldScope>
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
