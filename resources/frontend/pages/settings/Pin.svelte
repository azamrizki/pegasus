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
    import { Form, page, router } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import PinSettingsController from '@/frontend/actions/Modules/Auth/Http/Controllers/PinSettingsController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { PinInput } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Field, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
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

    /**
     * define variable
     *
     * The PIN boxes are bound so they can be emptied after a save; the password field resets with the form.
     */
    let pin = $state('');
    let pinConfirmation = $state('');
    let removing = $state(false);
    const totpEnabled = $derived(!!page.props.auth.user?.totp_confirmed_at);

    /**
     * empty both PIN fields
     */
    function clearPins() {
        pin = '';
        pinConfirmation = '';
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

        <Form {...PinSettingsController.update.form()} class="crud-form" options={{ preserveScroll: true }} resetOnSuccess resetOnError onSuccess={clearPins} onError={clearPins}>
            {#snippet children({ errors, processing })}
                <Field data-invalid={!!errors.current_password}>
                    <FieldLabel for="settings-pin-password">{t('settings.pin.currentPassword')}</FieldLabel>
                    <Input id="settings-pin-password" name="current_password" type="password" autocomplete="current-password" aria-invalid={!!errors.current_password} disabled={processing} required />
                    <FieldError errors={[{ message: errors.current_password }]} />
                </Field>
                <Field class="crud-field-half" data-invalid={!!errors.pin}>
                    <FieldLabel for="settings-pin">{t('settings.pin.new')}</FieldLabel>
                    <PinInput id="settings-pin" name="pin" bind:value={pin} invalid={!!errors.pin} disabled={processing} />
                    <FieldError errors={[{ message: errors.pin }]} />
                </Field>
                <Field class="crud-field-half">
                    <FieldLabel for="settings-pin-confirmation">{t('settings.pin.confirm')}</FieldLabel>
                    <PinInput id="settings-pin-confirmation" name="pin_confirmation" bind:value={pinConfirmation} disabled={processing} />
                </Field>
                <div class="crud-form-actions">
                    {#if hasPin}
                        <Button type="button" variant="destructive" disabled={processing} onclick={() => (removing = true)}>
                            {t('settings.pin.remove')}
                        </Button>
                    {/if}
                    <Button type="submit" disabled={processing}>
                        {#if processing}
                            <Spinner />
                        {/if}
                        {processing ? t('settings.pin.saving') : hasPin ? t('settings.pin.change') : t('settings.pin.set')}
                    </Button>
                </div>
            {/snippet}
        </Form>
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
            <Form {...PinSettingsController.destroy.form()} class="settings-dialog-form" options={{ preserveScroll: true }} resetOnError onSuccess={() => (removing = false)}>
                {#snippet children({ errors, processing })}
                    <Field data-invalid={!!errors.password}>
                        <FieldLabel for="settings-pin-remove-password">{t('settings.pin.currentPassword')}</FieldLabel>
                        <Input id="settings-pin-remove-password" name="password" type="password" autocomplete="current-password" aria-invalid={!!errors.password} disabled={processing} required />
                        <FieldError errors={[{ message: errors.password }]} />
                    </Field>
                    <DialogFooter>
                        <Button type="button" variant="outline" disabled={processing} onclick={() => (removing = false)}>{t('common.cancel')}</Button>
                        <Button type="submit" variant="destructive" disabled={processing}>
                            {#if processing}
                                <Spinner />
                            {/if}
                            {t('settings.pin.confirmRemove')}
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}
