<script lang="ts">
    /**
     * define import
     */

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/AuthController';
    import { AppForm, ButtonElement, PasswordElement } from '@/frontend/components/form';
    import AuthLayout from '@/frontend/layouts/AuthLayout.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(AuthController.passcode(), { passcode: '' });

    /**
     * define variable
     */
    const options = { onError: () => form.reset() };

    /**
     */
</script>

{#snippet actions()}
    <ButtonElement submit label={form.processing ? t('auth.passcode.verifying') : t('auth.passcode.continue')} />
{/snippet}

<AuthLayout title={t('auth.passcode.title')} subtitle={t('auth.passcode.hint')}>
    <AppForm {form} {options} precognitive={false} layout="stack" {actions} class="login-fields">
        <PasswordElement name="passcode" label={t('auth.passcode.label')} autocomplete="off" required />
    </AppForm>
</AuthLayout>
