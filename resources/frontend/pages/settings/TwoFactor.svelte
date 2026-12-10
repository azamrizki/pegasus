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

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import TwoFactorSettingsController from '@/frontend/actions/Modules/Auth/Http/Controllers/TwoFactorSettingsController';
    import AppHead from '@/frontend/components/app/AppHead.svelte';
    import { AppForm, OtpElement, PasswordElement } from '@/frontend/components/form';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Field, FieldDescription, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface Setup {
        secret: string;
        otpauthUri: string;
    }

    interface Props {
        enabled: boolean;
        required: boolean;
        setup: Setup | null;
        recoveryCodes: string[] | null;
        recoveryCodesLeft: number;
    }

    /**
     * define props
     *
     * No QR code: no QR library is installed, so the key is shown as text plus an `otpauth://` link that opens
     * the authenticator app on the device that has it. `recoveryCodes` is only sent right after the confirmation.
     */
    let { enabled, required, setup, recoveryCodes, recoveryCodesLeft }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const enableForm = useForm(TwoFactorSettingsController.enable(), {});
    const confirmForm = useForm(TwoFactorSettingsController.confirm(), { code: '' });
    const cancelForm = useForm(TwoFactorSettingsController.cancel(), {});
    const disableForm = useForm(TwoFactorSettingsController.disable(), { password: '' });

    /**
     * define variable
     *
     * Precognition is off everywhere: the code and the password are only worth checking on submit.
     */
    let disabling = $state(false);
    const options = { preserveScroll: true };
    const confirmOptions = {
        preserveScroll: true,
        onError: () => confirmForm.reset(),
    };
    const disableOptions = {
        preserveScroll: true,
        onSuccess: () => (disabling = false),
        onError: () => disableForm.reset(),
    };

    /**
     * send the code as soon as every box is filled
     */
    function submitCode() {
        if (!confirmForm.processing) confirmForm.submit(confirmOptions);
    }

    /**
     * open the disable dialog with an empty password field
     */
    function askDisable() {
        disableForm.reset();
        disableForm.clearErrors();
        disabling = true;
    }
</script>

<AppHead title={t('settings.nav.twoFactor')} />

{#snippet confirmActions(current: AnyForm)}
    <Button type="submit" disabled={current.processing}>
        {#if current.processing}
            <Spinner />
        {/if}
        {current.processing ? t('settings.2fa.confirming') : t('settings.2fa.confirm')}
    </Button>
{/snippet}

{#snippet disableActions(current: AnyForm)}
    <Button type="button" variant="outline" disabled={current.processing} onclick={() => (disabling = false)}>{t('common.cancel')}</Button>
    <Button type="submit" variant="destructive" disabled={current.processing}>
        {#if current.processing}
            <Spinner />
        {/if}
        {t('settings.2fa.confirmDisable')}
    </Button>
{/snippet}

<Card class="settings-card">
    <CardHeader>
        <CardTitle class="settings-card-title">
            {t('settings.2fa.title')}
            {#if required}
                <Badge variant="secondary">{t('settings.2fa.requiredBadge')}</Badge>
            {/if}
        </CardTitle>
        <CardDescription>{t('settings.2fa.description')}</CardDescription>
    </CardHeader>
    <CardContent class="settings-stack">
        {#if enabled}
            <div class="settings-status" data-state="on">
                <Icon name="tabler:shield-check" class="settings-status-icon" />
                <div>
                    <p class="settings-status-title">{t('settings.2fa.activeTitle')}</p>
                    <p class="settings-status-description">
                        {t('settings.2fa.activeDesc')}
                        {t('settings.2fa.recoveryLeft', { count: recoveryCodesLeft })}
                    </p>
                </div>
            </div>

            {#if recoveryCodes}
                <div class="settings-recovery">
                    <p class="settings-recovery-title">
                        <Icon name="tabler:key" />
                        {t('settings.2fa.recoveryTitle')}
                    </p>
                    <p class="settings-recovery-description">{t('settings.2fa.recoveryOnce')} {t('settings.2fa.recoveryDesc')}</p>
                    <ul class="settings-recovery-codes">
                        {#each recoveryCodes as code (code)}
                            <li>{code}</li>
                        {/each}
                    </ul>
                </div>
            {/if}

            {#if required}
                <p class="settings-note">{t('settings.2fa.required')}</p>
            {:else}
                <div class="settings-actions">
                    <Button variant="destructive" onclick={askDisable}>
                        <Icon name="tabler:shield-off" />
                        {t('settings.2fa.disable')}
                    </Button>
                </div>
            {/if}
        {:else if setup}
            <Field>
                <FieldDescription>{t('settings.2fa.keyHint')}</FieldDescription>
                <FieldLabel>{t('settings.2fa.manualKey')}</FieldLabel>
                <code class="settings-secret">{setup.secret}</code>
                <Button variant="outline" href={setup.otpauthUri} class="settings-open-app">
                    <Icon name="external-link" />
                    {t('settings.2fa.openApp')}
                </Button>
            </Field>

            <AppForm form={confirmForm} options={confirmOptions} precognitive={false} layout="stack" actions={confirmActions}>
                <OtpElement name="code" label={t('settings.2fa.codeLabel')} separator onComplete={submitCode} />
            </AppForm>

            <AppForm form={cancelForm} {options} precognitive={false} actions={null}>
                <div class="settings-actions">
                    <Button type="submit" variant="ghost" disabled={cancelForm.processing}>{t('settings.2fa.cancel')}</Button>
                </div>
            </AppForm>
        {:else}
            <div class="settings-status" data-state="off">
                <Icon name="tabler:shield-off" class="settings-status-icon" />
                <div>
                    <p class="settings-status-title">{t('settings.2fa.inactiveTitle')}</p>
                    <p class="settings-status-description">{required ? t('settings.2fa.forcedDesc') : t('settings.2fa.inactiveDesc')}</p>
                </div>
            </div>

            <AppForm form={enableForm} {options} precognitive={false} actions={null}>
                <div class="settings-actions">
                    <Button type="submit" disabled={enableForm.processing}>
                        {#if enableForm.processing}
                            <Spinner />
                        {/if}
                        <Icon name="tabler:shield-lock" />
                        {t('settings.2fa.enable')}
                    </Button>
                </div>
            </AppForm>
        {/if}
    </CardContent>
</Card>

{#if enabled && !required}
    <Dialog bind:open={disabling}>
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{t('settings.2fa.disableTitle')}</DialogTitle>
                <DialogDescription>{t('settings.2fa.disableDesc')}</DialogDescription>
            </DialogHeader>
            <AppForm form={disableForm} options={disableOptions} precognitive={false} layout="stack" actions={disableActions} class="settings-dialog-form">
                <PasswordElement name="password" label={t('settings.2fa.passwordLabel')} required />
            </AppForm>
        </DialogContent>
    </Dialog>
{/if}
