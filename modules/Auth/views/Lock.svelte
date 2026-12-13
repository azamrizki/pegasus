<script lang="ts">
    /**
     * define import
     */

    import { page, useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/AuthController';
    import PinController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/PinController';
    import { AppForm, ButtonElement, FormActions, PinElement } from '@/frontend/components/form';
    import AuthLayout from '@/frontend/layouts/AuthLayout.svelte';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(PinController.unlock(), { pin: '' });
    const logoutForm = useForm(AuthController.logout(), {});

    /**
     * define variable
     */
    const name = $derived(page.props.auth.user?.fullname || page.props.auth.user?.username || '');
    const options = { onError: () => form.reset() };

    /**
     */

    /**
     * send the PIN as soon as all 6 digits are typed
     */
    function submit() {
        if (!form.processing) form.submit(options);
    }
</script>

{#snippet actions()}
    <ButtonElement submit label={form.processing ? t('auth.lock.unlocking') : t('auth.lock.unlock')} />
{/snippet}

<AuthLayout title={t('auth.lock.title')} subtitle={t('auth.lock.hint', { name })}>
    <AppForm {form} {options} precognitive={false} layout="stack" {actions} class="login-fields">
        <PinElement name="pin" label={t('auth.lock.label')} class="login-otp" onComplete={submit} />
    </AppForm>

    <AppForm form={logoutForm} precognitive={false} actions={null}>
        <FormActions>
            <ButtonElement submit variant="link" full label={t('auth.lock.signOut')} />
        </FormActions>
    </AppForm>
</AuthLayout>
