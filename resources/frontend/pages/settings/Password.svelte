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
    import { Form } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import SettingsController from '@/frontend/actions/App/Http/Controllers/SettingsController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Field, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Input } from '@/frontend/components/ui/input';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<AppHead title={t('settings.nav.password')} />

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('settings.password.title')}</CardTitle>
        <CardDescription>{t('settings.password.description')}</CardDescription>
    </CardHeader>
    <CardContent>
        <Form {...SettingsController.updatePassword.form()} class="crud-form" options={{ preserveScroll: true }} resetOnSuccess resetOnError>
            {#snippet children({ errors, processing })}
                <Field data-invalid={!!errors.current_password}>
                    <FieldLabel for="settings-current-password">{t('settings.password.current')}</FieldLabel>
                    <Input id="settings-current-password" name="current_password" type="password" autocomplete="current-password" aria-invalid={!!errors.current_password} disabled={processing} required />
                    <FieldError errors={[{ message: errors.current_password }]} />
                </Field>
                <Field class="crud-field-half" data-invalid={!!errors.password}>
                    <FieldLabel for="settings-new-password">{t('settings.password.new')}</FieldLabel>
                    <Input id="settings-new-password" name="password" type="password" autocomplete="new-password" aria-invalid={!!errors.password} disabled={processing} required />
                    <FieldError errors={[{ message: errors.password }]} />
                </Field>
                <Field class="crud-field-half">
                    <FieldLabel for="settings-confirm-password">{t('settings.password.confirm')}</FieldLabel>
                    <Input id="settings-confirm-password" name="password_confirmation" type="password" autocomplete="new-password" disabled={processing} required />
                </Field>
                <div class="crud-form-actions">
                    <Button type="submit" disabled={processing}>
                        {#if processing}
                            <Spinner />
                        {/if}
                        {t('settings.password.update')}
                    </Button>
                </div>
            {/snippet}
        </Form>
    </CardContent>
</Card>
