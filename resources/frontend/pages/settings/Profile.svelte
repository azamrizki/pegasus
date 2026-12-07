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
    import { Form, page } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import SettingsController from '@/frontend/actions/App/Http/Controllers/SettingsController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Field, FieldDescription, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface Props {
        canDeleteAccount: boolean;
    }

    /**
     * define props
     */
    let { canDeleteAccount }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * The form starts from the shared `auth.user`; a successful save reloads it with the stored values.
     */
    const operator = $derived(page.props.auth.user);
    let deleting = $state(false);
</script>

<AppHead title={t('settings.nav.profile')} />

{#if operator}
    <Card class="settings-card">
        <CardHeader>
            <CardTitle>{t('settings.profile.title')}</CardTitle>
            <CardDescription>{t('settings.profile.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <Form {...SettingsController.updateProfile.form()} class="crud-form" options={{ preserveScroll: true }}>
                {#snippet children({ errors, processing })}
                    <Field class="crud-field-half" data-invalid={!!errors.fullname}>
                        <FieldLabel for="settings-fullname">{t('settings.profile.fullname')}</FieldLabel>
                        <Input id="settings-fullname" name="fullname" value={operator.fullname ?? ''} autocomplete="name" aria-invalid={!!errors.fullname} disabled={processing} required />
                        <FieldError errors={[{ message: errors.fullname }]} />
                    </Field>
                    <Field class="crud-field-half">
                        <FieldLabel for="settings-username">{t('settings.profile.username')}</FieldLabel>
                        <Input id="settings-username" value={operator.username} disabled />
                        <FieldDescription>{t('settings.profile.usernameHint')}</FieldDescription>
                    </Field>
                    <Field class="crud-field-half" data-invalid={!!errors.email}>
                        <FieldLabel for="settings-email">{t('settings.profile.email')}</FieldLabel>
                        <Input id="settings-email" name="email" type="email" value={operator.email ?? ''} autocomplete="email" aria-invalid={!!errors.email} disabled={processing} />
                        <FieldError errors={[{ message: errors.email }]} />
                    </Field>
                    <Field class="crud-field-half" data-invalid={!!errors.phone}>
                        <FieldLabel for="settings-phone">{t('settings.profile.phone')}</FieldLabel>
                        <Input id="settings-phone" name="phone" value={operator.phone ?? ''} autocomplete="tel" aria-invalid={!!errors.phone} disabled={processing} />
                        <FieldError errors={[{ message: errors.phone }]} />
                    </Field>
                    <div class="crud-form-actions">
                        <Button type="submit" disabled={processing}>
                            {#if processing}
                                <Spinner />
                            {/if}
                            {t('settings.profile.save')}
                        </Button>
                    </div>
                {/snippet}
            </Form>
        </CardContent>
    </Card>

    {#if canDeleteAccount}
        <Card class="settings-card settings-danger">
            <CardHeader>
                <CardTitle>{t('settings.account.title')}</CardTitle>
                <CardDescription>{t('settings.account.description')}</CardDescription>
            </CardHeader>
            <CardContent>
                <Button variant="destructive" onclick={() => (deleting = true)}>
                    <Icon name="tabler:trash" />
                    {t('settings.account.delete')}
                </Button>
            </CardContent>
        </Card>

        <Dialog bind:open={deleting}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('settings.account.confirmTitle')}</DialogTitle>
                    <DialogDescription>{t('settings.account.confirmDesc')}</DialogDescription>
                </DialogHeader>
                <Form {...SettingsController.destroyAccount.form()} class="settings-dialog-form" resetOnError>
                    {#snippet children({ errors, processing })}
                        <Field data-invalid={!!errors.password}>
                            <FieldLabel for="settings-delete-password">{t('settings.account.passwordLabel')}</FieldLabel>
                            <Input id="settings-delete-password" name="password" type="password" autocomplete="current-password" aria-invalid={!!errors.password} disabled={processing} required />
                            <FieldError errors={[{ message: errors.password }]} />
                        </Field>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={processing} onclick={() => (deleting = false)}>{t('common.cancel')}</Button>
                            <Button type="submit" variant="destructive" disabled={processing}>
                                {#if processing}
                                    <Spinner />
                                {/if}
                                {t('settings.account.delete')}
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            </DialogContent>
        </Dialog>
    {/if}
{/if}
