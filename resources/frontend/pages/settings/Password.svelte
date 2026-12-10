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

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import SettingsController from '@/frontend/actions/App/Http/Controllers/SettingsController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { AppForm, PasswordElement } from '@/frontend/components/form';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(SettingsController.updatePassword(), {
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    /**
     * define variable
     *
     * Precognition stays off: `password` is `confirmed`, so validating it on blur would flag a mismatch before the
     * confirmation is typed. The fields are emptied after every answer, as before.
     */
    const options = {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset(),
    };
</script>

<AppHead title={t('settings.nav.password')} />

<Card class="settings-card">
    <CardHeader>
        <CardTitle>{t('settings.password.title')}</CardTitle>
        <CardDescription>{t('settings.password.description')}</CardDescription>
    </CardHeader>
    <CardContent>
        <AppForm {form} {options} precognitive={false} submitLabel={t('settings.password.update')}>
            <PasswordElement name="current_password" label={t('settings.password.current')} required />
            <PasswordElement name="password" label={t('settings.password.new')} autocomplete="new-password" span="half" required />
            <PasswordElement name="password_confirmation" label={t('settings.password.confirm')} autocomplete="new-password" span="half" required />
        </AppForm>
    </CardContent>
</Card>
